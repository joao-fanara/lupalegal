#!/usr/bin/env python3
"""Cadastro e vínculos entre contratadas, na base aberta da Receita (fase 5 do plano de empresas; DP-22).

    python tools/receita_vinculos.py PASTA_ZIPS CNPJS.tsv SAIDA.json DETALHE.csv

CNPJS.tsv: um CNPJ de 14 dígitos por linha, do Diário, do SIGA e das bases de benefícios (sai de tools/doerj_vinculos.py --exportar). Só os 8 primeiros dígitos (a raiz) são lidos.

Roda na máquina local, que tem os zip. SAIDA.json vai ao servidor e tem só dado de pessoa jurídica: abertura,
situação, UF, município (com código IBGE, tools/municipios_ibge.py), CEP e bairro da matriz, natureza jurídica e porte, e pares de CNPJ com o TIPO do vínculo. Nenhum nome de pessoa, CPF,
endereço, telefone ou e-mail sai daqui: a página diz "vínculo detectado", não o valor (decisão de 24/11/2026).
DETALHE.csv (local, em outputs/, fora do Git) guarda o que explica cada vínculo, para quem for verificar.

Vínculos, sempre entre raízes diferentes do conjunto de contratadas:
  socio      mesma pessoa no quadro (nome + CPF mascarado; estrangeiro, só o nome) ou mesmo sócio pessoa jurídica
  sociedade  uma contratada é sócia da outra
  endereco   mesmo logradouro, número, complemento e CEP (sem número não conta)
  telefone   mesmo DDD e número
  email      mesmo e-mail
Endereço, telefone ou e-mail repetido em mais de LIMITE raízes na base inteira não conta: costuma ser de
contabilidade, coworking ou escritório de registro, e daria falso positivo.
"""
from __future__ import annotations

import csv
import json
import re
import sys
import unicodedata
from itertools import combinations
from pathlib import Path

try:
    from .receita_cnpj import linhas, limpa, SITUACAO
    from .municipios_ibge import ibge, receita as municipios_receita, codigo as codigo_ibge
    from .lgpd import mascarar
except ImportError:
    from receita_cnpj import linhas, limpa, SITUACAO
    from municipios_ibge import ibge, receita as municipios_receita, codigo as codigo_ibge
    from lgpd import mascarar

LIMITE = 10
TIPOS = ('socio', 'sociedade', 'endereco', 'telefone', 'email')


def _norm(s: str) -> str:
    s = unicodedata.normalize('NFD', s.upper())
    return ' '.join(re.sub(r'[^A-Z0-9 ]', ' ', ''.join(c for c in s if unicodedata.category(c) != 'Mn')).split())


def contatos(c: list[str]) -> dict[str, set[str]]:
    """Chaves de endereço, telefone e e-mail de uma linha de Estabelecimentos."""
    saida: dict[str, set[str]] = {'endereco': set(), 'telefone': set(), 'email': set()}
    numero = _norm(c[15])
    if numero and numero not in ('SN', 'S N', '0') and re.sub(r'\D', '', c[18]):
        saida['endereco'].add('|'.join((_norm(c[13] + ' ' + c[14]), numero, _norm(c[16]), re.sub(r'\D', '', c[18]))))
    for ddd, tel in ((c[21], c[22]), (c[23], c[24])):
        d = re.sub(r'\D', '', ddd) + re.sub(r'\D', '', tel)
        if len(d) >= 10 and len(set(d[2:])) > 1:
            saida['telefone'].add(d)
    email = c[27].strip().lower()
    if '@' in email:
        saida['email'].add(email)
    return saida


def local(m: list[str], nomes: dict[str, str], tabela: dict) -> dict:
    """Município (Receita, nome e IBGE), CEP e bairro da matriz (linha de Estabelecimentos). CEP e bairro de empresa
    individual/MEI costumam ser a casa da pessoa: só a área interna lê (migração 047)."""
    mun = m[20].strip()
    nome = nomes.get(mun) if mun else None
    cep = re.sub(r'\D', '', m[18])
    return {'municipio_receita': mun or None, 'municipio_nome': nome[:80] if nome else None,
            'municipio_ibge': codigo_ibge(m[19], nome, tabela) if nome else None,
            'cep': cep if len(cep) == 8 and cep != '00000000' else None, 'bairro': ' '.join(m[17].split())[:80] or None}


def cnaes_da_linha(c: list[str]) -> set[str]:
    """CNAEs de uma linha de Estabelecimentos, de qualquer situação: o principal (coluna 11) e os secundários (coluna 12, separados por vírgula). Só código de atividade: nenhum dado pessoal."""
    return {x for x in (v.strip() for v in [c[11], *c[12].split(',')]) if re.fullmatch(r'\d{7}', x)}


def capital(s: str) -> float | None:
    """Capital social da Receita ("1000,00", vírgula decimal); vazio ou ilegível vira None."""
    try:
        return float(s.strip().replace(',', '.'))
    except ValueError:
        return None


def socios(c: list[str]) -> tuple[str, str]:
    """(chave, rótulo local) de uma linha de Sócios. PJ: 'pj:' + raiz do CNPJ do sócio."""
    if c[1] == '1':
        return 'pj:' + re.sub(r'\D', '', c[3])[:8], f'{c[2]} (CNPJ {c[3]})'
    return 'pf:' + _norm(c[2]) + '|' + (c[3] if c[1] == '2' else ''), c[2] + (f' (CPF {c[3]})' if c[1] == '2' and c[3] else '')


def vinculos(chaves: dict[str, dict[str, set[str]]], frequencia: dict[str, int], limite: int = LIMITE) -> dict[tuple[str, str], dict[str, set[str]]]:
    """chaves: raiz -> tipo -> chaves. frequencia: chave de contato -> raízes na base inteira. Devolve (raiz_a, raiz_b) -> tipo -> chaves."""
    por_chave: dict[tuple[str, str], set[str]] = {}
    for raiz, tipos in chaves.items():
        for tipo, ks in tipos.items():
            for k in ks:
                if tipo in ('endereco', 'telefone', 'email') and frequencia.get(tipo + ':' + k, 0) > limite:
                    continue
                por_chave.setdefault((tipo, k), set()).add(raiz)
    pares: dict[tuple[str, str], dict[str, set[str]]] = {}
    for (tipo, k), raizes in por_chave.items():
        for a, b in combinations(sorted(raizes), 2):
            pares.setdefault((a, b), {}).setdefault(tipo, set()).add(k)
    # Uma contratada sócia de outra: a chave 'pj:<raiz>' do sócio é a própria raiz de outra contratada.
    for raiz, tipos in chaves.items():
        for k in tipos.get('socio', ()):
            outra = k[3:] if k.startswith('pj:') else None
            if outra and outra != raiz and outra in chaves:
                a, b = sorted((raiz, outra))
                pares.setdefault((a, b), {}).setdefault('sociedade', set()).add(k)
    return pares


def explicar(tipo: str, k: str, a: str, b: str, nomes: dict[str, str], qual_em: dict[tuple[str, str], str]) -> str:
    """Texto do detalhe (área restrita): quem é o sócio e em que qualidade, ou o contato em comum."""
    if tipo == 'socio':
        return f"{nomes.get(k, k)}: {qual_em.get((a, k), '?')} em {a}; {qual_em.get((b, k), '?')} em {b}"
    if tipo == 'sociedade':
        dona = b if (b, k) in qual_em else a
        socia = b if dona == a else a
        return f"{socia} é sócia de {dona} ({qual_em.get((dona, k), '?')})"
    return k.replace('|', ', ')


def razao_social_mascarada(razao: str | None) -> str | None:
    """Nome empresarial como está na Receita, mas sem CPF completo (MEI pode trazer CPF no nome)."""
    if not razao:
        return razao
    return mascarar(razao)[0]


def main(pasta: Path, entrada: Path, saida: Path, detalhe: Path) -> None:
    raizes = {l[:8] for l in entrada.read_text(encoding='utf-8').splitlines() if re.match(r'\d{8}', l)}
    chaves: dict[str, dict[str, set[str]]] = {r: {t: set() for t in ('socio', 'endereco', 'telefone', 'email')} for r in raizes}
    matriz: dict[str, list[str]] = {}
    cnaes: dict[str, set[str]] = {r: set() for r in raizes}   # RF-INX-3: CNAEs (principal e secundários) de todos os estabelecimentos
    nomes_socio: dict[str, str] = {}
    for z in sorted(pasta.glob('Estabelecimentos*.zip')):
        for c in linhas(z):
            if c[0] in raizes:
                for tipo, ks in contatos(c).items():
                    chaves[c[0]][tipo] |= ks
                cnaes[c[0]] |= cnaes_da_linha(c)
                if c[3] == '1':
                    matriz[c[0]] = c
    procurados = {tipo + ':' + k for t in chaves.values() for tipo in ('endereco', 'telefone', 'email') for k in t[tipo]}
    frequencia: dict[str, set[str]] = {}
    for z in sorted(pasta.glob('Estabelecimentos*.zip')):
        for c in linhas(z):
            for tipo, ks in contatos(c).items():
                for k in ks:
                    chave = tipo + ':' + k
                    if chave in procurados:
                        vistos = frequencia.setdefault(chave, set())
                        if len(vistos) <= LIMITE:
                            vistos.add(c[0])
    qual = {c[0]: limpa(c[1]) for c in linhas(pasta / 'Qualificacoes.zip')}
    qual_em: dict[tuple[str, str], str] = {}   # (raiz, chave do sócio) -> qualificação nessa empresa
    for z in sorted(pasta.glob('Socios*.zip')):
        for c in linhas(z):
            if c[0] in raizes:
                k, rotulo = socios(c)
                chaves[c[0]]['socio'].add(k)
                nomes_socio[k] = rotulo
                qual_em[(c[0], k)] = qual.get(c[4], c[4])
    pares = vinculos(chaves, {k: len(v) for k, v in frequencia.items()})
    razao = {}   # razão social de hoje: comparada ao nome do Diário, mostra troca de nome com o mesmo CNPJ
    natureza_porte: dict[str, tuple[str, str, float | None]] = {}
    for z in sorted(pasta.glob('Empresas*.zip')):
        for c in linhas(z):
            if c[0] in raizes:
                razao[c[0]] = c[1]
                natureza_porte[c[0]] = (c[2].strip()[:4] or None, c[5].strip()[:2] or None, capital(c[4]))
    nomes_mun, tabela_ibge = municipios_receita(pasta), ibge()
    empresas = []
    for raiz in sorted(raizes):
        m = matriz.get(raiz)
        if not m:
            continue
        empresas.append({'raiz': raiz, 'abertura': f'{m[10][:4]}-{m[10][4:6]}-{m[10][6:8]}' if len(m[10]) == 8 and m[10] != '00000000' else None,
                         'situacao': SITUACAO.get(m[5], m[5]), 'uf': m[19], 'razao_social': razao_social_mascarada(razao.get(raiz)), 'cnae': m[11] or None, 'cnaes': sorted(cnaes[raiz]),
                         'data_situacao': f'{m[6][:4]}-{m[6][4:6]}-{m[6][6:8]}' if len(m[6]) == 8 and m[6] != '00000000' else None,
                         'natureza': natureza_porte.get(raiz, (None, None, None))[0], 'porte': natureza_porte.get(raiz, (None, None, None))[1],
                         'capital_social': natureza_porte.get(raiz, (None, None, None))[2],
                         **local(m, nomes_mun, tabela_ibge)})
    publico = [{'a': a, 'b': b, 'tipo': t} for (a, b), tipos in sorted(pares.items()) for t in sorted(tipos)]
    saida.write_text(json.dumps({'empresas': empresas, 'vinculos': publico}, ensure_ascii=False), encoding='utf-8')
    with open(detalhe, 'w', encoding='utf-8-sig', newline='') as f:
        w = csv.writer(f, delimiter=';')
        w.writerow(['Raiz A', 'Raiz B', 'Tipo', 'O que coincide (uso interno; contém dado pessoal)'])
        for (a, b), tipos in sorted(pares.items()):
            for t, ks in sorted(tipos.items()):
                for k in sorted(ks):
                    w.writerow([a, b, t, explicar(t, k, a, b, nomes_socio, qual_em)])
    print(f'{len(empresas)} empresas com matriz, {len(pares)} pares com vínculo, {len(publico)} vínculos -> {saida}')


if __name__ == '__main__':
    if len(sys.argv) != 5:
        sys.exit(__doc__)
    main(*map(Path, sys.argv[1:]))
