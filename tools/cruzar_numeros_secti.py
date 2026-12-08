"""Cruzamento das hipóteses 162 / 129 / 33 (quadro, exonerados, retornos) com o que o banco tem.

    python tools/cruzar_numeros_secti.py

SÓ LEITURA. Imprime contagens; nunca nome nem ID. As definições estão fixas aqui, no topo, ANTES de ler o
resultado, para não serem ajustadas até o número bater (regra do projeto: as hipóteses não são critério de ajuste).

Definições
- Pessoa = ID funcional (chave forte). Decisão sem ID não entra na contagem de pessoas e é contada à parte.
- Escopo = cargos da SECTI (antiga e nova) e da SEDEICSCTI (a fusão de 06/08 a 16/09/2026).
- Exonerado = pessoa com decisão individual de exoneração nesses órgãos, OU linha de anexo cujo papel é
  exoneração, nos atos que o texto liga a esses órgãos (ANEXOS_EXONERACAO).
- Retorno = exonerado que tem, DEPOIS da exoneração, nomeação nesses órgãos (decisão individual) ou linha de
  anexo de nomeação/transferência (ANEXOS_ENTRADA).
- "Transferência de ocupante" (consideram-se exonerados os atuais ocupantes e ficam nomeados os do anexo) NÃO é
  saída definitiva (spec): fica de fora de Exonerado e é mostrada à parte.
"""

from __future__ import annotations

import re
import sys
import unicodedata
from datetime import date
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from doerj_carregar import ligar  # noqa: E402

FUSAO = date(2026, 8, 6)       # Decreto 50.413: cria a SEDEICSCTI e extingue a SECTI antiga
RECRIACAO = date(2026, 9, 16)  # Decreto 50.472: recria a SECTI

ESCOPO_SQL = ("(orgao_cargo LIKE 'Secretaria de Estado de Ciência, Tecnologia e Inovação%'"
              " OR orgao_cargo LIKE 'Secretaria de Estado de Desenvolvimento Econômico, Indústria, Comércio, Serviços, Ciência%')")

# Anexos ligados a esses órgãos pelo TEXTO do ato (título do ato ou artigo): matéria -> (data, papel esperado).
# 2754812 e 2756442: atos do Secretário da Casa Civil que EXONERAM os relacionados "na estrutura organizacional da
# SEDEICSCTI". 2764009 III: Decreto 50.472, transfere cargos "vagos e ocupados" da SEDEICS para a SECTI.
ANEXOS_EXONERACAO = {"2754812": "ÚNICO", "2756442": "ÚNICO"}
ANEXOS_ENTRADA = {"2764009": "III"}


def _nome(texto):
    """Chave de nome: sem acento, maiúscula, espaços únicos. Homônimos viram o mesmo nome: ver o aviso no relatório."""
    sem = unicodedata.normalize("NFD", texto or "")
    return re.sub(r"\s+", " ", "".join(c for c in sem if unicodedata.category(c) != "Mn")).upper().strip()


def eventos(cur):
    """[(id_funcional|None, nome, data, 'saida'|'entrada'|'transf', origem)]."""
    ev = []
    cur.execute(f"SELECT id_funcional, pessoa, data_pub, tipo FROM pessoal_decisao WHERE {ESCOPO_SQL}"
                " AND tipo IN ('exoneracao','nomeacao') AND pessoa IS NOT NULL")
    for idf, nome, d, tipo in cur.fetchall():
        ev.append((idf, _nome(nome), d, "saida" if tipo == "exoneracao" else "entrada", "decisão individual"))
    for mat, anexo in ANEXOS_EXONERACAO.items():
        cur.execute("SELECT id_funcional, pessoa, data_pub FROM pessoal_anexo_linha WHERE id_ioerj=%s AND anexo=%s", (mat, anexo))
        ev += [(i, _nome(n), d, "saida", "anexo de exoneração") for i, n, d in cur.fetchall()]
    for mat, anexo in ANEXOS_ENTRADA.items():
        cur.execute("SELECT id_funcional, pessoa, data_pub FROM pessoal_anexo_linha WHERE id_ioerj=%s AND anexo=%s", (mat, anexo))
        ev += [(i, _nome(n), d, "transf", "anexo de transferência") for i, n, d in cur.fetchall()]
    return ev


def _chaves(idf, nome):
    return {("id", idf)} if idf else set()


def contar(ev, de: date, ate: date):
    """Exonerados na janela e retornos (nomeados/transferidos para o escopo DEPOIS da exoneração)."""
    saidas = {}  # pessoa -> (primeira data, id, nome)
    for idf, nome, d, k, o in ev:
        if k == "saida" and de <= d <= ate:
            chave = idf or ("nome", nome)
            if chave not in saidas or d < saidas[chave][0]:
                saidas[chave] = (d, idf, nome)
    por_id, por_nome = set(), set()
    ids = {v[1]: c for c, v in saidas.items() if v[1]}
    nomes = {v[2]: c for c, v in saidas.items()}
    for idf, nome, d, k, o in ev:
        if k not in ("entrada", "transf"):
            continue
        if idf in ids and d > saidas[ids[idf]][0]:
            por_id.add(ids[idf])
        if nome in nomes and d > saidas[nomes[nome]][0]:
            por_nome.add(nomes[nome])
    return len(saidas), len(por_id), len(por_nome | por_id), len(por_nome - por_id)


def main() -> int:
    conexao = ligar()
    try:
        with conexao.cursor() as cur:
            ev = eventos(cur)
            cur.execute(f"SELECT tipo, COUNT(*), COUNT(DISTINCT id_funcional), SUM(id_funcional IS NULL) FROM pessoal_decisao"
                        f" WHERE {ESCOPO_SQL} GROUP BY tipo")
            geral = cur.fetchall()
    finally:
        conexao.close()
    print("Decisões individuais no escopo (SECTI antiga/nova + SEDEICSCTI):")
    for tipo, n, p, sem in geral:
        print(f"  {tipo}: {n} decisões, {p} IDs distintos, {sem} sem ID")
    janelas = [
        ("2026 inteiro (01/01 a 19/10)", date(2026, 1, 1), date(2026, 10, 19)),
        ("antes da fusão (01/01 a 05/08)", date(2026, 1, 1), date(2026, 8, 5)),
        ("fusão: 06/08 a 15/09", FUSAO, date(2026, 9, 15)),
        ("a partir da recriação: 16/09 a 19/10", RECRIACAO, date(2026, 10, 19)),
        ("06/08 a 19/10", FUSAO, date(2026, 10, 19)),
    ]
    print("\nExonerados (pessoas) e retornos [pelo ID | por ID ou nome idêntico | só pelo nome]:")
    for nome, de, ate in janelas:
        n, r_id, r_todos, r_so_nome = contar(ev, de, ate)
        print(f"  {nome:40} exonerados {n:4} | retornos {r_id:3} | {r_todos:3} | {r_so_nome:3}")
    print("\nAviso: 'por nome idêntico' junta homônimos; é um teto, não uma contagem confirmada.")
    entradas_recriacao = {(i or ("nome", n)) for i, n, d, k, o in ev if k in ("entrada", "transf") and d >= RECRIACAO}
    print(f"\nPessoas nomeadas/transferidas para a SECTI a partir de 16/09 (decisão individual + Anexo III): {len(entradas_recriacao)}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
