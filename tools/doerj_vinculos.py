"""Grava o cadastro e os vínculos de tools/receita_vinculos.py em `empresa_receita`, `empresa_vinculo` e
`empresa_vinculo_detalhe` (este último só a área restrita lê).

    python tools/doerj_vinculos.py --exportar CNPJS.tsv                  # CNPJs para a busca local (contratadas e benefícios)
    ssh ... "python tools/doerj_vinculos.py SAIDA.json 2026-10 -" < DETALHE.csv   # substitui tudo; detalhe pela entrada padrão

A lista exportada reúne as contratadas do Diário, as do SIGA (siga_contrato) e os participantes de licitações do SIGA
(siga_participante, migração 056; 08/12/2026), para os vínculos também cobrirem quem perdeu a disputa. Sem a migração 056 a
tabela não existe e a lista segue sem os participantes. Desde 15/12/2026 entram também as raízes com benefício fiscal
presente na SEFAZ-RJ (beneficio_fiscal) e com pedido/decisão da CPPDE (beneficio_cppde), para a carga local da Receita
trazer o cadastro e os sócios dessas empresas.

Aplicar antes a migração 037. DETALHE.csv tem dado pessoal (nome de sócio, CPF mascarado, contatos): apague a
cópia do servidor depois de gravar.
"""
from __future__ import annotations

import csv
import io
import json
import re
import sys

try:
    from .doerj_prazos import ligar
    from .doerj_siga import conferir_cnpj_texto
    from .lgpd import mascarar
except ImportError:
    from doerj_prazos import ligar
    from doerj_siga import conferir_cnpj_texto
    from lgpd import mascarar

TIPOS = {'socio', 'sociedade', 'endereco', 'telefone', 'email'}
# Migrações 047 e 053. Se o JSON não trouxer a chave (arquivo antigo), o valor que já está no banco é mantido.
LOCAL = ('natureza', 'porte', 'municipio_receita', 'municipio_ibge', 'municipio_nome', 'cep', 'bairro', 'capital_social')


def aplicar(conexao, dados: dict, edicao: str, detalhes: list[list[str]] | None = None) -> tuple[int, int, int]:
    def antigos(cur) -> dict[str, tuple]:
        if not any(k not in e for e in dados['empresas'] for k in LOCAL):
            return {}
        cur.execute('SELECT raiz,' + ','.join(LOCAL) + ' FROM empresa_receita')
        return {r[0]: tuple(r[1:]) for r in cur.fetchall()}

    def novos(e: dict, antes: dict) -> tuple:
        velho = antes.get(e['raiz'], (None,) * len(LOCAL))
        return tuple(e[k] if k in e else velho[i] for i, k in enumerate(LOCAL))

    vinculos = sorted({(min(v['a'], v['b']), max(v['a'], v['b']), v['tipo'], edicao)
                       for v in dados['vinculos'] if v['tipo'] in TIPOS and v['a'] != v['b']})
    pares = {(a, b, t) for a, b, t, _ in vinculos}
    det = [(min(a, b), max(a, b), t, texto[:500]) for a, b, t, texto in (detalhes or [])
           if (min(a, b), max(a, b), t) in pares]
    try:
        with conexao.cursor() as cur:
            antes = antigos(cur)
            empresas = []
            for e in dados['empresas']:
                razao_social = (e.get('razao_social') or '')[:300] or None
                if razao_social:
                    razao_social = mascarar(razao_social)[0]
                empresas.append((e['raiz'], e.get('abertura'), e.get('situacao'), e.get('uf'), razao_social,
                                 e.get('cnae'), e.get('data_situacao'), edicao) + novos(e, antes))
            for tabela in ('empresa_vinculo_detalhe', 'empresa_vinculo', 'empresa_receita'):
                cur.execute('DELETE FROM ' + tabela)
            cur.executemany('INSERT INTO empresa_receita (raiz,abertura,situacao,uf,razao_social,cnae,data_situacao,edicao,' + ','.join(LOCAL)
                            + ') VALUES (' + ','.join(['%s'] * (8 + len(LOCAL))) + ')', empresas)
            cur.executemany('INSERT INTO empresa_vinculo (raiz_a,raiz_b,tipo,edicao) VALUES (%s,%s,%s,%s)', vinculos)
            cur.executemany('INSERT INTO empresa_vinculo_detalhe (raiz_a,raiz_b,tipo,detalhe) VALUES (%s,%s,%s,%s)', det)
            # CNAEs de todos os estabelecimentos (migração 065, RF-INX-3). JSON antigo, sem a chave: a tabela fica como está.
            if any('cnaes' in e for e in dados['empresas']):
                cur.execute('DELETE FROM empresa_cnae')
                cnaes = sorted({(e['raiz'], c, int(c == e.get('cnae')), edicao) for e in dados['empresas'] for c in e.get('cnaes') or []
                                if re.fullmatch(r'\d{7}', str(c))})
                cur.executemany('INSERT INTO empresa_cnae (raiz,cnae,principal,edicao) VALUES (%s,%s,%s,%s)', cnaes)
            else:
                print('aviso: o JSON não traz "cnaes" (arquivo antigo); empresa_cnae ficou como estava', file=sys.stderr)
            # Com o titular de cada CNPJ carregado, confere o CNPJ escrito no Diário (migração 039).
            conferir_cnpj_texto(cur)
        conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return len(empresas), len(vinculos), len(det)


def cnpjs(conexao) -> list[str]:
    with conexao.cursor() as cur:
        # O Diário (aproximado pede conferência) e o SIGA (A8, 26/11/2026: a fila de risco cobre as contratadas sem contrato lido no Diário).
        # Mais os participantes das licitações do SIGA (frente 5, 08/12/2026), se a migração 056 já foi aplicada.
        cur.execute("SHOW TABLES LIKE 'siga_participante'")
        participantes = ' UNION SELECT cnpj FROM siga_participante' if cur.fetchone() else ''
        # Empresas com benefício fiscal na SEFAZ-RJ (migração 064) e as linhas ligadas da CPPDE. A tabela pode não existir
        # em instalação anterior à migração; a conferência de existência evita quebrar o exportador.
        cur.execute("SHOW TABLES LIKE 'beneficio_fiscal'")
        beneficios = (" UNION SELECT cnpj FROM beneficio_fiscal WHERE presente = 1 AND cnpj REGEXP '^[A-Za-z0-9]{12}[0-9]{2}$'"
                      if cur.fetchone() else '')
        cur.execute("SHOW TABLES LIKE 'beneficio_cppde'")
        if cur.fetchone():
            beneficios += (" UNION SELECT cnpj FROM beneficio_cppde WHERE presente = 1 AND cnpj IS NOT NULL"
                           " AND cnpj REGEXP '^[A-Za-z0-9]{12}[0-9]{2}$'")
        # Beneficiários das emendas da ALERJ com CNPJ válido (migração 075, 17/12/2026), para a Receita trazer cadastro e sócios.
        cur.execute("SHOW TABLES LIKE 'alerj_emenda'")
        if cur.fetchone():
            beneficios += " UNION SELECT cnpj FROM alerj_emenda WHERE cnpj IS NOT NULL"
        # Contratados da ALERJ com CNPJ válido (migração 078, 18/12/2026), pelo mesmo motivo.
        cur.execute("SHOW TABLES LIKE 'alerj_contrato'")
        if cur.fetchone():
            beneficios += " UNION SELECT cnpj FROM alerj_contrato"
        cur.execute('SELECT COALESCE(e.cnpj, r.cnpj) FROM contratacao_empresa e'
                    ' LEFT JOIN empresa_cnpj_razao r ON r.nome_normalizado = e.nome_normalizado AND e.cnpj IS NULL'
                    " WHERE COALESCE(e.cnpj, r.cnpj) IS NOT NULL AND (e.cnpj IS NOT NULL OR r.origem <> 'aproximada')"
                    " UNION SELECT cnpj FROM siga_contrato WHERE cnpj REGEXP '^[A-Za-z0-9]{12}[0-9]{2}$'" + participantes + beneficios)   # UNION já tira as repetições
        return sorted(r[0] for r in cur.fetchall())


def main() -> int:
    a = sys.argv[1:]
    if len(a) not in (2, 3):
        sys.exit(__doc__)
    c = ligar()
    try:
        if a[0] == '--exportar':
            lista = cnpjs(c)
            with open(a[1], 'w', encoding='utf-8', newline='') as f:
                f.write('\n'.join(lista) + '\n')
            print(len(lista), 'CNPJs gravados em', a[1])
        else:
            with open(a[0], encoding='utf-8') as f:
                dados = json.load(f)
            detalhes = None
            if len(a) == 3:
                # Detalhe tem DADO PESSOAL: só pela entrada padrão ("-"), sem arquivo no servidor (ver doerj_socios.py).
                if a[2] != '-':
                    sys.exit('O detalhe tem dado pessoal: passe "-" e mande o CSV pela entrada padrão do ssh.')
                f = io.TextIOWrapper(sys.stdin.buffer, encoding='utf-8-sig', newline='')
                detalhes = [l[:4] for l in list(csv.reader(f, delimiter=';'))[1:] if len(l) >= 4]
            print('%d empresas, %d vínculos e %d detalhes gravados' % aplicar(c, dados, a[1], detalhes))
    finally:
        c.close()
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
