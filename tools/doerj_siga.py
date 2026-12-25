"""Portal de Compras do Estado (SIGA): contratos e sanções, como ponto de checagem do que o Diário publica.

    python tools/doerj_siga.py --carregar                 # baixa, confere, carrega e liga nome -> CNPJ
    python tools/doerj_siga.py --carregar --zips PASTA    # usa CONTRATOS.zip e SANCOES.zip já baixados

Fonte (verificada em 25/11/2026, sem login, atualizada todo dia):
    https://www.compras.rj.gov.br/siga/imagens/CONTRATOS.zip   (CONTRATOS.CSV)
    https://www.compras.rj.gov.br/siga/imagens/SANCOES.zip     (SANCOES.CSV)
latin-1, separador ';'. Aplicar antes a migração 038.

200 NÃO É SUCESSO: o arquivo só é carregado se for zip, tiver o cabeçalho esperado e um mínimo de linhas.
Se o download falhar ou vier estranho, os dados anteriores ficam e a saída diz por quê (o cron não para:
o SIGA é um site de fora). Fornecedor pessoa física (CPF) não entra.

Ligação nome -> CNPJ (grava em empresa_cnpj_razao com origem 'siga', que vence 'razao' e 'aproximada' e
perde para 'manual'): (1) a empresa do Diário sem CNPJ cujo processo aparece no SIGA com UM fornecedor de nome
parecido; (2) senão, nome igual (normalizado) a um fornecedor do SIGA com um só CNPJ. Nome que leva a dois
CNPJs diferentes fica de fora.
"""
from __future__ import annotations

import argparse
import csv
import hashlib
import io
import re
import sys
import unicodedata
import urllib.request
import zipfile
from datetime import date, datetime
from difflib import SequenceMatcher
from pathlib import Path

try:
    from .doerj_prazos import ligar
    from .doerj_contratacoes import nome_normalizado, cnpj_valido
except ImportError:
    from doerj_prazos import ligar
    from doerj_contratacoes import nome_normalizado, cnpj_valido

URL = 'https://www.compras.rj.gov.br/siga/imagens/'
# Primeira palavra que não identifica a empresa: não serve de "marca" na conferência do CNPJ.
GENERICAS = {'construtora', 'construcoes', 'comercial', 'distribuidora', 'clinica', 'centro', 'instituto', 'associacao', 'fundacao',
             'hospital', 'laboratorio', 'santa', 'santo', 'sao', 'nova', 'novo', 'super', 'mega', 'global', 'tecnologia', 'transportes',
             'transporte', 'engenharia', 'consultoria', 'editora', 'auto', 'casa', 'posto', 'farmacia', 'drogaria', 'cooperativa',
             'sindicato', 'organizacao', 'concessionaria', 'companhia', 'servico', 'servicos', 'comercio', 'industria', 'agencia',
             'grafica', 'escola', 'colegio', 'universidade', 'secretaria', 'estado', 'municipio', 'prefeitura', 'consorcio',
             'empresa', 'sociedade', 'solucoes', 'sistemas', 'gestao', 'saude', 'medica', 'medicos', 'odontologia', 'promocoes'}
ARQUIVOS = {
    'CONTRATOS': ('CONTRATOS.zip', 'CONTRATOS.CSV', 50000,
                  ['Código do Contrato', 'Processo', 'Unidade', 'Fornecedor', 'CPF/CNPJ', 'Data Início Vigência']),
    'SANCOES': ('SANCOES.zip', 'SANCOES.CSV', 500,
                ['Nome/Razão Social', 'CPF/CNPJ', 'Enquadramento Legal', 'Órgão/Entidade Apenadora', 'Status']),
}
VAZIAS = {'ltda', 'me', 'epp', 'eireli', 'sa', 's', 'a', 'de', 'da', 'do', 'das', 'dos', 'e', 'em', 'cia',
          'comercio', 'servicos', 'industria', 'empresa', 'grupo', 'brasil', 'rio', 'janeiro', 'rj', 'mei', 'slu', 'limitada'}


def digitos(s: str | None) -> str:
    return re.sub(r'\D', '', s or '')


def data(s: str | None) -> str | None:
    m = re.fullmatch(r'\s*(\d{2})/(\d{2})/(\d{4})\s*', s or '')
    if not m:
        return None
    try:
        return date.fromisoformat(f'{m.group(3)}-{m.group(2)}-{m.group(1)}').isoformat()
    except ValueError:
        return None


def valor(s: str | None) -> float | None:
    s = (s or '').strip().replace('.', '').replace(',', '.') if ',' in (s or '') else (s or '').strip()
    try:
        return round(float(s), 2) if s else None
    except ValueError:
        return None


def parecidos(x: str, y: str) -> bool:
    """Mesma regra de Empresas::nomesParecidos (PHP): metade ou mais das palavras distintivas em comum."""
    def palavras(s: str) -> set[str]:
        s = ''.join(c for c in unicodedata.normalize('NFD', s.lower()) if unicodedata.category(c) != 'Mn')
        return set(re.split(r'[^a-z0-9]+', s)) - VAZIAS - {''}
    a, b = palavras(x), palavras(y)
    return bool(a and b) and len(a & b) / min(len(a), len(b)) >= 0.5


def mesmo_fornecedor(x: str, y: str) -> bool:
    """Dentro do mesmo processo (um ou dois fornecedores), aceita também erro de digitação e espaço a mais:
    as palavras distintivas coladas têm de coincidir em 85% ou mais ("LE CARD ADMINISTRADORA" e "LECARD ADMNISTRADORA")."""
    def distintivas(s: str) -> list[str]:
        s = ''.join(c for c in unicodedata.normalize('NFD', s.lower()) if unicodedata.category(c) != 'Mn')
        return [w for w in re.split(r'[^a-z0-9]+', s) if w and w not in VAZIAS]
    a, b = distintivas(x), distintivas(y)
    if not a or not b:
        return False
    # Palavras genéricas ("distribuidora", "medicamentos") coincidem entre concorrentes: a primeira palavra
    # distintiva, que costuma ser a marca, tem de bater também.
    ma = next((w for w in a if w not in GENERICAS), a[0])
    mb = next((w for w in b if w not in GENERICAS), b[0])
    # A sigla pode vir na frente num nome e no fim no outro ("IEBAS - INSTITUTO DE ATENÇÃO..." e
    # "INSTITUTO DE ATENÇÃO ... - IEBAS"): vale quando a marca de um é a sigla das palavras do outro. Palavra comum
    # dentro do outro nome não basta ("MEDICAMENTOS" está no nome de todo concorrente).
    def e_sigla(m: str, ws: list[str]) -> bool:
        iniciais = ''.join(w[0] for w in ws if w != m and not w.isdigit())
        # Sigla longa tolera uma palavra que o Diário cortou ("Instituto de Excelência Básica à Saúde - IEBAS").
        return len(m) >= 3 and m.isalpha() and (iniciais.startswith(m) or (
            len(m) >= 5 and SequenceMatcher(None, m, iniciais[:len(m)]).ratio() >= 0.85))
    if parecidos(x, y) and (SequenceMatcher(None, ma, mb).ratio() >= 0.8 or e_sigla(ma, b) or e_sigla(mb, a)):
        return True
    ca, cb = ''.join(a), ''.join(b)
    return len(ca) >= 6 and len(cb) >= 6 and SequenceMatcher(None, ca, cb).ratio() >= 0.85


def abrir(zp: Path, chave: str) -> list[dict]:
    """Lê o CSV de dentro do zip e confere o cabeçalho e o mínimo de linhas. Erro explica o que veio errado."""
    _, interno, minimo, colunas = ARQUIVOS[chave]
    try:
        z = zipfile.ZipFile(zp)
    except zipfile.BadZipFile:
        raise ValueError(f'{zp.name} não é zip (o servidor pode ter devolvido página de erro com 200)')
    with z.open(interno) as f:
        linhas = list(csv.DictReader(io.TextIOWrapper(f, encoding='latin-1', newline=''), delimiter=';'))
    faltam = [c for c in colunas if linhas and c not in linhas[0]]
    if not linhas or faltam:
        raise ValueError(f'{interno}: cabeçalho mudou, faltam {faltam or "todas as colunas"}')
    if len(linhas) < minimo:
        raise ValueError(f'{interno}: só {len(linhas)} linhas (mínimo {minimo}); arquivo incompleto?')
    return linhas


def _cnpj_elegivel(l: dict) -> bool:
    cnpj = digitos(l.get('CPF/CNPJ'))
    return len(cnpj) == 14 and cnpj_valido(cnpj)


def _contratos_elegiveis(linhas: list[dict]) -> dict[int, dict]:
    # Mesma seleção e ordem de antes: pessoa jurídica válida e último
    # registro elegível por código; não avaliar linhas que não seriam gravadas.
    saida = {}
    for l in linhas:
        cod = digitos(l.get('Código do Contrato'))
        if _cnpj_elegivel(l) and cod:
            saida[int(cod)] = l
    return saida


def contratos(linhas: list[dict]) -> list[tuple]:
    saida = {}
    for cod, l in _contratos_elegiveis(linhas).items():
        cnpj = digitos(l.get('CPF/CNPJ'))
        forn = ' '.join((l.get('Fornecedor') or '').split())[:300]
        saida[int(cod)] = (int(cod), (l.get('Contratação') or '')[:20] or None, (l.get('Processo') or '')[:60] or None,
                           digitos(l.get('Processo'))[:40] or None, (l.get('Unidade') or '')[:120] or None, forn,
                           nome_normalizado(forn), cnpj, (l.get('Status Contratação') or '')[:30] or None,
                           data(l.get('Data Contratação')), data(l.get('Data Início Vigência')), data(l.get('Data Fim Vigência')),
                           valor(l.get('Valor Total Contrato/Valor Estimado para Contratação (R$)')),
                           valor(l.get(' Valor Total Pago (R$)') or l.get('Valor Total Pago (R$)')), data(l.get('Data Public DEORJ')),
                           ' '.join((l.get('Tipo de Aquisição') or '').split())[:80] or None,
                           (l.get('EMERGENCIAL') or '').strip().upper() if (l.get('EMERGENCIAL') or '').strip().upper() in ('S', 'N') else None,
                           (l.get('regimejuridico') or '').strip()[:20] or None, ' '.join((l.get('Objeto') or '').split())[:300] or None)
    return list(saida.values())


def sancoes(linhas: list[dict]) -> list[tuple]:
    saida = []
    for l in linhas:
        cnpj = digitos(l.get('CPF/CNPJ'))
        if not _cnpj_elegivel(l):
            continue
        saida.append((cnpj, ' '.join((l.get('Nome/Razão Social') or '').split())[:300], ' '.join((l.get('Enquadramento Legal') or '').split())[:200] or None,
                      (l.get('Número do processo') or '')[:60] or None, data(l.get('Data de Efetivação')), data(l.get('Data Início')),
                      data(l.get('Data Final')), ' '.join((l.get('Motivo') or '').split())[:300] or None,
                      ' '.join((l.get('Órgão/Entidade Apenadora') or '').split())[:200] or None, (l.get('Status') or '').strip()[:30] or None))
    return saida


# O Diário escreve organização social com o título na frente ("Organização Social de Saúde Instituto ..."); o SIGA, com a razão
# social. Sem tirar o título, o nome não casa (caso IDEAS, 08/12/2026). Só o título explícito: "OS" solto fica (pode ser nome).
_PREFIXO_OS = re.compile(r'^(?:organizacao social|oss)(?: de saude)? (?=\S)')


def sem_prefixo_os(nn: str) -> str:
    """'organizacao social de saude instituto x' -> 'instituto x' (nome já normalizado)."""
    return _PREFIXO_OS.sub('', nn)


def casar(sem_cnpj: list[tuple[str, str, str | None]], por_processo: dict[str, list[tuple[str, str]]],
          por_nome: dict[str, set[str]]) -> dict[str, tuple[str, str, str]]:
    """sem_cnpj: (nome_normalizado, nome, processo_digitos). por_processo: dígitos -> [(fornecedor, cnpj)].
    por_nome: nome_normalizado do SIGA -> CNPJs. Devolve nome_normalizado -> (cnpj, fornecedor no SIGA, critério)."""
    achados: dict[str, dict[str, tuple[str, str]]] = {}
    for nn, nome, proc in sem_cnpj:
        alvo = sem_prefixo_os(nn) if sem_prefixo_os(nn) != nn else nome
        cands = {c: f for f, c in por_processo.get(proc or '', []) if mesmo_fornecedor(alvo, f)}
        if len(cands) == 1:
            c, f = next(iter(cands.items()))
            achados.setdefault(nn, {})[c] = (f, 'mesmo processo no SIGA')
    for nn, nome, _ in sem_cnpj:
        if nn in achados:
            continue
        if len(por_nome.get(nn, ())) == 1:
            achados.setdefault(nn, {})[next(iter(por_nome[nn]))] = (nome, 'nome igual no SIGA')
        elif sem_prefixo_os(nn) != nn and len(por_nome.get(sem_prefixo_os(nn), ())) == 1:
            achados.setdefault(nn, {})[next(iter(por_nome[sem_prefixo_os(nn)]))] = (nome, 'nome igual no SIGA, sem o título de organização social')
    return {nn: (c, f, crit) for nn, cs in achados.items() if len(cs) == 1 for c, (f, crit) in cs.items()}


def baixar(pasta: Path) -> dict[str, Path]:
    pasta.mkdir(parents=True, exist_ok=True)
    caminhos = {}
    for chave, (arquivo, *_resto) in ARQUIVOS.items():
        destino = pasta / arquivo
        req = urllib.request.Request(URL + arquivo, headers={'User-Agent': 'portal-normas-doerj (carga diaria)'})
        with urllib.request.urlopen(req, timeout=300) as r, open(destino, 'wb') as f:
            f.write(r.read())
        caminhos[chave] = destino
    return caminhos


def registrar_visto(cur, codigos: list[int], hoje: str) -> dict:
    """Boletim diário (RF-CGE-5, migração 073): marca em siga_contrato_visto o que apareceu nesta carga. Na mesma transação da regravação.

    Tabela vazia: semeia tudo com primeira_carga NULL (o primeiro dia não vira avalanche de "novos"). Depois: código nunca visto é novo
    (primeira_carga = hoje); visto na carga anterior é só recarga (atualiza ultima_carga); visto antes da carga anterior e ausente nela
    é reaparição (reapareceu_em = hoje). "Carga anterior" = a maior ultima_carga menor que hoje, lida antes de mexer. Idempotente no dia."""
    if cur.execute('SELECT 1 FROM siga_contrato_visto LIMIT 1') == 0:
        for i in range(0, len(codigos), 5000):
            cur.executemany('INSERT IGNORE INTO siga_contrato_visto (codigo, primeira_carga, ultima_carga) VALUES (%s, NULL, %s)',
                            [(c, hoje) for c in codigos[i:i + 5000]])
        return {'semeados': len(codigos), 'novos': 0, 'reaparecidos': 0}
    cur.execute('SELECT MAX(ultima_carga) FROM siga_contrato_visto WHERE ultima_carga < %s', (hoje,))
    anterior = cur.fetchone()[0]
    cur.execute('CREATE TEMPORARY TABLE IF NOT EXISTS tmp_siga_codigos (codigo INT UNSIGNED NOT NULL PRIMARY KEY)')
    cur.execute('DELETE FROM tmp_siga_codigos')
    for i in range(0, len(codigos), 5000):
        cur.executemany('INSERT IGNORE INTO tmp_siga_codigos (codigo) VALUES (%s)', [(c,) for c in codigos[i:i + 5000]])
    novos = cur.execute('INSERT INTO siga_contrato_visto (codigo, primeira_carga, ultima_carga)'
                        ' SELECT t.codigo, %s, %s FROM tmp_siga_codigos t LEFT JOIN siga_contrato_visto v ON v.codigo = t.codigo WHERE v.codigo IS NULL', (hoje, hoje))
    reaparecidos = 0
    if anterior is not None:
        reaparecidos = cur.execute('UPDATE siga_contrato_visto v JOIN tmp_siga_codigos t ON t.codigo = v.codigo'
                                   ' SET v.reapareceu_em = %s, v.ultima_carga = %s WHERE v.ultima_carga < %s', (hoje, hoje, anterior))
    cur.execute('UPDATE siga_contrato_visto v JOIN tmp_siga_codigos t ON t.codigo = v.codigo SET v.ultima_carga = %s WHERE v.ultima_carga < %s', (hoje, hoje))
    cur.execute('DROP TEMPORARY TABLE tmp_siga_codigos')
    return {'semeados': 0, 'novos': novos, 'reaparecidos': reaparecidos}


def carregar(conexao, zips: dict[str, Path]) -> dict:
    lidos = {}
    for chave, zp in zips.items():
        try:
            registros = abrir(zp, chave)
            # Distinguir campo ausente (aceito) de data civil impossível (reter a
            # extração). NULL em fim de sanção vigente não significa data inválida.
            def conferir(registro, campos):
                for campo in campos:
                    valor_data = registro.get(campo) or ''
                    if re.fullmatch(r'\s*\d{2}/\d{2}/\d{4}\s*', valor_data) and data(valor_data) is None:
                        raise ValueError(f'data civil inválida em {campo}')

            # Só a primeira linha fornece a data da extração, mesmo se ela
            # não representar pessoa jurídica. Nunca trocá-la pela data de hoje
            # devido a uma data civil inválida no formato reconhecido.
            conferir(registros[0], ('data_extracao',))
            if chave == 'CONTRATOS':
                for registro in _contratos_elegiveis(registros).values():
                    conferir(registro, ('Data Contratação', 'Data Início Vigência',
                                         'Data Fim Vigência', 'Data Public DEORJ'))
            else:
                for registro in registros:
                    if _cnpj_elegivel(registro):
                        conferir(registro, ('Data de Efetivação', 'Data Início', 'Data Final'))
            lidos[chave] = registros
        except (ValueError, KeyError, OSError) as erro:
            print(f'SIGA {chave}: mantidos os dados anteriores. {erro}')
    hoje = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
    totais = {}
    try:
        with conexao.cursor() as cur:
            if 'CONTRATOS' in lidos:
                linhas = contratos(lidos['CONTRATOS'])
                cur.execute('DELETE FROM siga_contrato')
                for i in range(0, len(linhas), 2000):
                    cur.executemany('INSERT INTO siga_contrato VALUES (' + ','.join(['%s'] * 19) + ')', linhas[i:i + 2000])
                extracao = data((lidos['CONTRATOS'][0].get('data_extracao') or '').strip()) or date.today().isoformat()
                cur.execute("SELECT data_extracao FROM siga_extracao WHERE arquivo = 'CONTRATOS'")
                anterior = cur.fetchone()
                cur.execute('REPLACE INTO siga_extracao VALUES (%s,%s,%s,%s)', ('CONTRATOS', extracao, len(linhas), hoje))
                totais['contratos'] = len(linhas)
                if anterior is not None and extracao <= anterior[0].isoformat():
                    # O zip do SIGA às vezes não é atualizado no dia: arquivo parado não é "dia sem contrato novo" (boletim 18/12/2026).
                    totais['boletim'] = {'sem_extracao_nova': extracao}
                else:
                    totais['boletim'] = registrar_visto(cur, [int(l[0]) for l in linhas], date.today().isoformat())
            if 'SANCOES' in lidos:
                linhas = sancoes(lidos['SANCOES'])
                cur.execute('DELETE FROM siga_sancao')
                cur.executemany('INSERT INTO siga_sancao (cnpj,fornecedor,enquadramento,processo,efetivacao,inicio,fim,motivo,orgao,status)'
                                ' VALUES (' + ','.join(['%s'] * 10) + ')', linhas)
                extracao = data((lidos['SANCOES'][0].get('data_extracao') or '').strip()) or date.today().isoformat()
                cur.execute('REPLACE INTO siga_extracao VALUES (%s,%s,%s,%s)', ('SANCOES', extracao, len(linhas), hoje))
                totais['sancoes'] = len(linhas)
            totais['ligados'] = ligar_cnpj(cur)
            totais['cnpj_divergente'] = conferir_cnpj_texto(cur)
        conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return totais


def nome_confere(nome: str, titular: str) -> bool:
    """O nome do Diário é o do titular do CNPJ? Mais tolerante que mesmo_fornecedor, porque aqui só se decide se
    o número escrito no texto pode ser mantido: "CEDAE" e "COMPANHIA ESTADUAL DE AGUAS E ESGOTOS CEDAE" conferem."""
    def toks(s: str) -> set[str]:
        s = ''.join(c for c in unicodedata.normalize('NFD', s.lower()) if unicodedata.category(c) != 'Mn')
        return set(re.split(r'[^a-z0-9&]+', s)) - VAZIAS - {''}
    a, b = toks(nome) - GENERICAS, toks(titular) - GENERICAS
    # Palavras genéricas não contam: "CONSTRUTORA ALFA" e "CONSTRUTORA BETA" não são a mesma empresa.
    # Abreviação conta: "EMP DE TRANSP DE PASS DE B MANSA E V RED" bate palavra a palavra com o nome por extenso.
    def comuns(x: set[str], y: set[str]) -> int:
        return sum(1 for w in x if any(w == v or (min(len(w), len(v)) >= 3 and (w.startswith(v) or v.startswith(w))) for v in y))
    if a and b:
        if comuns(a, b) / min(len(a), len(b)) >= 0.5:
            return True
        # Iniciais: "IAGO BARBOSA DE SOUZA - ME" virou "IBS FIRE SOLUCOES" (a marca é a sigla do nome).
        for x, y in ((nome, titular), (titular, nome)):
            iniciais = ''.join(w[0] for w in re.split(r'[^a-z0-9]+', ''.join(c for c in unicodedata.normalize('NFD', x.lower())
                               if unicodedata.category(c) != 'Mn')) if w and w not in VAZIAS)
            sigla = next(iter(sorted(toks(y) - GENERICAS, key=lambda w: y.lower().find(w))), '')
            if len(iniciais) >= 3 and sigla == iniciais:
                return True
    elif parecidos(nome, titular):
        return True
    if mesmo_fornecedor(nome, titular):
        return True
    # Mesma marca na frente ("DBV COMÉRCIO DE MATERIAL HOSPITALAR" e, hoje, "DBV COMERCIO IMPORTACAO E EXPORTACAO"):
    # troca de nome da mesma empresa, não erro de publicação. Palavra genérica na frente não conta como marca.
    def marca(s: str) -> str:
        s = ''.join(c for c in unicodedata.normalize('NFD', s.lower()) if unicodedata.category(c) != 'Mn')
        ws = [w for w in re.split(r'[^a-z0-9&]+', s) if w and w not in VAZIAS and w not in GENERICAS]
        return ws[0] if ws and len(ws[0]) >= 2 and not ws[0].isdigit() else ''
    m = marca(nome)
    return bool(m) and m == marca(titular)


def divergentes(linhas: list[tuple], titulares: dict[str, list[str]]) -> list[tuple[int, str, str]]:
    """linhas: (id, nome, cnpj). titulares: raiz -> nomes do titular (Receita e SIGA). Devolve (id, cnpj, titular)
    das linhas cujo nome não confere com nenhum titular conhecido. Sem titular conhecido, o CNPJ do texto fica."""
    saida = []
    for id_, nome, cnpj in linhas:
        ts = titulares.get(cnpj[:8], [])
        if ts and not any(nome_confere(nome, t) for t in ts):
            saida.append((id_, cnpj, ts[0]))
    return saida


def conferir_cnpj_texto(cur) -> int:
    """Tira de `cnpj` o número escrito no Diário que pertence a outro titular e o guarda em `cnpj_divergente`
    (migração 039). Roda depois de cada carga: a carga diária regrava a janela recente com o CNPJ do texto."""
    titulares: dict[str, list[str]] = {}
    cur.execute('SELECT raiz, razao_social FROM empresa_receita WHERE razao_social IS NOT NULL')
    for raiz, razao in cur.fetchall():
        titulares.setdefault(raiz, []).append(razao)
    cur.execute('SELECT LEFT(cnpj, 8), fornecedor FROM siga_contrato GROUP BY 1, 2')
    for raiz, forn in cur.fetchall():
        titulares.setdefault(raiz, []).append(forn)
    cur.execute('SELECT id, nome, cnpj FROM contratacao_empresa WHERE cnpj IS NOT NULL')
    achados = divergentes(cur.fetchall(), titulares)
    cur.executemany('UPDATE contratacao_empresa SET cnpj_divergente = %s, razao_do_cnpj = %s, cnpj = NULL, origem_cnpj = NULL WHERE id = %s',
                    [(cnpj, titular[:300], id_) for id_, cnpj, titular in achados])
    return len(achados)


def obsoletos(sem_cnpj: list[tuple[str, str, str | None]], ligados: dict[str, tuple[str, str, str]]) -> set[str]:
    """Nomes que seguem sem CNPJ no Diário e não têm vencedor único no SIGA desta rodada: o vínculo 'siga' antigo deles sai."""
    return {nn for nn, _nome, _proc in sem_cnpj} - set(ligados)


def ligar_cnpj(cur) -> int:
    """Nome do Diário sem CNPJ -> CNPJ do SIGA. Grava em empresa_cnpj_razao, origem 'siga' (não toca em 'manual')."""
    cur.execute('SELECT e.nome_normalizado, e.nome, COALESCE(i.processo, l.processo) FROM contratacao_empresa e'
                " LEFT JOIN contratacao_instrumento i ON e.fonte = 'instrumento' AND i.ato_id = e.ato_id AND i.ordem = e.ordem"
                " LEFT JOIN licitacao_publicacao l ON e.fonte = 'licitacao' AND l.ato_id = e.ato_id WHERE e.cnpj IS NULL")
    sem = [(nn, nome, digitos(p) or None) for nn, nome, p in cur.fetchall()]
    cur.execute('SELECT processo_digitos, fornecedor, nome_normalizado, cnpj FROM siga_contrato')
    por_processo: dict[str, list[tuple[str, str]]] = {}
    por_nome: dict[str, set[str]] = {}
    for proc, forn, nn, cnpj in cur.fetchall():
        if proc:
            por_processo.setdefault(proc, []).append((forn, cnpj))
        por_nome.setdefault(nn, set()).add(cnpj)
    ligados = casar(sem, por_processo, por_nome)
    # Relatório de auditoria de 07/12/2026: a gravação só tocava os vencedores da rodada, e o vínculo automático antigo
    # sobrevivia quando o SIGA novo deixava o nome ambíguo (ou sem contrato). O score aceita origem 'siga'; então o nome
    # que continua sem CNPJ e não venceu nesta rodada perde o vínculo 'siga' anterior. 'manual' nunca é tocado.
    velhos = obsoletos(sem, ligados)
    if velhos:
        lista = sorted(velhos)
        for i in range(0, len(lista), 500):
            parte = lista[i:i + 500]
            cur.execute("DELETE FROM empresa_cnpj_razao WHERE origem = 'siga' AND nome_normalizado IN (" + ','.join(['%s'] * len(parte)) + ')', parte)
    hoje = date.today().isoformat()
    cur.executemany('INSERT INTO empresa_cnpj_razao (nome_normalizado,cnpj,razao_receita,criterio,candidatos,origem,edicao)'
                    " VALUES (%s,%s,%s,%s,1,'siga',%s) ON DUPLICATE KEY UPDATE"
                    " cnpj=IF(origem='manual',cnpj,VALUES(cnpj)), razao_receita=IF(origem='manual',razao_receita,VALUES(razao_receita)),"
                    " criterio=IF(origem='manual',criterio,VALUES(criterio)), edicao=IF(origem='manual',edicao,VALUES(edicao)),"
                    " origem=IF(origem='manual',origem,'siga')",
                    [(nn, c, f[:300], crit, hoje) for nn, (c, f, crit) in ligados.items()])
    return len(ligados)


def reconferir_sem_siga(conectar=None) -> int:
    """Confere o CNPJ do texto com a Receita e o SIGA já guardados quando o download falha. Falha aqui derruba o passo."""
    c = (conectar or ligar)()
    try:
        with c.cursor() as cur:
            n = conferir_cnpj_texto(cur)
        c.commit()
    except Exception:
        c.rollback()
        raise
    finally:
        c.close()
    print(f'CNPJ do texto reconferido com os titulares guardados: {n} divergente(s).')
    return 0


def sha_zip(caminho: Path) -> str:
    h = hashlib.sha256()
    with caminho.open('rb') as f:
        for bloco in iter(lambda: f.read(1024 * 1024), b''):
            h.update(bloco)
    return h.hexdigest()


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--carregar', action='store_true')
    p.add_argument('--zips', type=Path, help='pasta com CONTRATOS.zip e SANCOES.zip já baixados')
    p.add_argument('--trabalho', type=Path, default=Path.home() / 'doerj-var' / 'siga')
    p.add_argument('--recibo-contratos', type=Path, help='recibo exclusivo da carga de contratos confirmada (SHA-256 do ZIP)')
    a = p.parse_args()
    if not a.carregar:
        sys.exit(__doc__)
    if a.zips:
        zips = {k: a.zips / v[0] for k, v in ARQUIVOS.items()}
    else:
        try:
            zips = baixar(a.trabalho)
        except OSError as erro:
            print(f'SIGA indisponível ({erro}); mantidos os dados anteriores.')
            # Relatório de auditoria de 07/12/2026: a recarga do dia regrava o CNPJ escrito no Diário, e só a conferência
            # devolvia o número de outro titular para cnpj_divergente. Sem SIGA novo, ela roda com os titulares já guardados.
            return reconferir_sem_siga()
    digest = None
    if a.recibo_contratos:
        try:
            digest = sha_zip(zips['CONTRATOS'])
        except (OSError, KeyError):
            pass  # a carga ainda pode aceitar SANCOES de maneira independente
    c = ligar()
    try:
        totais = carregar(c, zips)
        print(totais)
    finally:
        c.close()
    # Só depois do commit confirmado. Nunca aceitar recibo antigo nem ZIP
    # alterado durante a carga. SANCOES retidas não vetam contratos aceitos.
    if a.recibo_contratos and digest and 'contratos' in totais:
        try:
            if digest == sha_zip(zips['CONTRATOS']):
                with a.recibo_contratos.open('x', encoding='ascii') as f:
                    f.write(digest + '\n')
        except OSError:
            print('SIGA: recibo de contratos indisponível; itens não poderão carregar.')
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
