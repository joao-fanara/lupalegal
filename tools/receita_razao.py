#!/usr/bin/env python3
"""CNPJ pela razão social, na base aberta da Receita (fase 4 do plano de empresas; DP-21, opção a).

    python tools/receita_razao.py PASTA_ZIPS NOMES.tsv SAIDA.csv

NOMES.tsv: uma empresa por linha, `nome_normalizado<TAB>nome` (sai de `contratacao_empresa` sem CNPJ).
Roda na máquina local, que tem os zip (7 GB); o servidor só recebe SAIDA.csv (só dados de pessoa jurídica,
nenhum sócio) e o grava em `empresa_cnpj_razao` com `tools/doerj_cnpj_razao.py`.

Regra: a razão social normalizada (sem acento, sem pontuação nem espaço) tem de bater inteira. Um só CNPJ
básico (raiz) com esse nome: aceito. Vários: fica o único com matriz ativa; se ainda sobrar mais de um, ou
nenhum, a linha sai SEM CNPJ e com o número de candidatos, à espera de conferência. CNPJ completo = matriz.
"""
from __future__ import annotations

import csv
import re
import sys
import unicodedata
from pathlib import Path

try:
    from .receita_cnpj import linhas, SITUACAO
except ImportError:
    from receita_cnpj import linhas, SITUACAO

_SEM_ACENTO = {c: unicodedata.normalize('NFD', chr(c))[0] for c in range(0xC0, 0x100)}
CAMPOS = ['nome_normalizado', 'cnpj', 'razao_receita', 'situacao', 'uf', 'criterio', 'candidatos', 'origem']


def _eireli(t: str) -> str:
    return re.sub(r'\bEIRELLI\b', 'EIRELI', t)   # grafia com dois L


def chave(nome: str) -> str:
    """Razão social comparável: maiúsculas sem acento, só letras e dígitos ("S.A." e "S/A" viram "SA")."""
    return re.sub(r'[^A-Z0-9]', '', _eireli(nome.upper().translate(_SEM_ACENTO)))


_PORTE = re.compile(r'(?:EPP|MEI|ME)$')


def sem_porte(k: str) -> str:
    """"ALFALTDAEPP" -> "ALFALTDA": a Receita guarda o porte à parte, quase nunca na razão social."""
    return _PORTE.sub('', k) if k.endswith('LTDA' + 'EPP') or k.endswith('LTDAME') or k.endswith('LTDAMEI') else k


_FORMA = r'(?:LTDA|LIMITADA|EIRELI|S\s*/\s*A|S\.\s*A\.?|SA|EPP|MEI|ME|SLU)'
# Texto que a leitura do extrato cola ao nome: artigo e "empresa" na frente, número de processo ou contrato
# na frente, e a frase seguinte ("... LTDA aquisição de medicamentos") depois da forma jurídica.
_ARTIGO = re.compile(r'^(?:(?:A|O)\s+)?(?:(?:EMPRESA|SOCIEDADE(?:\s+EMPRESARIA)?)\s+)?')
# Número de processo ou contrato na frente ("N 83 2022 HURHC", "05/2023/HURHC."): tokens só de dígitos e
# separadores (com um código depois da barra), e um código curto logo depois deles. "3D PROJETOS" fica.
_NUMERO_NA_FRENTE = re.compile(
    r'^(?:(?:N|NO|NR|NUM)\.?\s+(?:\d[\d./-]*\s+)+(?:[A-Z]{2,6}\.?\s+(?=\S))?'   # "N 83 2022 HURHC"
    r'|(?:[\d./-]*\d[\d./-]*/[A-Z]{2,8}\.?\s+)+'                              # "05/2023/HURHC."
    r'|(?:\d{1,4}/\d{2,4}\s+)+)')                                             # "12/2024"; "65.736.606 NOME" (MEI) fica
_DEPOIS_DA_FORMA = re.compile(r'^(\S.*?\s' + _FORMA + r'\b(?:\s*-?\s*(?:ME|EPP))?)\s+\S.*$')
_VAZIAS = {'LTDA', 'LIMITADA', 'EIRELI', 'SA', 'S', 'A', 'EPP', 'MEI', 'ME', 'SLU', 'DE', 'DA', 'DO', 'DAS', 'DOS', 'E', 'EM', 'CIA'}


def limpar(nome: str) -> str:
    """Tira do nome o que a leitura colou nele; não inventa nada, só corta."""
    t = ' '.join(re.sub(r'[^A-Z0-9/. -]', ' ', _eireli(nome.upper().translate(_SEM_ACENTO))).split())
    t = _NUMERO_NA_FRENTE.sub('', _ARTIGO.sub('', t))
    m = _DEPOIS_DA_FORMA.match(t)
    t = (m.group(1) if m else t).strip(' .-')
    return re.sub(r'(?:\s+\d{5,})+$', '', t)   # CPF, CNPJ ou matrícula colados no fim


def palavras(nome: str) -> str:
    """Chave aproximada: as palavras distintivas, sem forma jurídica nem conectivos, em ordem alfabética.
    "Comércio de Papéis Alfa Ltda" e "ALFA COMERCIO PAPEIS EIRELI" dão a mesma chave. Menos de 2 palavras: vazia."""
    ps = sorted(set(re.sub(r'[^A-Z0-9 ]', ' ', _eireli(nome.upper().translate(_SEM_ACENTO))).split()) - _VAZIAS)
    return ' '.join(ps) if len(ps) >= 2 else ''


# MEI: a razão social na Receita é a raiz do CNPJ + o nome, e o extrato às vezes traz isso ("15.549.560 MARIA DA SILVA").
_MEI_NO_NOME = re.compile(r'\s*(\d(?:[. ]?\d){7})(?!\d)[\s.-]*(\S.*)$')


def resolver(alvos: dict[str, str], empresas, estabelecimentos) -> list[dict]:
    """alvos: nome_normalizado -> nome. empresas e estabelecimentos: linhas dos arquivos da Receita.

    Tentativas, da mais segura para a menos: nome inteiro igual; sem ME/EPP no fim; nome limpo (sem o texto
    que a leitura colou) igual; e, por último, as mesmas palavras distintivas em qualquer ordem e com outra
    forma jurídica. Só a última é marcada origem='aproximada': a página pede conferência e ela fica fora dos
    vínculos e alertas."""
    tentativas = {}
    mei: dict[str, tuple[str, str]] = {}   # nome_normalizado -> (raiz no nome, chave do nome sem os dígitos)
    for nn, nome in alvos.items():
        # Sem nenhuma palavra distintiva ("LTDA", "ME", "S.A."), nem a busca exata: existe na Receita uma empresa
        # chamada literalmente "LTDA", e o lixo da leitura casava com ela (achado na conferência de 25/11/2026).
        if not {w for w in re.sub(r'[^A-Z0-9 ]', ' ', nome.upper().translate(_SEM_ACENTO)).split() if len(w) >= 2} - _VAZIAS:
            tentativas[nn] = []
            continue
        m = _MEI_NO_NOME.match(nome)
        if m and chave(m.group(2)):
            mei[nn] = (re.sub(r'\D', '', m.group(1)), chave(m.group(2)))
        exata = chave(nome)
        lp = limpar(nome)
        # Nome limpo só vale com 2 ou mais palavras distintivas: "DA SILVA" ou "ME" casariam com qualquer um.
        limpo = chave(lp) if palavras(lp) else ''
        tentativas[nn] = [(exata, '', 'razao'), (sem_porte(exata), ' (sem ME/EPP)', 'razao'),
                          (limpo, ' (nome limpo)', 'aproximada'), (sem_porte(limpo), ' (nome limpo)', 'aproximada'),
                          ('~' + palavras(lp), ' (mesmas palavras)', 'aproximada')]
    procuradas = {k for ts in tentativas.values() for k, _, _ in ts if k and k != '~'}
    achados: dict[str, set[str]] = {}   # chave -> raízes
    razao: dict[str, str] = {}
    raiz_mei = {raiz for raiz, _ in mei.values()}
    mei_ok: set[str] = set()   # raízes MEI cuja razão social é a raiz + o mesmo nome (mesma passada de `empresas`)
    for c in empresas:
        if c[0] in raiz_mei:
            razao[c[0]] = c[1]
            mei_ok.add(c[0])
        for k in (chave(c[1]), '~' + palavras(c[1])):
            if k in procuradas:
                achados.setdefault(k, set()).add(c[0])
                razao[c[0]] = c[1]
    raizes = set().union(*achados.values()) if achados else set()
    mei = {nn: v for nn, v in mei.items() if v[0] in mei_ok and chave(razao[v[0]])[8:] == v[1] and chave(razao[v[0]])[:8] == v[0]}
    raizes |= {raiz for raiz, _ in mei.values()}
    matriz: dict[str, tuple] = {}       # raiz -> (cnpj, situação, uf)
    for c in estabelecimentos:
        if c[0] in raizes and c[3] == '1':
            matriz[c[0]] = (c[0] + c[1] + c[2], c[5], c[19])
    saida = []
    for nn, ts in tentativas.items():
        cands, sufixo, origem = [], '', ''
        if nn in mei and mei[nn][0] in matriz:
            ts = [(None, ' (MEI, raiz no nome)', 'razao')] + ts
            achados_mei = {None: {mei[nn][0]}}
        else:
            achados_mei = {}
        for k, suf, org in ts:
            a = achados_mei.get(k) if k is None else achados.get(k)
            if (k is None or (k and k != '~')) and a:
                cands, sufixo, origem = sorted(a), suf, org
                break
        escolha, criterio = None, ('sem correspondência' if not cands else '')
        if len(cands) == 1:
            escolha, criterio = cands[0], 'única' + sufixo
        elif len(cands) > 1:
            ativas = [r for r in cands if matriz.get(r, ('', '', ''))[1] == '02']
            escolha, criterio = (ativas[0], 'única ativa' + sufixo) if len(ativas) == 1 else (None, 'ambígua' + sufixo)
        if escolha and escolha not in matriz:
            escolha, criterio = None, 'sem matriz'
        m = matriz.get(escolha) if escolha else None
        saida.append({'nome_normalizado': nn, 'cnpj': m[0] if m else '', 'razao_receita': razao.get(escolha, '') if m else '',
                      'situacao': SITUACAO.get(m[1], m[1]) if m else '', 'uf': m[2] if m else '',
                      'criterio': criterio, 'candidatos': len(cands), 'origem': origem if m else ''})
    return saida


def main(pasta: Path, nomes: Path, saida: Path) -> None:
    alvos = dict(l.split('\t', 1) for l in nomes.read_text(encoding='utf-8').splitlines() if '\t' in l)
    empresas = (c for z in sorted(pasta.glob('Empresas*.zip')) for c in linhas(z))
    estab = (c for z in sorted(pasta.glob('Estabelecimentos*.zip')) for c in linhas(z))
    resultado = resolver(alvos, empresas, estab)
    with open(saida, 'w', encoding='utf-8', newline='') as f:
        w = csv.DictWriter(f, fieldnames=CAMPOS, delimiter=';')
        w.writeheader()
        w.writerows(resultado)
    com = sum(1 for r in resultado if r['cnpj'])
    print(f'{len(resultado)} nomes, {com} com CNPJ ({100 * com / max(len(resultado), 1):.1f}%) -> {saida}')


if __name__ == '__main__':
    if len(sys.argv) != 4:
        sys.exit(__doc__)
    main(Path(sys.argv[1]), Path(sys.argv[2]), Path(sys.argv[3]))
