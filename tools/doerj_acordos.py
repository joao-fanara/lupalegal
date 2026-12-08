"""Deriva convênios, cooperações, acordos e protocolos do sistema SECTI.

    python tools/doerj_acordos.py                 # diagnóstico, sem escrita
    python tools/doerj_acordos.py --carregar      # carga inicial completa
    python tools/doerj_acordos.py --carregar --desde 2026-10-20
    python tools/doerj_acordos.py --carregar --desde 2019-01-01 --ate 2019-12-31   # um ano por vez

Duas fontes: o extrato do instrumento (INSTRUMENTO/PARTES/OBJETO) e a portaria
que designa gestor, fiscal ou coordenador do acordo. Ficam de fora convênio de
estágio, doação, acordo de não divulgação e contratos. Aplicar antes a
migração 033. A carga por janela é transacional e idempotente.
"""
from __future__ import annotations

import argparse
from datetime import date
import re

try:
    from .doerj_contratacoes import MATERIA_SEGUINTE, normalizar, processo_lido
    from .doerj_prazos import blocos, campos, ler, ligar, primeira_data
    from .vocabulario import ENTIDADES
except ImportError:
    from doerj_contratacoes import MATERIA_SEGUINTE, normalizar, processo_lido
    from doerj_prazos import blocos, campos, ler, ligar, primeira_data
    from vocabulario import ENTIDADES

ACORDO = re.compile(r'convenio|cooperacao|\bacordo\b|protocolo de intencoes|memorando de entendimento')
FORA = re.compile(r'estagio|doacao|nao divulgacao|confidencialidade|\bnda\b|\bcontrato\b|comodato')
NUMERO = re.compile(r'n[º°o.]*\s*([a-z]?\d[\w./-]*)|\b([a-z]?\d+[\w.-]*/\d{2,4})\b', re.I)
# A parte do próprio sistema SECTI, com sigla depois de hífen ou entre parênteses.
# Os nomes completos vêm antes dos padrões curtos do vocabulário, senão sobra
# "Darcy Ribeiro" ou "de Amparo à Pesquisa do" como se fosse parceiro.
NOMES_COMPLETOS = [
    r'fundacao carlos chagas filho de amparo a pesquisa do estado do rio de janeiro',
    r'universidade estadual (?:do )?norte fluminense(?: darcy ribeiro)?',
    r'fundacao (?:centro de ciencias e )?educacao superior a distancia do estado do rio de janeiro',
    r'fundacao centro de ciencias e educacao superior a distancia',
    r'(?:fundacao )?universidade do estado do rio de janeiro',
    r'fundacao de apoio a escola tecnica do estado do rio de janeiro',
    r'secretaria de estado de (?:desenvolvimento economico, industria, comercio, servicos, )?ciencia,? tecnologia e inovacao',
]
SISTEMA = re.compile(r'(?:' + '|'.join(NOMES_COMPLETOS + list(ENTIDADES.values())) + r')'
                     r'(?:\s*(?:-|/|\()\s*(?:faperj|uerj|uenf|cecierj|faetec|secti)\)?)?'
                     r'|(?:^|(?<=, )|(?<=; )|(?<= e ))o?\s*estado do rio de janeiro\b'
                     r'(?:,?\s*(?:por intermedio|atraves) d[aoe]s?)?')
CONECTIVO = re.compile(r'^(?:(?:e|a|o|as|os|com)\s+|[\s,;:.\-–])+|(?:\s+(?:e|a|o|as|os)|[\s,;:\-–]|(?<![A-Za-z]\.[A-Za-z])\.)+$', re.I)
MUNICIPIO = re.compile(r'(?:munic[ií]pio|prefeitura(?: municipal)?|c[âa]mara municipal)\s+d[eoa]s?\s+'
                       r'([A-ZÀ-Ýa-zà-ý][\wÀ-ý\' ]{2,40}?)(?=\s*(?:[-,;.(/]|\be\b|\batrav[eé]s\b|\bpor\b|$))', re.I)
TIPOS = [
    ('municipio', r'\bmunic|prefeitura'),
    ('empresa', r'^empresa\b|inova simples|\bs\.? ?a$|\bltda\b|\bs\.?/?a\.?$|\bs/a\b|\beireli\b|\bme\b$|\bepp\b|companhia|petrobras|petroleo|\binc\b|\bllc\b|\bgmbh\b'),
    ('publico', r'secretaria|ministerio|tribunal|defensoria|procuradoria|governo|\bfederal\b|embrapa|fiocruz|'
                r'oswaldo cruz|cnpq|capes|finep|\bdetran\b|policia|bombeiros|\binea\b|cedae|autarquia|agencia|'
                r'departamento|comissao nacional|aeronautica|marinha|exercito|^uniaob|ministerio publico'),
    ('ensino', r'univers|institute|school|college|colegio|stazione|faculdade|instituto|escola|centro (?:universitario|de pesquisa)|fundacao'),
]
DESIGNACAO = re.compile(
    r'(?:gestor|gestora|fiscal|coordenador|coordenadora)\b[^.;]{0,60}?\bd[oa]s?\s+'
    r'(?P<inst>(?:\d+\s*[º°ªo]?\s*)?(?:termo aditivo (?:de|ao)\s+)?(?:conv[eê]nio|termo de coopera\w+|'
    r'acordo de coopera\w+|coopera\w+ t[eé]cnica|protocolo de inten\w+)(?:\s+t[eé]cnica)?'
    r'(?:\s*(?:n[º°o.]*\s*)?[a-z]?\d[\w./-]*)?)'
    r'\s*(?:,?\s*(?:que\s+)?entre\s+si\s+celebram|,?\s*(?:celebrad[oa]\s+)?entre|-)\s+'
    r'(?P<partes>.{5,240}?)(?=,?\s*(?:pelo per[ií]odo|processo|com vig[eê]ncia|$)|\.\s)', re.I)


def parceiro(partes: str) -> str | None:
    """As partes menos o próprio sistema SECTI."""
    t = re.sub(r'^.*?\bque entre si celebram\b', '', ' '.join(partes.split()), flags=re.I)
    n = normalizar(t)
    pedacos, inicio = [], 0
    for m in SISTEMA.finditer(n):
        pedacos.append(t[inicio:m.start()])
        inicio = m.end()
    pedacos.append(t[inicio:])
    limpos = [CONECTIVO.sub('', p).strip() for p in pedacos]
    limpos = [p for p in limpos if len(p) > 2 and not re.fullmatch(r'[\W\d_]*', p)]
    return '; '.join(limpos)[:300] or None


def tipo_parceiro(nome: str | None) -> str:
    n = normalizar(nome or '')
    return next((tipo for tipo, padrao in TIPOS if re.search(padrao, n)), 'outro')


def municipio(nome: str | None) -> str | None:
    m = MUNICIPIO.search(nome or '')
    return ' '.join(m.group(1).split()).title().replace(' Do ', ' do ').replace(' Da ', ' da ') \
        .replace(' De ', ' de ').replace(' Dos ', ' dos ').replace(' Das ', ' das ')[:80] if m else None


def numero(instrumento: str) -> str | None:
    m = NUMERO.search(instrumento)
    return (m.group(1) or m.group(2)).strip('.-/') if m else None


def registro(fonte: str, inst: str, partes: str, processo: str | None, **extra) -> dict | None:
    nome = parceiro(partes)
    if not nome:
        return None
    aditivo = bool(re.search(r'aditivo|apostilamento|retificacao', normalizar(inst)))
    return {'fonte': fonte, 'tipo': 'aditivo' if aditivo else 'acordo', 'numero': numero(inst),
            'instrumento': inst[:300], 'partes': partes[:500], 'parceiro': nome,
            'tipo_parceiro': tipo_parceiro(nome), 'municipio': municipio(nome), 'processo': processo,
            'objeto': None, 'assinatura': None, 'inicio': None, 'fim': None, 'como': None, **extra}


def extratos(texto: str, data_pub: date, processo: str | None = None) -> list[dict]:
    saida = []
    for bloco in blocos(texto):
        c = {k: MATERIA_SEGUINTE.split(v, maxsplit=1)[0] for k, v in campos(bloco).items()}
        inst, partes, objeto = c.get('INSTRUMENTO', ''), c.get('PARTES', ''), c.get('OBJETO', '')
        if not ACORDO.search(normalizar(inst)) or FORA.search(normalizar(inst)) \
                or re.search(r'estagio|doacao', normalizar(objeto)):
            continue
        prazo = ler('. '.join(k + ': ' + v for k, v in c.items()), data_pub) or {}
        r = registro('extrato', inst, partes, processo_lido(bloco, processo), objeto=objeto[:700] or None,
                     assinatura=primeira_data(c.get('DATA DA ASSINATURA') or c.get('DATA DE ASSINATURA') or ''),
                     inicio=prazo.get('inicio'), fim=prazo.get('fim'), como=prazo.get('como'))
        if r:
            saida.append(r)
    return saida


def designacoes(texto: str, processo: str | None = None) -> list[dict]:
    t = ' '.join(texto.split())
    saida, vistos = [], set()
    for m in DESIGNACAO.finditer(t):
        if re.search(r'estagio', normalizar(m.group(0))):
            continue
        seguinte = t[m.end():m.end() + 300]
        r = registro('portaria', m.group('inst'), m.group('partes'), processo_lido(seguinte, processo))
        if r and (r['parceiro'], r['numero']) not in vistos:
            vistos.add((r['parceiro'], r['numero']))
            saida.append(r)
    return saida


def ler_materia(texto: str, data_pub: date, processo: str | None = None) -> list[dict]:
    if 'INSTRUMENTO:' in texto.upper():
        return extratos(texto, data_pub, processo)
    return designacoes(texto, processo)


def processar(conexao, desde: date, escrever: bool = False, ate: date = date.max) -> dict:
    totais = {'materias': 0, 'extrato': 0, 'portaria': 0}
    try:
        with conexao.cursor() as cur:
            cur.execute(
                'SELECT a.id,a.data_pub,a.processo,c.texto FROM atos a JOIN ato_corpo c ON c.ato_id=a.id '
                'WHERE a.entidade_sistema IS NOT NULL AND a.data_pub BETWEEN %s AND %s '
                "AND (c.texto LIKE '%%onv_nio%%' OR c.texto LIKE '%%oopera__o%%' OR c.texto LIKE '%%cordo%%' "
                "OR c.texto LIKE '%%rotocolo de inten%%' OR c.texto LIKE '%%emorando de entendimento%%')", (desde, ate))
            materias = cur.fetchall()
            if escrever:
                cur.execute('DELETE d FROM acordo_instrumento d JOIN atos a ON a.id=d.ato_id WHERE a.data_pub BETWEEN %s AND %s',
                            (desde, ate))
            for ato, pub, processo, texto in materias:
                totais['materias'] += 1
                for ordem, r in enumerate(ler_materia(texto, pub, processo)):
                    totais[r['fonte']] += 1
                    if escrever:
                        colunas = ['ato_id', 'ordem'] + list(r)
                        cur.execute('INSERT INTO acordo_instrumento (' + ','.join(colunas) + ') VALUES ('
                                    + ','.join(['%s'] * len(colunas)) + ')', [ato, ordem] + list(r.values()))
        if escrever:
            conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return totais


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__)
    p.add_argument('--carregar', action='store_true')
    p.add_argument('--desde', type=date.fromisoformat, default=date(1900, 1, 1))
    p.add_argument('--ate', type=date.fromisoformat, default=date.max)
    args = p.parse_args()
    c = ligar()
    try:
        print(processar(c, args.desde, args.carregar, args.ate))
    finally:
        c.close()
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
