"""Votos do TCE-RJ que citam o CNPJ de uma empresa contratada, como contexto da ficha (FORA DO SCORE).

    python tools/doerj_tcerj.py --carregar [--lote 600] [--minutos 25] [--raiz 04216957 ...]

Fonte (verificada em 11/12/2026, sem login, ver docs/tcerj-pesquisa-textual.md): API da Pesquisa Textual do TCE-RJ, base de votos,
buscando pela RAIZ do CNPJ formatada ("04.216.957"; sem pontuação a API dá 400). Um pedido por empresa, em lotes: as raízes nunca
consultadas vêm primeiro, depois as consultadas há mais tempo. Aplicar antes a migração 055.

200 NÃO É SUCESSO e 400 NÃO É FALHA: 400 com "Sua pesquisa não retornou resultados." é zero votos. Qualquer outra coisa que não seja
JSON com `resultados` (lista) e `quantidadeTotal` (inteiro) é erro: a raiz fica com os votos da consulta anterior e o lote segue;
com 5 erros seguidos o lote para (site fora) e o programa sai com código 0, para não derrubar o cron.

Só VOTO e ACÓRDÃO (a base eTCERJ traz dado pessoal dos autos). O voto só entra se a raiz aparecer, como CNPJ, no próprio trecho.
CPF nunca é gravado: vira o formato mascarado do projeto. A `medida` é classificação automática pelo trecho, para o triador
conferir no PDF; empresa que é autora do pedido nunca aparece como alvo de medida.
"""
from __future__ import annotations

import argparse
import html
import json
import re
import sys
import time
import unicodedata
import urllib.error
import urllib.request
from collections import Counter
from datetime import datetime

try:
    from .doerj_prazos import ligar
    from .doerj_cgu import mascarar_cpf
except ImportError:
    from doerj_prazos import ligar
    from doerj_cgu import mascarar_cpf

URL = 'https://www.tcerj.tc.br/liana-pesquisa-externo/api/pesquisatextual/pagina/{p}/tamanhoPagina/50'
BASES = ['dadosCadastrais', 'infobase', 'votos', 'eTCERJ', 'oficios', 'registros', 'acordaos', 'anexos', 'certidoes',
         'diariosOficiais', 'digitalizacoes', 'termos', 'transformados', 'condenacoes', 'atas']
PAUSA = 2.0                 # segundos entre TODAS as chamadas (limite do site não medido)
TIMEOUT = 120
MAX_PAGINAS = 20            # 1000 processos por empresa; mais que isso estoura o tempo do lote (a empresa fica com os mais recentes que a API devolver)
ERROS_SEGUIDOS = 5
SEM_RESULTADOS = 'sua pesquisa nao retornou resultados'
CNPJ_RE = re.compile(r'\d{2}\.\d{3}\.\d{3}/\d{4}-\d{2}')
CPF_RE = re.compile(r'(?<!\d)(\d{14}|\d{3}[.\s]?\d{3}[.\s]?\d{3}[-\s]?\d{2})(?!\d)')
GUID_RE = re.compile(r'[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}')
# Muda a cada mudança em `classificar` (ou nas regexes que ela usa): a validação contínua (RF-TCE-9) registra a versão de cada lote conferido.
VERSAO_CLASSIFICADOR = '2026-12-12.2'
MEDIDAS = ('pagamento', 'debito', 'citacao', 'multa', 'autora', 'mencao')

AUTORA = re.compile(r'formulada por|formulada pela|oferecida por|interposta por|representante:|recorrente|impetrada por')
PAGAMENTO = re.compile(r'abstenh[ae](?:-se)? de (?:(?:efetuar|realizar|promover) )?(?:(?:novos|quaisquer|qualquer) )?(?:pagamentos?|pagar)\b'
                       r'|nao efetue pagamento|suspen(?:da|sao|der) (?:imediatamente )?(?:dos |de |os )?(?:empenhos e )?pagamentos')
RETENCAO = re.compile(r'\bretenha|retencao|retendo')
TRIBUTARIA = re.compile(r'\bimposto|\btribut|\binss\b|\biss\b|\birrf\b|\bfonte\b|\bprevidenci|\bcontribuic')   # retenção na fonte não é retenção de pagamento
# ponytail: heurística de frase. Termo de afastamento na janela da empresa derruba a medida; não entende negação distante nem dupla negação.
AFASTAMENTO = re.compile(r'\bafast|\bexclu[ia]|\bexclusao|\bcancel|\binsubsist|\bimprocedent|\bnao ha\b|\binexist|\bsem efeito|\brevog|\bdesconstitu|\bisent')
CITACAO = re.compile(r'\bcita(?:cao|da|do|r)\b')
SOLIDARIO = re.compile(r'\bsolidari|\bdebito|\bressarc|\brecolh|\bdevolv|\bconden')
DEBITO = re.compile(r'\bdebito|\bressarcimento|\btomada de contas|\bdano ao erario|\bsolidariamente')
RESPONSAVEL = re.compile(r'\bresponsavel\s*\d+\s*[:\-]')   # 'I.3 Responsável 3: EMPRESA, CNPJ ...': parte arrolada no débito
FIM_DO_ITEM = re.compile(r'\.\s+(?=[A-ZÀ-Ú])|;\s*(?:[a-z]\)|[IVXivx]+\s*[-.)–]|\d+(?:\.\d+)*\s*[-.)–])')   # '. Frase', '; b)', '; II -', '; 12 -' ('nº. 30' não corta)


def formatar_raiz(raiz: str) -> str:
    """'04216957' -> '04.216.957', a forma que a busca do TCE-RJ aceita."""
    return f'{raiz[:2]}.{raiz[2:5]}.{raiz[5:8]}'


def sem_acento(s: str) -> str:
    return ''.join(c for c in unicodedata.normalize('NFKD', s) if not unicodedata.combining(c)).lower()


def limpar_texto(texto: str) -> str:
    """O texto do documento: `<br class="br">` vira quebra de linha, as demais tags (inclui <mark>) somem."""
    texto = re.sub(r'<br[^>]*>', '\n', texto or '', flags=re.I)
    return html.unescape(re.sub(r'<[^>]+>', '', texto))


def extrair_sessao(sessao: str | None) -> tuple[str | None, str | None]:
    """(colegiado, relator) de 'Sessão de 11/12/2024-O-PLEN Relator:MMW' -> ('O-PLEN', 'MMW'); o que não casar vira None."""
    s = sessao or ''
    rel = re.search(r'Relator:\s*([A-Za-z0-9]{1,10})(?![A-Za-z0-9])', s)
    col = re.search(r'\d{4}\s*-\s*([^\s]{1,10})(?=\s|$)', s)
    return (col.group(1) if col and not col.group(1).startswith('Relator') else None), (rel.group(1) if rel else None)


def mascarar_cpfs(texto: str) -> str:
    """Todo CPF (com ou sem pontuação) vira '***456789**'; CNPJ, com ou sem pontuação, fica como está."""
    return CPF_RE.sub(lambda m: m.group(1) if m.group(1).isdigit() and len(m.group(1)) == 14 else (mascarar_cpf(m.group(1)) or m.group(1)), texto)


def achar_cnpj_da_raiz(texto: str, raiz: str) -> tuple[str, int] | None:
    """(CNPJ de 14 dígitos, posição) do primeiro CNPJ formatado do texto cuja raiz é a consultada; senão None."""
    for m in CNPJ_RE.finditer(texto):
        digitos = re.sub(r'\D', '', m.group())
        if digitos[:8] == raiz:
            return digitos, m.start()
    return None


def trecho(texto: str, pos: int, tamanho: int = 18, meia: int = 300) -> str:
    """Janela de `meia` caracteres antes e depois do CNPJ (que ocupa `tamanho`), com os espaços colapsados."""
    ini, fim = max(0, pos - meia), pos + tamanho + meia
    return (('… ' if ini > 0 else '') + ' '.join(texto[ini:fim].split()) + (' …' if fim < len(texto) else ''))[:700]


def janela_da_empresa(trecho_: str, ini: int, fim: int) -> str:
    """O pedaço do trecho que fala da empresa cujo CNPJ ocupa [ini, fim). Para trás, até o CNPJ de outra parte (o que vem antes dele
    é dela: o consórcio citado, a outra contratada); para frente, até o próximo CNPJ ou o fim da frase (';' ou '. ').
    Medido em 11/12/2026 nos 36 votos com medida da bateria: a janela inteira dava débito à integrante de consórcio citado e ao
    "considerando" sobre sobrepreço de outra compra."""
    antes = trecho_[:ini]
    outros = list(CNPJ_RE.finditer(antes))
    if outros:
        antes = antes[outros[-1].end():]
    depois = trecho_[fim:]
    corte = re.search(CNPJ_RE.pattern + r'|;|\.\s', depois)
    return antes + ' ' + (depois[:corte.start()] if corte else depois)


PRORROGACAO_RE = re.compile(r'prorroga\w*\s+de\s+prazo', re.I)


def classificar(trecho_: str, cnpj: str | None = None, natureza: str | None = None) -> str:
    """Documento de prorrogação de prazo transcreve a decisão anterior: a medida dele não é nova e vira mencao (RF-TCE-12;
    no experimento dos 20 PDFs, os 4 casos eram transcrição). Autora continua autora. A medida que o trecho indica para a empresa, lida só na janela dela (janela_da_empresa). Ordem importa: quem pede (autora)
    vem antes de tudo, para a empresa autora de uma representação não aparecer como alvo de medida (proteção contra falso positivo)."""
    m = re.escape(cnpj) if cnpj else CNPJ_RE.pattern
    achado = re.search(m, trecho_)
    if not achado:
        return 'mencao'
    if natureza and PRORROGACAO_RE.search(natureza):
        return 'autora' if classificar(trecho_, cnpj) == 'autora' else 'mencao'
    antes = trecho_[max(0, achado.start() - 120):achado.start()]
    outros = list(CNPJ_RE.finditer(antes))
    if outros:
        antes = antes[outros[-1].end():]   # o que vem antes de um CNPJ alheio é dele, não da empresa
    antes = sem_acento(antes)
    if AUTORA.search(antes):
        return 'autora'
    t = sem_acento(janela_da_empresa(trecho_, achado.start(), achado.end()))
    if AFASTAMENTO.search(t):
        return 'mencao'
    if PAGAMENTO.search(t) or (RETENCAO.search(t) and not TRIBUTARIA.search(t)):
        return 'pagamento'
    item = trecho_[achado.end():]
    fim = FIM_DO_ITEM.search(item)
    item = sem_acento(item[:fim.start()] if fim else item)   # devedores solidários: '...com a EMPRESA, CNPJ X; e com a Y, CNPJ Z, o montante de ...'
    # ponytail: 'o montante' só conta com termo de débito no trecho inteiro (em lista de devedores o termo vem antes do primeiro CNPJ); heurística.
    montante = re.search(r'\bo montante\b', item)
    if DEBITO.search(t) or RESPONSAVEL.search(antes) or (montante and SOLIDARIO.search(sem_acento(trecho_))):
        return 'debito'
    # lista de devedores citados ('com a EMPRESA, CNPJ X, o montante de ...; A citação determinada no item III ...'): apuração, não imputação.
    # Medido em 12/12/2026: 3 votos reais da raiz 10489688 caíam em 'mencao' sem esta regra.
    if CITACAO.search(t) or (montante and CITACAO.search(sem_acento(trecho_))):
        return 'citacao'
    if re.search(r'\bmultas?\b', t):
        return 'multa'
    return 'mencao'


def interpretar_resposta(status: int, corpo: bytes | str) -> tuple[str, object]:
    """('ok', json) | ('vazio', None) | ('erro', motivo). 200 só é sucesso com o formato esperado; 400 só é vazio com a mensagem do site."""
    try:
        js = json.loads(corpo)
    except (ValueError, TypeError):
        js = None
    if status == 400:
        if isinstance(js, dict) and sem_acento(str(js.get('message', ''))).strip(' .') == SEM_RESULTADOS:
            return 'vazio', None
        return 'erro', f'HTTP 400 com outra mensagem: {str(corpo)[:120]}'
    if status != 200:
        return 'erro', f'HTTP {status}'
    if not (isinstance(js, dict) and isinstance(js.get('resultados'), list) and isinstance(js.get('quantidadeTotal'), int)
            and not isinstance(js.get('quantidadeTotal'), bool)):
        return 'erro', 'HTTP 200 sem `resultados` e `quantidadeTotal`'
    return 'ok', js


def documentos_da_resposta(js: dict, raiz: str, descartes: Counter | None = None) -> list[dict]:
    """Os votos e acórdãos da página que citam a raiz como CNPJ no trecho, já com medida e CPF mascarado. Se `descartes` vier, soma nele
    'sem_cnpj' (o recorte não cita a raiz) e 'formato' (sem GUID válido ou sem numero, dv e ano inteiros); outra categoria não conta."""
    saida = []
    descartes = Counter() if descartes is None else descartes
    for proc in js.get('resultados') or []:
        for d in proc.get('resultados') or []:
            if sem_acento(str(d.get('categoria') or '')).upper() not in ('VOTO', 'ACORDAO'):
                continue
            guid = str(d.get('guidDocumento') or '')
            texto = mascarar_cpfs(limpar_texto(str(d.get('texto') or '')))
            achado = achar_cnpj_da_raiz(texto, raiz)
            if not achado:
                descartes['sem_cnpj'] += 1
                continue
            cnpj, pos = achado
            numero, dv, ano = (d.get(k) if d.get(k) is not None else proc.get(k) for k in ('numero', 'dv', 'ano'))
            if not GUID_RE.fullmatch(guid) or not all(isinstance(x, int) for x in (numero, dv, ano)):
                descartes['formato'] += 1
                continue
            titulo = str(d.get('titulo') or proc.get('titulo') or '')
            quando = re.match(r'\d{4}-\d{2}-\d{2}', str(d.get('dataDocumento') or ''))
            tr = trecho(texto, pos)
            sessao = str(d.get('observacaoDocumento') or '').strip()[:200]
            colegiado, relator = extrair_sessao(sessao)
            natureza = (titulo.split(' - ', 1)[1].strip()[:200] or None) if ' - ' in titulo else None
            saida.append({
                'raiz': raiz, 'cnpj': cnpj, 'processo': f'{numero}-{dv}/{ano}', 'numero': numero, 'dv': dv, 'ano': ano,
                'natureza': natureza,
                'orgao': (str(d.get('orgao') or proc.get('orgao') or '').strip()[:200] or None),
                'data': quando.group() if quando else None, 'sessao': sessao or None, 'relator': relator, 'colegiado': colegiado,
                'guid': guid.lower(), 'categoria': str(d['categoria'])[:20], 'versao_classificador': VERSAO_CLASSIFICADOR,
                'medida': classificar(tr, f'{cnpj[:2]}.{cnpj[2:5]}.{cnpj[5:8]}/{cnpj[8:12]}-{cnpj[12:]}', natureza), 'trecho': tr})
    return saida


_ultima = 0.0


def pedir(raiz: str, pagina: int) -> tuple[int, bytes | str]:
    """Um POST ao TCE-RJ, no máximo um a cada PAUSA segundos. Rede caída volta como (0, motivo)."""
    global _ultima
    espera = PAUSA - (time.monotonic() - _ultima)
    if espera > 0:
        time.sleep(espera)
    corpo = {'comTodasAsPalavras': formatar_raiz(raiz), 'naturezas': [], 'naturezasExcluidas': [], 'bases': {b: b == 'votos' for b in BASES},
             'baseComplementar': 1, 'retornaTextoDocumento': True, 'pagina': pagina, 'quantidadePorPagina': 50}
    req = urllib.request.Request(URL.format(p=pagina), json.dumps(corpo).encode(), {'Content-Type': 'application/json',
                                 'User-Agent': 'portal-normas-doerj (carga diaria)'})
    try:
        try:
            with urllib.request.urlopen(req, timeout=TIMEOUT) as r:
                return r.status, r.read()
        except urllib.error.HTTPError as e:
            return e.code, e.read()
    except (OSError, ValueError) as e:   # URLError, timeout e conexão derrubada são OSError
        return 0, str(e)
    finally:
        _ultima = time.monotonic()


def sem_repeticao(docs: list[dict]) -> list[dict]:
    """Um por (processo, trecho), o de data mais recente: cada fase do processo repete a mesma qualificação da empresa em voto novo
    (medido em 11/12/2026: 33 votos e 19 trechos distintos para 10 processos de uma raiz), e contar cada cópia inflaria a ficha."""
    melhor: dict[tuple, dict] = {}
    for d in docs:
        k = (d['processo'], d['trecho'])
        if k not in melhor or (d['data'] or '') > (melhor[k]['data'] or ''):
            melhor[k] = d
    return list(melhor.values())


def consultar(raiz: str) -> tuple[str, list[dict], int, Counter] | tuple[str, str]:
    """('ok'|'parcial', votos, total, descartes) | ('vazio', [], 0, Counter()) | ('erro', motivo). Pagina por quantidadeTotal (quantidadePaginas não
    é confiável). 'parcial': a paginação acabou antes de ver todos os processos; não serve para apagar votos."""
    docs: dict[str, dict] = {}
    descartes: Counter = Counter()
    vistos = total = 0
    for pagina in range(1, MAX_PAGINAS + 1):
        tipo, js = interpretar_resposta(*pedir(raiz, pagina))
        if tipo == 'erro':
            return 'erro', str(js)
        if tipo == 'vazio':
            if pagina == 1:
                return 'vazio', [], 0, Counter()
            break
        total = js['quantidadeTotal']
        if pagina == 1 and total > 0 and not js['resultados']:
            return 'erro', f'resposta inconsistente: total {total} sem resultados'
        vistos += len(js['resultados'])
        for d in documentos_da_resposta(js, raiz, descartes):
            docs.setdefault(d['guid'], d)
        if not js['resultados'] or vistos >= total:
            break
    else:
        print(f'TCE-RJ {raiz}: parou em {MAX_PAGINAS} páginas de {total} processos', file=sys.stderr)
    return ('ok' if vistos >= total else 'parcial'), sem_repeticao(list(docs.values())), total, descartes


_FILA = ('SELECT r.raiz FROM (SELECT LEFT(cnpj, 8) AS raiz FROM contratacao_empresa WHERE cnpj <> %s AND CHAR_LENGTH(cnpj) = 14'
         ' UNION SELECT LEFT(cnpj, 8) FROM siga_contrato WHERE CHAR_LENGTH(cnpj) = 14) r'
         ' LEFT JOIN tcerj_consulta c ON c.raiz = r.raiz{junta}'
         ' ORDER BY {grau}c.raiz IS NOT NULL, c.status = \'erro\' DESC, c.consultado_em, r.raiz LIMIT %s')


def raizes(conexao, lote: int) -> list[str]:
    """Raízes de CNPJ dos contratos (Diário e SIGA): primeiro as com padrão VIGENTE em caso_historico (grau 'padrao' e padrao_ate nulo), depois as com 'pista' ou com padrão
    encerrado, depois o resto; em cada grupo, nunca consultadas, depois as com erro, depois a consulta mais antiga. Sem a tabela caso_historico (migração 067) ou sem
    a coluna padrao_ate (migração 070), vale só a segunda ordem."""
    with conexao.cursor() as cur:
        try:
            cur.execute(_FILA.format(junta=' LEFT JOIN caso_historico h ON h.raiz = r.raiz',
                                     grau="(COALESCE(h.grau, '') = 'padrao' AND h.padrao_ate IS NULL) DESC, COALESCE(h.grau, '') IN ('padrao', 'pista') DESC, "), ('', lote))
        except Exception as e:   # 1146 = tabela inexistente, 1054 = coluna inexistente; qualquer outro erro continua aparecendo
            if not (e.args and e.args[0] in (1146, 1054)):
                raise
            cur.execute(_FILA.format(junta='', grau=''), ('', lote))
        return [r[0] for r in cur.fetchall() if re.fullmatch(r'\d{8}', r[0] or '')]


COLUNAS = ('raiz', 'cnpj', 'processo', 'numero', 'dv', 'ano', 'natureza', 'orgao', 'data', 'sessao', 'relator', 'colegiado', 'guid', 'categoria', 'medida', 'trecho', 'versao_classificador')


def gravar(conexao, raiz: str, status: str, total: int, votos: list[dict], descartes: Counter | None = None) -> None:
    """Uma transação por raiz. 'ok' troca os votos da raiz; 'parcial' só insere/atualiza (upsert por raiz+guid), sem apagar; 'erro' só marca a consulta e mantém os votos, o total e as colunas de
    cobertura da última consulta válida (ultima_ok_em, documentos, documentos_antes, descartes). ok e parcial registram os documentos da raiz antes e depois."""
    descartes = descartes or Counter()
    agora = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
    try:
        with conexao.cursor() as cur:
            if status in ('ok', 'parcial'):
                cur.execute('SELECT COUNT(*) FROM tcerj_voto WHERE raiz = %s', (raiz,))
                antes = cur.fetchone()[0]
                if status == 'ok':
                    cur.execute('DELETE FROM tcerj_voto WHERE raiz = %s', (raiz,))
                if votos:
                    atualiza = ','.join(f'{c}=VALUES({c})' for c in COLUNAS if c not in ('raiz', 'guid'))
                    cur.executemany(f'INSERT INTO tcerj_voto ({",".join(COLUNAS)}) VALUES ({",".join(["%s"] * len(COLUNAS))})'
                                    f' ON DUPLICATE KEY UPDATE {atualiza}', [tuple(v[c] for c in COLUNAS) for v in votos])
                cur.execute('SELECT COUNT(*) FROM tcerj_voto WHERE raiz = %s', (raiz,))
                depois = cur.fetchone()[0]
                cur.execute('INSERT INTO tcerj_consulta (raiz, consultado_em, total, status, ultima_ok_em, documentos, documentos_antes, descartados_formato,'
                            ' descartados_sem_cnpj) VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s) ON DUPLICATE KEY UPDATE consultado_em = VALUES(consultado_em),'
                            ' total = VALUES(total), status = VALUES(status), ultima_ok_em = VALUES(ultima_ok_em), documentos = VALUES(documentos),'
                            ' documentos_antes = VALUES(documentos_antes), descartados_formato = VALUES(descartados_formato),'
                            ' descartados_sem_cnpj = VALUES(descartados_sem_cnpj)',
                            (raiz, agora, total, status, agora, depois, antes, descartes['formato'], descartes['sem_cnpj']))
            else:
                cur.execute('INSERT INTO tcerj_consulta (raiz, consultado_em, total, status) VALUES (%s,%s,0,%s)'
                            ' ON DUPLICATE KEY UPDATE consultado_em = VALUES(consultado_em), status = VALUES(status)', (raiz, agora, 'erro'))
        conexao.commit()
    except Exception:
        conexao.rollback()
        raise


def carregar(conexao, lista: list[str], limite_s: float) -> dict:
    inicio, res, seguidos = time.monotonic(), {'consultadas': 0, 'com_votos': 0, 'erros': 0}, 0
    for raiz in lista:
        if time.monotonic() - inicio > limite_s:
            break
        r = consultar(raiz)
        if r[0] == 'erro':
            res['erros'] += 1
            seguidos += 1
            gravar(conexao, raiz, 'erro', 0, [])
            print(f'TCE-RJ {raiz}: erro, mantidos os votos anteriores. {r[1]}', file=sys.stderr)
            if seguidos >= ERROS_SEGUIDOS:
                print(f'TCE-RJ: {ERROS_SEGUIDOS} erros seguidos, lote interrompido (site fora?).', file=sys.stderr)
                break
            continue
        seguidos = 0
        votos, total, descartes = (r[1], r[2], r[3]) if r[0] in ('ok', 'parcial') else ([], 0, Counter())
        if r[0] == 'parcial':
            print(f'TCE-RJ {raiz}: consulta parcial ({total} processos), votos antigos mantidos.', file=sys.stderr)
        gravar(conexao, raiz, 'parcial' if r[0] == 'parcial' else 'ok', total, votos, descartes)
        res['consultadas'] += 1
        res['com_votos'] += bool(votos)
    return res


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--carregar', action='store_true')
    p.add_argument('--lote', type=int, default=600)
    p.add_argument('--minutos', type=float, default=25)
    p.add_argument('--raiz', nargs='*', help='força estas raízes (8 dígitos) em vez da fila')
    a = p.parse_args()
    if not a.carregar:
        sys.exit(__doc__)
    if a.raiz and not all(re.fullmatch(r'\d{8}', r) for r in a.raiz):
        sys.exit('--raiz pede 8 dígitos')
    c = ligar()
    try:
        print(carregar(c, a.raiz or raizes(c, a.lote), a.minutos * 60))
    finally:
        c.close()
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
