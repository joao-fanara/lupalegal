"""Extrai do PLOA (SEPLAG-RJ) a despesa prevista por órgão e por unidade orçamentária.

    python tools/ploa_extrair.py VOLUME_I.pdf VOLUME_II.pdf 2027 > app/dados/ploa-2027.json

Fontes:
- Volume I, Anexo V (Resumo da despesa por poderes e órgãos): total, Tesouro e outras fontes de cada órgão.
- Volume II, "Síntese da aplicação por fonte de recursos" de cada UO: o TOTAL GERAL da unidade.

O texto corrido (pdftotext -layout) embaralha as colunas do Anexo V, por isso os números são lidos pelas
coordenadas das palavras (pdfplumber). No Volume II, o pdftotext identifica órgão e UO, e as coordenadas dão o número.

Conferências (o script para se alguma falhar):
- em cada órgão do Anexo V, Tesouro + outras fontes = total;
- a soma dos órgãos de cada poder = SUBTOTAL; a soma de tudo = TOTAL;
- a soma das UOs de cada órgão = total do Anexo V, exceto onde o Volume II aloca a Reserva de Contingência dentro de
  UOs (em 2027: Fazenda, Desenvolvimento Econômico e Encargos Gerais); aí a soma das diferenças tem de ser igual à Reserva.

O que muda entre 2024, 2025, 2026 e 2027 (todos tratados no código, nenhuma conferência foi afrouxada):
- Poder: 2024-2026 chamam de "MP e Autônomos" (2024-25) ou "MP" (2026); 2027 "MP". Normalizado para "MP" (ALIAS_PODERES).
- Alinhamento: em 2024 e 2025 os números ficam até ~5 pt acima/abaixo do rótulo (SUBTOTAL, TOTAL, Reserva), então não
  se casa por altura: lê-se cada coluna (Total/Tesouro/Outras, pela borda x) e casa-se a n-ésima linha de números com o
  n-ésimo rótulo, atravessando páginas (em 2027 o 65000 tem o rótulo no pé de uma página e os números na seguinte).
  Números de página (topo em 2025/26, rodapé em 2024/27) e o cabeçalho da tabela são ignorados.
- 2026: uma linha (22000) sai com "(cid:NN)" em vez de dígitos; glifo = caractere - 29, validado pelas conferências.
- 2024: a Reserva de Contingência (838.670.378) está só em parte nas Sínteses das UOs (Fazenda 601.711.833, Encargos
  2.500.000); os 234.458.545 restantes são a "Reserva a Cargo do Fundo Soberano", que o Volume II imprime só no
  Demonstrativo por Programa de Trabalho da UO 22010, fora do TOTAL GERAL da Síntese. A conferência passa a exigir
  que o resíduo seja exatamente esse valor impresso (chave "fora_das_uos" na Reserva). Nos demais anos o resíduo é 0.

Precisa de pdftotext (poppler) no PATH e de pdfplumber.
"""
from __future__ import annotations

import json
import re
import subprocess
import sys

import pdfplumber

NUM = re.compile(r'^\d{1,3}(\.\d{3})*$')
PODERES = ['DPGE', 'Legislativo', 'Judiciário', 'MP', 'Executivo']
# 2024-2026 chamam o poder de "MP e Autônomos" (2027: "MP"); normalizamos para o nome de 2027.
ALIAS_PODERES = {'MP e Autônomos': 'MP'}


def inteiro(s: str) -> int:
    return 0 if s.startswith('-') else int(s.replace('.', ''))


def decodifica_cid(t: str) -> str:
    """2026: algumas linhas do Anexo V saem sem mapeamento Unicode, como "(cid:23)(cid:26)...". A fonte é um
    subconjunto TrueType em que glifo = caractere - 29 ("." = cid:17, "0" = cid:19, "9" = cid:28, espaço = cid:3).
    Não é suposição solta: o resultado passa nas conferências Tesouro + outras = total e soma por poder = SUBTOTAL."""
    return re.sub(r'\(cid:(\d+)\)', lambda m: chr(int(m.group(1)) + 29), t)


def e_numero(t: str) -> bool:
    return bool(NUM.match(t)) or t.startswith('-----')


def coluna(w: dict) -> int:
    """0 = Total, 1 = Tesouro, 2 = Outras fontes, pela borda direita (≈370, ≈451, ≈533 em todos os anos)."""
    return 0 if w['x1'] < 410 else 1 if w['x1'] < 490 else 2


def linhas_por_coordenada(pagina) -> list[list[dict]]:
    """Linhas de RÓTULO (palavras não numéricas), de cima para baixo."""
    grupos: dict[int, list[dict]] = {}
    for w in pagina.extract_words():
        w['text'] = decodifica_cid(w['text'])
        if not e_numero(w['text']):
            grupos.setdefault(round(w['top'] / 3), []).append(w)
    return [sorted(g, key=lambda w: w['x0']) for _, g in sorted(grupos.items())]


def linhas_numericas(pagina) -> list[list[int]]:
    """Cada linha da tabela vira [total, tesouro, outras], lidas por COLUNA (x) e casadas pela ordem vertical.
    Em 2024 e 2025 os números ficam alguns pontos acima/abaixo do rótulo (SUBTOTAL, TOTAL e a Reserva de
    Contingência chegam a 5 pt de diferença), então agrupar por altura mistura linhas; a ordem dentro da coluna não."""
    cols: list[list[tuple[float, int]]] = [[], [], []]
    for w in pagina.extract_words():
        t = decodifica_cid(w['text'])
        if e_numero(t) and 300 < w['x1'] < 545 and 50 < w['top'] < 800:  # fora disso: número de página (rodapé em 2024/27, topo em 2025/26)
            cols[coluna(w)].append((w['top'], inteiro(t)))
    assert len(cols[0]) == len(cols[1]) == len(cols[2]), ('colunas com número de linhas diferente', [len(c) for c in cols])
    return [[c[i][1] for c in (sorted(x) for x in cols)] for i in range(len(cols[0]))]


def anexo_v(caminho: str) -> dict:
    orgaos, subtotais, total, poder, nome_pendente = [], {}, None, None, None
    with pdfplumber.open(caminho) as pdf:
        paginas = [p for p in pdf.pages[:120] if all(k in (p.extract_text() or '').upper()
                                                     for k in ('PODERES E ORG', 'RECURSOS DO'))]  # o sumário também cita o título
        # Os números são casados com os rótulos pela ordem, atravessando páginas: em 2027 o rótulo do 65000 fica no
        # pé de uma página e os números dele no topo da seguinte.
        numeros = iter([n for p in paginas for n in linhas_numericas(p)])
        for p in paginas:
            linhas = linhas_por_coordenada(p)
            # pula o cabeçalho da tabela (em 2027 a palavra "TOTAL" da coluna fica sozinha numa linha)
            inicio = 1 + max((i for i, ws in enumerate(linhas) if any(w['text'] == 'TESOURO' for w in ws)), default=-1)
            for ws in linhas[inicio:]:
                rotulo = ' '.join(w['text'] for w in ws)
                if rotulo in PODERES or rotulo in ALIAS_PODERES:
                    poder = ALIAS_PODERES.get(rotulo, rotulo)
                    continue
                m = re.match(r'^(\d{5}) - (.+)$', rotulo)
                linha_de_dados = bool(m) or rotulo.startswith('Reserva de Conting') or rotulo in ('SUBTOTAL', 'TOTAL')
                if linha_de_dados:
                    nums = next(numeros, None)
                    assert nums is not None, ('rótulo sem números', rotulo)
                if m:
                    orgaos.append({'codigo': m.group(1), 'nome': m.group(2), 'poder': poder,
                                   'total': nums[0], 'tesouro': nums[1], 'outras': nums[2]})
                    nome_pendente = orgaos[-1]
                elif rotulo.startswith('Reserva de Conting'):
                    orgaos.append({'codigo': 'reserva', 'nome': 'Reserva de Contingência', 'poder': poder,
                                   'total': nums[0], 'tesouro': nums[1], 'outras': nums[2]})
                elif rotulo == 'SUBTOTAL':
                    subtotais[poder] = nums[0]
                elif rotulo == 'TOTAL':
                    total = nums[0]
                elif nome_pendente and rotulo and not rotulo.isupper() and not re.match(r'^\d', rotulo)                         and len(rotulo) < 60 and 'ANEXO' not in rotulo:
                    # continuação do nome do órgão na linha de baixo ("Inovação", "de Janeiro")
                    nome_pendente['nome'] += ' ' + rotulo
                    nome_pendente = None
                else:
                    nome_pendente = None
        assert next(numeros, None) is None, 'números sem rótulo no Anexo V'
    for o in orgaos:
        assert o['tesouro'] + o['outras'] == o['total'], ('Tesouro + outras != total', o)
    for pd, st in subtotais.items():
        soma = sum(o['total'] for o in orgaos if o['poder'] == pd)
        assert soma == st, ('subtotal', pd, soma, st)
    assert total is not None and sum(o['total'] for o in orgaos) == total, ('total geral', total)
    return {'orgaos': orgaos, 'total': total}


def volume_ii(caminho: str) -> dict:
    texto = subprocess.run(['pdftotext', '-enc', 'UTF-8', '-layout', caminho, '-'],
                           capture_output=True, check=True).stdout.decode('utf-8')
    paginas = texto.split('\f')
    uos: dict[str, dict] = {}
    nomes: dict[str, str] = {}
    orgao = None
    with pdfplumber.open(caminho) as pdf:
        assert len(pdf.pages) <= len(paginas)
        for i, t in enumerate(paginas[:len(pdf.pages)]):
            uo = None
            for linha in t.split('\n'):
                m = re.match(r'\s*ÓRGÃO:\s*(\d{5})\s*-\s*(.+?)\s*$', linha)
                if m:
                    orgao = m.group(1)
                    nomes[orgao] = m.group(2)
                m = re.match(r'\s*UO:\s*(\d{5})\s*-\s*(.+?)\s*$', linha)
                if m:
                    uo = (m.group(1), m.group(2))
                if 'SÍNTESE DA APLICAÇÃO POR FONTE' in linha:
                    break
            else:
                continue
            assert uo, f'página {i + 1}: síntese sem UO'
            ws = pdf.pages[i].extract_words()
            tot = [w for j, w in enumerate(ws) if w['text'] == 'TOTAL' and j + 1 < len(ws) and ws[j + 1]['text'] == 'GERAL']
            assert tot, f'página {i + 1}: sem TOTAL GERAL'
            g = tot[-1]
            cand = [w for w in ws if NUM.match(w['text']) and w['x0'] > g['x1'] and abs(w['top'] - g['top']) < 25]
            assert cand, f'página {i + 1}: TOTAL GERAL sem número'
            cand.sort(key=lambda w: (abs(w['top'] - g['top']) > 4, w['x0']))
            assert uo[0] not in uos, f'UO repetida {uo[0]}'
            uos[uo[0]] = {'codigo': uo[0], 'nome': uo[1], 'orgao': orgao,
                          'total': inteiro(cand[0]['text']), 'pagina_pdf': i + 1}
    return uos, nomes


def reserva_fundo_soberano(caminho: str) -> int:
    texto = subprocess.run(['pdftotext', '-enc', 'UTF-8', '-layout', caminho, '-'],
                           capture_output=True, check=True).stdout.decode('utf-8')
    achados = re.findall(r'Reserva a Cargo do Fundo Soberano\s+([\d.]+)', texto)
    assert achados, 'Volume II sem a linha "Reserva a Cargo do Fundo Soberano"'
    return sum(inteiro(v) for v in set(achados))  # o valor se repete (ação e subtotais); conta uma vez


def montar(vol1: str, vol2: str, ano: int) -> dict:
    a5 = anexo_v(vol1)
    uos, nomes = volume_ii(vol2)
    for o in a5['orgaos']:
        # O Anexo V quebra nomes longos em duas linhas; o cabeçalho "ÓRGÃO:" do Volume II traz o nome inteiro.
        o['nome'] = nomes.get(o['codigo'], o['nome'])
    reserva = next(o['total'] for o in a5['orgaos'] if o['codigo'] == 'reserva')
    diferencas = 0
    for o in a5['orgaos']:
        if o['codigo'] == 'reserva':
            continue
        o['uos'] = sorted(({k: v for k, v in u.items() if k != 'orgao'} for u in uos.values() if u['orgao'] == o['codigo']),
                          key=lambda u: -u['total'])
        soma = sum(u['total'] for u in o['uos'])
        assert o['uos'], ('órgão sem UO no Volume II', o['codigo'])
        assert soma >= o['total'], ('UOs somam menos que o órgão', o['codigo'], soma, o['total'])
        o['uos_incluem_reserva'] = soma - o['total']
        diferencas += soma - o['total']
    residuo = reserva - diferencas
    if residuo:
        # 2024: parte da Reserva (234.458.545, "Reserva a Cargo do Fundo Soberano", ação 99.122.9999.9996) aparece só no
        # Demonstrativo por Programa de Trabalho da UO 22010 e fica FORA do TOTAL GERAL da Síntese dessa UO (e do órgão 22000
        # no Anexo V). A conferência equivalente: o resíduo tem de ser exatamente o valor impresso no Volume II.
        soberano = reserva_fundo_soberano(vol2)
        assert residuo == soberano, ('diferenças UO x órgão + Fundo Soberano não fecham com a Reserva', diferencas, soberano, reserva)
        next(o for o in a5['orgaos'] if o['codigo'] == 'reserva')['fora_das_uos'] = residuo
    assert {u['orgao'] for u in uos.values()} <= {o['codigo'] for o in a5['orgaos']}, 'UO de órgão fora do Anexo V'
    return {'ano': ano, 'projeto': True, 'unidade': 'R$ correntes',
            'fonte': f'PLOA {ano}, SEPLAG-RJ, Volume I (Anexo V, Resumo da despesa por poderes e órgãos) e Volume II '
                     '(síntese por fonte de recursos de cada unidade orçamentária), versões retificadas.',
            'total': a5['total'], 'orgaos': a5['orgaos']}


if __name__ == '__main__':
    if len(sys.argv) != 4:
        sys.exit(__doc__)
    sys.stdout.reconfigure(encoding='utf-8')
    json.dump(montar(sys.argv[1], sys.argv[2], int(sys.argv[3])), sys.stdout, ensure_ascii=False, indent=1)
    sys.stdout.write('\n')
