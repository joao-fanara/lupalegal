"""Confirma por outra fonte o CNPJ achado por nome aproximado (origem 'aproximada' em empresa_cnpj_razao).

    python tools/doerj_confirmar_cnpj.py              # só mostra o que confirmaria
    python tools/doerj_confirmar_cnpj.py --aplicar    # grava origem 'confirmada' (depois do SIGA, no cron)

O CNPJ aproximado vem do nome parecido na Receita e fica fora do score e dos vínculos. Ele passa a 'confirmada'
(que conta como 'razao') quando uma fonte independente do nome aponta a mesma empresa, pela raiz do CNPJ (8 dígitos):
  (a) um contrato do Diário com esse nome tem o mesmo processo de um contrato do SIGA (siga_contrato.processo_digitos)
      cujo fornecedor tem a mesma raiz; ou
  (b) a matéria do Diário em que o nome aparece traz, no texto, um CNPJ válido da mesma raiz.
O critério guarda a prova. Sem prova, continua 'aproximada'. Nunca mexe em 'razao', 'siga', 'manual' nem rebaixa.
Aplicar antes a migração 049 (o critério passa a caber 160 caracteres).

Segunda passada (mesmo nome, CNPJ no texto): o mesmo nome_normalizado aparece em umas publicações com CNPJ escrito no
Diário e em outras sem. Se o nome ainda não tem CNPJ de origem manual, siga, confirmada ou razao (só falta, ou só há
'aproximada') e todas as linhas dele com CNPJ no texto têm a MESMA raiz, grava origem 'confirmada' com o CNPJ completo
mais frequente (empate: o menor). Raiz diferente entre elas: ambíguo, não faz nada. Nunca sobrescreve 'manual' nem 'siga'.

Terceira passada (maioria dos processos no SIGA): mesmo alvo da segunda. Para cada raiz de CNPJ do SIGA, N = em quantos
dos M processos do nome ela aparece. Confirma se a raiz mais frequente tem N >= 3, N*2 > M e é única no topo (empate:
não confirma); grava o CNPJ completo mais frequente dela (empate: o menor), origem 'confirmada'.

Quarta passada (empresa aberta depois da publicação, falso positivo #33): uma empresa não assina antes de existir. Se a
primeira publicação do nome no Diário (menor data_pub entre as linhas de INSTRUMENTO sem CNPJ no texto; licitação não conta) é ANTERIOR à abertura da raiz
ligada (empresa_receita.abertura), o vínculo é de outra entidade que herdou o nome: grava cnpj = NULL e o critério
"aberta em ..., depois da 1ª publicação do nome em ...". Vale para toda origem, menos 'manual'. Sem abertura conhecida,
ou no mesmo dia, não mexe. Nome que começa por "consorcio " fica de fora: o Diário publica o resultado da licitação em nome
do consórcio semanas antes de ele ter CNPJ, e o vínculo está certo. Não toca em contratacao_empresa.cnpj (CNPJ escrito no texto). Roda por último, depois do
SIGA, que regrava 'siga' todo dia.
"""
from __future__ import annotations

import argparse
import re

try:
    from .doerj_prazos import ligar
    from .doerj_contratacoes import cnpjs
except ImportError:
    from doerj_prazos import ligar
    from doerj_contratacoes import cnpjs


def confirmar(aproximadas: dict[str, str], processos: dict[str, dict[str, str]], siga: dict[str, set[str]],
              textos) -> dict[str, str]:
    """aproximadas: nome_normalizado -> CNPJ aproximado. processos: nome_normalizado -> {dígitos do processo: processo
    como no Diário}. siga: dígitos do processo -> raízes dos fornecedores. textos(nome_normalizado) -> [(ato_id, texto)],
    chamado só para o que o SIGA não confirmou. Devolve nome_normalizado -> critério (a prova)."""
    saida = {}
    for nn, cnpj in aproximadas.items():
        raiz = cnpj[:8]
        proc = next((p for d, p in sorted(processos.get(nn, {}).items()) if raiz in siga.get(d, ())), None)
        if proc:
            saida[nn] = f'mesmo processo no SIGA: {proc}'[:160]
            continue
        ato = next((a for a, texto in textos(nn) if any(c[:8] == raiz for c in cnpjs(texto))), None)
        if ato:
            saida[nn] = f'CNPJ no texto da matéria {ato}'[:160]
    return saida


def carregar(cur) -> tuple[dict, dict, dict]:
    cur.execute("SELECT nome_normalizado, cnpj FROM empresa_cnpj_razao WHERE origem = 'aproximada' AND cnpj IS NOT NULL")
    aproximadas = dict(cur.fetchall())
    processos: dict[str, dict[str, str]] = {}
    cur.execute('SELECT e.nome_normalizado, COALESCE(i.processo, l.processo) FROM contratacao_empresa e'
                " JOIN empresa_cnpj_razao r ON r.nome_normalizado = e.nome_normalizado AND r.origem = 'aproximada'"
                " LEFT JOIN contratacao_instrumento i ON e.fonte = 'instrumento' AND i.ato_id = e.ato_id AND i.ordem = e.ordem"
                " LEFT JOIN licitacao_publicacao l ON e.fonte = 'licitacao' AND l.ato_id = e.ato_id")
    for nn, proc in cur.fetchall():
        d = re.sub(r'\D', '', proc or '')
        if d:
            processos.setdefault(nn, {})[d] = proc
    siga: dict[str, set[str]] = {}
    cur.execute('SELECT DISTINCT processo_digitos, LEFT(cnpj, 8) FROM siga_contrato WHERE processo_digitos IS NOT NULL')
    for d, raiz in cur.fetchall():
        siga.setdefault(d, set()).add(raiz)
    return aproximadas, processos, siga


def rodar(conexao, aplicar: bool = False) -> tuple[int, dict[str, str]]:
    """Devolve (quantas aproximadas, nome_normalizado -> prova das confirmadas); grava só com aplicar."""
    try:
        with conexao.cursor() as cur:
            aproximadas, processos, siga = carregar(cur)

            def textos(nn: str):
                cur.execute('SELECT DISTINCT e.ato_id, k.texto FROM contratacao_empresa e JOIN ato_corpo k ON k.ato_id = e.ato_id '
                            'WHERE e.nome_normalizado = %s', (nn,))
                return cur.fetchall()
            achados = confirmar(aproximadas, processos, siga, textos)
            if aplicar:
                cur.executemany("UPDATE empresa_cnpj_razao SET origem = 'confirmada', criterio = %s "
                                "WHERE nome_normalizado = %s AND origem = 'aproximada'", [(crit, nn) for nn, crit in achados.items()])
        if aplicar:
            conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return len(aproximadas), achados


def mesmo_nome(linhas: dict[str, list[tuple[str | None, str, str]]]) -> tuple[dict[str, tuple[str, str]], int]:
    """linhas: nome_normalizado -> [(cnpj ou None, ato_id, processo em dígitos)] de TODAS as linhas do nome. Devolve
    (nome_normalizado -> (cnpj, critério), quantos nomes ambíguos). Só considera nomes com alguma linha sem CNPJ."""
    saida, ambiguos = {}, 0
    for nn, rows in linhas.items():
        com = [r for r in rows if r[0]]
        sem = [r for r in rows if not r[0]]
        if not com or not sem:
            continue
        if len({r[0][:8] for r in com}) > 1:
            ambiguos += 1
            continue
        freq: dict[str, int] = {}
        for r in com:
            freq[r[0]] = freq.get(r[0], 0) + 1
        cnpj = min(freq, key=lambda c: (-freq[c], c))
        procs = {r[2] for r in com if r[2]}
        mesmo = any(r[2] in procs for r in sem if r[2])
        n = len({r[1] for r in com})
        saida[nn] = (cnpj, f"mesmo nome com CNPJ no texto do Diário ({n} publicações{', mesmo processo' if mesmo else ''})"[:160])
    return saida, ambiguos


def rodar_texto(conexao, aplicar: bool = False) -> tuple[dict[str, tuple[str, str]], int]:
    """Segunda passada: devolve (nome_normalizado -> (cnpj, critério) confirmados, ambíguos); grava só com aplicar."""
    try:
        with conexao.cursor() as cur:
            cur.execute('SELECT e.nome_normalizado, e.cnpj, e.ato_id, COALESCE(i.processo, l.processo) FROM contratacao_empresa e'
                        " LEFT JOIN contratacao_instrumento i ON e.fonte = 'instrumento' AND i.ato_id = e.ato_id AND i.ordem = e.ordem"
                        " LEFT JOIN licitacao_publicacao l ON e.fonte = 'licitacao' AND l.ato_id = e.ato_id"
                        " WHERE e.nome_normalizado <> '' AND (e.cnpj IS NULL OR e.origem_cnpj = 'texto')"
                        ' AND NOT EXISTS (SELECT 1 FROM empresa_cnpj_razao r WHERE r.nome_normalizado = e.nome_normalizado AND'
                        " (r.origem IN ('manual', 'siga') OR (r.cnpj IS NOT NULL AND r.origem IN ('confirmada', 'razao'))))")
            linhas: dict[str, list[tuple[str | None, str, str]]] = {}
            for nn, cnpj, ato, proc in cur.fetchall():
                linhas.setdefault(nn, []).append((cnpj, ato, re.sub(r'\D', '', proc or '')))
            achados, ambiguos = mesmo_nome(linhas)
            if aplicar:
                cur.executemany("INSERT INTO empresa_cnpj_razao (nome_normalizado, cnpj, criterio, origem, edicao) "
                                "VALUES (%s, %s, %s, 'confirmada', DATE_FORMAT(CURDATE(), '%%Y-%%m')) "
                                "ON DUPLICATE KEY UPDATE cnpj = VALUES(cnpj), criterio = VALUES(criterio), origem = 'confirmada'",
                                [(nn, c, crit) for nn, (c, crit) in achados.items()])
        if aplicar:
            conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return achados, ambiguos


def maioria_siga(processos: dict[str, set[str]], siga: dict[str, set[str]]) -> tuple[dict[str, tuple[str, str]], int]:
    """Terceira passada. processos: nome_normalizado -> dígitos dos processos (8 a 40) das linhas do nome. siga: dígitos do
    processo -> CNPJs completos (14 dígitos) dos fornecedores. Confirma a raiz que aparece em N de M processos do nome se
    N >= 3, N*2 > M e ela é única no topo. Devolve (nome_normalizado -> (cnpj, critério), empates no topo)."""
    saida, empates = {}, 0
    for nn, procs in processos.items():
        m = len(procs)
        por_raiz: dict[str, dict[str, int]] = {}   # raiz -> cnpj completo -> nº de processos
        for d in procs:
            for c in siga.get(d, ()):
                por_raiz.setdefault(c[:8], {})[c] = por_raiz.get(c[:8], {}).get(c, 0) + 1
        freq = {r: len({d for d in procs if any(c[:8] == r for c in siga.get(d, ()))}) for r in por_raiz}
        if not freq:
            continue
        topo = max(freq.values())
        if topo < 3 or topo * 2 <= m:
            continue
        lideres = [r for r, n in freq.items() if n == topo]
        if len(lideres) > 1:
            empates += 1
            continue
        cj = por_raiz[lideres[0]]
        cnpj = min(cj, key=lambda c: (-cj[c], c))
        saida[nn] = (cnpj, f'mesmo CNPJ no SIGA em {topo} de {m} processos da empresa'[:160])
    return saida, empates


def rodar_maioria(conexao, aplicar: bool = False) -> tuple[dict[str, tuple[str, str]], int]:
    """Terceira passada: devolve (nome_normalizado -> (cnpj, critério) confirmados, empates); grava só com aplicar."""
    try:
        with conexao.cursor() as cur:
            cur.execute('SELECT e.nome_normalizado, COALESCE(i.processo, l.processo) FROM contratacao_empresa e'
                        " LEFT JOIN contratacao_instrumento i ON e.fonte = 'instrumento' AND i.ato_id = e.ato_id AND i.ordem = e.ordem"
                        " LEFT JOIN licitacao_publicacao l ON e.fonte = 'licitacao' AND l.ato_id = e.ato_id"
                        " WHERE e.nome_normalizado <> ''"
                        ' AND EXISTS (SELECT 1 FROM contratacao_empresa s WHERE s.nome_normalizado = e.nome_normalizado AND s.cnpj IS NULL)'
                        ' AND NOT EXISTS (SELECT 1 FROM empresa_cnpj_razao r WHERE r.nome_normalizado = e.nome_normalizado AND'
                        " (r.origem IN ('manual', 'siga') OR (r.cnpj IS NOT NULL AND r.origem IN ('confirmada', 'razao'))))")
            processos: dict[str, set[str]] = {}
            for nn, proc in cur.fetchall():
                d = re.sub(r'\D', '', proc or '')
                if 8 <= len(d) <= 40:
                    processos.setdefault(nn, set()).add(d)
            siga: dict[str, set[str]] = {}
            cur.execute('SELECT DISTINCT processo_digitos, cnpj FROM siga_contrato WHERE processo_digitos IS NOT NULL AND cnpj IS NOT NULL')
            for d, c in cur.fetchall():
                if re.fullmatch(r'\d{14}', c or ''):
                    siga.setdefault(d, set()).add(c)
            achados, empates = maioria_siga(processos, siga)
            if aplicar:
                cur.executemany("INSERT INTO empresa_cnpj_razao (nome_normalizado, cnpj, criterio, origem, edicao) "
                                "VALUES (%s, %s, %s, 'confirmada', DATE_FORMAT(CURDATE(), '%%Y-%%m')) "
                                "ON DUPLICATE KEY UPDATE cnpj = VALUES(cnpj), criterio = VALUES(criterio), origem = 'confirmada'",
                                [(nn, c, crit) for nn, (c, crit) in achados.items()])
        if aplicar:
            conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return achados, empates


def anteriores_a_abertura(primeiras: dict[str, str], aberturas: dict[str, str], ligados: dict[str, str]) -> dict[str, str]:
    """Quarta passada. primeiras: nome_normalizado -> menor data_pub (AAAA-MM-DD) das linhas de instrumento do nome sem CNPJ no texto.
    aberturas: raiz (8 dígitos) -> abertura (AAAA-MM-DD). ligados: nome_normalizado -> CNPJ atual do vínculo.
    Devolve nome_normalizado -> critério, para o nome publicado antes da abertura da empresa ligada."""
    br = lambda d: f'{d[8:10]}/{d[5:7]}/{d[:4]}'
    saida = {}
    for nn, cnpj in ligados.items():
        if nn.startswith('consorcio '):
            continue
        pub, ab = primeiras.get(nn), aberturas.get(cnpj[:8])
        if pub and ab and str(pub) < str(ab):
            saida[nn] = f'aberta em {br(str(ab))}, depois da 1ª publicação do nome em {br(str(pub))}'[:160]
    return saida


def rodar_abertura(conexao, aplicar: bool = False) -> dict[str, str]:
    """Quarta passada: devolve nome_normalizado -> critério dos vínculos desfeitos; grava só com aplicar."""
    try:
        with conexao.cursor() as cur:
            cur.execute("SELECT nome_normalizado, cnpj FROM empresa_cnpj_razao WHERE origem <> 'manual' AND cnpj IS NOT NULL")
            ligados = dict(cur.fetchall())
            cur.execute('SELECT e.nome_normalizado, MIN(a.data_pub) FROM contratacao_empresa e JOIN atos a ON a.id = e.ato_id'
                        " WHERE e.fonte = 'instrumento' AND e.cnpj IS NULL AND e.nome_normalizado <> '' GROUP BY e.nome_normalizado")
            primeiras = {nn: d.isoformat() for nn, d in cur.fetchall() if d}
            cur.execute('SELECT raiz, abertura FROM empresa_receita WHERE abertura IS NOT NULL')
            aberturas = {r: d.isoformat() for r, d in cur.fetchall()}
            achados = anteriores_a_abertura(primeiras, aberturas, ligados)
            if aplicar:
                cur.executemany("UPDATE empresa_cnpj_razao SET cnpj = NULL, criterio = %s "
                                "WHERE nome_normalizado = %s AND origem <> 'manual'", [(crit, nn) for nn, crit in achados.items()])
        if aplicar:
            conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return achados


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--aplicar', action='store_true')
    a = p.parse_args()
    c = ligar()
    try:
        total, achados = rodar(c, a.aplicar)
        texto, ambiguos = rodar_texto(c, a.aplicar)
        maioria, empates = rodar_maioria(c, a.aplicar)
        desfeitos = rodar_abertura(c, a.aplicar)
    finally:
        c.close()
    siga_n = sum(1 for v in achados.values() if v.startswith('mesmo processo'))
    print(f'{total} aproximadas, {len(achados)} confirmadas (SIGA {siga_n}, texto {len(achados) - siga_n})'
          + ('' if a.aplicar else ' [simulação: use --aplicar para gravar]'))
    mp = sum(1 for _, crit in texto.values() if 'mesmo processo' in crit)
    print(f'mesmo nome com CNPJ no texto: {len(texto)} nomes confirmados ({mp} com mesmo processo), {ambiguos} ambíguos'
          + ('' if a.aplicar else ' [simulação]'))
    print(f'maioria dos processos no SIGA: {len(maioria)} nomes confirmados, {empates} empates'
          + ('' if a.aplicar else ' [simulação]'))
    print(f'vínculos desfeitos (empresa aberta depois da publicação): {len(desfeitos)} nomes'
          + ('' if a.aplicar else ' [simulação]'))
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
