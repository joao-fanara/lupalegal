"""Valida uma cópia fixada do calendário oficial para o ensaio/recarga.

A fonte é a página do IOERJ do_seleciona_data.php. O SHA fixa o arquivo
conferido pelo operador; não autentica a origem de uma cópia desconhecida.
Uma célula por dia, com data do link coerente, é obrigatória em cada mês.
"""
from __future__ import annotations

import base64
import binascii
import calendar
import hashlib
import re
from datetime import date, timedelta
from pathlib import Path

MESES = "janeiro fevereiro março abril maio junho julho agosto setembro outubro novembro dezembro".split()
ANO = re.compile(r'<div class="titulosecao">\s*Ano de (\d{4})\s*</div>', re.I)
TABELA = re.compile(r'<table\b[^>]*\bclass="calendario"[^>]*>(.*?)</table>', re.I | re.S)
MES = re.compile(r'class="mes"[^>]*>\s*<b>\s*(\w+)\s*</b>', re.I)
DIA = re.compile(r'<td\b[^>]*\bclass="(dia|dialink)"[^>]*>(.*?)</td>', re.I | re.S)
LINK = re.compile(r'href="do_seleciona_edicao\.php\?data=([^"]+)"', re.I)


def sem_edicao_confirmada(caminho: Path, sha256: str, inicio: date, fim: date) -> set[date]:
    corpo = caminho.read_bytes()
    if hashlib.sha256(corpo).hexdigest() != sha256.lower():
        raise ValueError("SHA-256 da cópia de calendário divergente")
    try:
        texto = corpo.decode("utf-8")
    except UnicodeDecodeError:
        texto = corpo.decode("latin-1")
    partes = ANO.split(texto)[1:]
    mapa: dict[date, bool] = {}
    for ano_txt, secao in zip(partes[::2], partes[1::2]):
        ano = int(ano_txt)
        if not inicio.year <= ano <= fim.year:
            continue
        for tab in TABELA.findall(secao):
            nome = MES.search(tab)
            if nome is None or nome[1].lower() not in MESES:
                raise ValueError("mês ilegível no calendário")
            mes = MESES.index(nome[1].lower()) + 1
            cursor = date(ano, mes, 1)
            ultimo = date(ano, mes, calendar.monthrange(ano, mes)[1])
            if ultimo < inicio or cursor > fim:
                continue
            vistos = set()
            for classe, celula in DIA.findall(tab):
                try:
                    numero = int(re.sub(r"<[^>]*>", "", celula).strip())
                    dia = date(ano, mes, numero)
                except ValueError as e:
                    raise ValueError("dia ilegível no calendário") from e
                if numero in vistos or dia in mapa:
                    raise ValueError(f"dia duplicado no calendário: {dia}")
                link = LINK.findall(celula)
                tem_edicao = classe.lower() == "dialink"
                if tem_edicao:
                    try:
                        if len(link) != 1 or base64.b64decode(link[0], validate=True).decode("ascii") != dia.strftime("%Y%m%d"):
                            raise ValueError(f"link do calendário não corresponde ao dia {dia}")
                    except (UnicodeDecodeError, binascii.Error) as e:
                        raise ValueError(f"link do calendário malformado no dia {dia}") from e
                elif link or "<" in celula:
                    raise ValueError(f"célula sem edição contém link ou marcação inesperada: {dia}")
                vistos.add(numero)
                mapa[dia] = tem_edicao
            if vistos != set(range(1, ultimo.day + 1)):
                raise ValueError(f"mês incompleto no calendário: {ano}-{mes:02d}")
    data = inicio
    while data <= fim:
        if data not in mapa:
            raise ValueError(f"falta data no calendário: {data}")
        data += timedelta(days=1)
    return {dia for dia, tem_edicao in mapa.items() if inicio <= dia <= fim and not tem_edicao}
