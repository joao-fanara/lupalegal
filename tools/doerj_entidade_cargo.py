"""A entidade de cada cargo nomeado ou exonerado, por matéria (tabela ato_entidade_cargo).

    python tools/doerj_entidade_cargo.py --desde 2026-01-01                  # diagnóstico, sem escrita
    python tools/doerj_entidade_cargo.py --carregar --desde 2019-01-01 --ate 2019-06-30
    python tools/doerj_entidade_cargo.py --amostra 40 --entidade secti --desde 2019-01-01 --ate 2025-12-31

`atos.entidade_sistema` tem uma entidade só por matéria. Uma lista do Governador
ou da Casa Civil decide cargos de várias pastas, e fica com a primeira sigla que
o vocabulário encontra: em 2026 a nomeação e a exoneração da secretária de CT&I
ficaram "faetec" e "cecierj" e sumiam do filtro "SECTI" da busca.

Aqui cada decisão da matéria é lida por `candidatos()` de doerj_pessoal, que dá o
órgão do cargo pela hierarquia (o ente vinculado vale mais que a secretaria que o
supervisiona: "da Fundação CECIERJ, da Secretaria de Estado de Ciência..." é do
CECIERJ). O órgão vira entidade pelo vocabulário. Grava só (matéria, entidade,
quantas decisões): sem nome de pessoa.

Lê o texto já gravado em `ato_corpo`, sem baixar PDF. Aplicar antes a migração
034. A carga por janela é transacional e idempotente. Por causa do limite de
120 s de CPU da hospedagem, a carga histórica vai em janelas de alguns meses.
"""
from __future__ import annotations

import argparse
import collections
import json
import random
import re
from datetime import date

try:
    from .doerj_pessoal import candidatos
    from .doerj_prazos import ligar
    from .vocabulario import limpar, qual_entidade
except ImportError:
    from doerj_pessoal import candidatos
    from doerj_prazos import ligar
    from vocabulario import limpar, qual_entidade

# As subsecretarias são a própria pasta (ver Acervo::SUBSECRETARIAS no PHP).
SUBSECRETARIAS = {"subsis", "subcon", "subinov"}
# A SECTI pelo nome do órgão do cargo. Mais tolerante que o vocabulário geral:
# o Diário já escreveu "Secretaria de Estado Ciência" (24/03/2026), sem o "de".
# A SEDEICSCTI ("...Comércio, Serviços, Ciência, Tecnologia e Inovação") não casa:
# de agosto a 16/09/2026 a SECTI não existia como pasta.
SECTI = re.compile(r"secretaria de estado (?:de |da )?ciencia,? tecnologia")
# "Fundação X, vinculada à Secretaria de Estado de Ciência": o cargo é da fundação. Quando o PDF parte o
# nome da fundação no meio ("da FunRio de Janeiro, 06 de março de 2024 dação de Apoio...", portaria 683 de
# 13/03/2024), o extrator não reconhece o ente e o órgão cai na secretaria; esta frase desfaz o engano.
VINCULADA_A = re.compile(r"vinculad[ao]s?\s+(?:a|à)\s+secretaria de estado (?:de |da )?ciencia")
# Os mesmos verbos que abrem decisão em doerj_pessoal (RE_VERBO), para o índice FULLTEXT pré-filtrar.
VERBOS = "nomear nomeia exonerar exonera"


def entidade_do_orgao(orgao: str | None) -> str | None:
    """A chave da entidade (Acervo::ENTIDADES) a que pertence o órgão do cargo, ou None se não é do sistema."""
    if not orgao:
        return None
    alvo = limpar(orgao)
    if SECTI.search(alvo):
        return "secti"
    entidade = qual_entidade(alvo)
    if entidade in SUBSECRETARIAS:
        return "secti"
    return entidade


def entidade_da_decisao(decisao: dict) -> str | None:
    """A entidade do cargo de uma decisão de `candidatos()`.

    Cargo que caiu na SECTI mas cujo trecho diz "vinculada à Secretaria de Estado de
    Ciência" é da vinculada: vale a sigla dela no trecho, e sem sigla não entra."""
    entidade = entidade_do_orgao(decisao.get("orgao_cargo"))
    if entidade == "secti":
        trecho = limpar(decisao.get("evidencia") or "")
        if VINCULADA_A.search(trecho):
            outra = qual_entidade(trecho)
            return None if outra in (None, "secti", *SUBSECRETARIAS) else outra
    return entidade


def entidades_da_materia(texto: str, ato_id: str = "", data_pub: str = "") -> collections.Counter:
    """Quantas decisões da matéria têm cargo de cada entidade do sistema."""
    conta: collections.Counter = collections.Counter()
    for c in candidatos({"texto": texto, "id_ioerj": ato_id, "data_pub": data_pub}):
        entidade = entidade_da_decisao(c)
        if entidade:
            conta[entidade] += 1
    return conta


def _materias(cur, desde: date, ate: date):
    cur.execute(
        "SELECT a.id, a.data_pub, c.texto FROM atos a JOIN ato_corpo c ON c.ato_id = a.id"
        " WHERE a.data_pub BETWEEN %s AND %s AND MATCH(c.texto) AGAINST (%s IN BOOLEAN MODE)",
        (desde, ate, VERBOS),
    )
    return cur.fetchall()


def processar(conexao, desde: date, ate: date, escrever: bool = False) -> dict:
    totais: collections.Counter = collections.Counter()
    try:
        with conexao.cursor() as cur:
            materias = _materias(cur, desde, ate)
            if escrever:
                cur.execute(
                    "DELETE e FROM ato_entidade_cargo e JOIN atos a ON a.id = e.ato_id"
                    " WHERE a.data_pub BETWEEN %s AND %s",
                    (desde, ate),
                )
            for ato, pub, texto in materias:
                totais["materias_lidas"] += 1
                conta = entidades_da_materia(texto, ato, str(pub))
                for entidade, n in conta.items():
                    totais[entidade] += 1
                    if escrever:
                        cur.execute(
                            "INSERT INTO ato_entidade_cargo (ato_id, entidade, decisoes) VALUES (%s, %s, %s)",
                            (ato, entidade, min(n, 65535)),
                        )
        if escrever:
            conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return dict(totais)


def amostra(conexao, desde: date, ate: date, entidade: str, semente: int = 17) -> list[dict]:
    """Decisões sorteadas cujo cargo foi atribuído à entidade, em matérias que a classificação deixou fora dela.

    É o que a tabela acrescenta ao filtro, e é o que precisa ser conferido à mão
    antes de publicar."""
    fora = {"secti", *SUBSECRETARIAS} if entidade == "secti" else {entidade}
    achadas = []
    with conexao.cursor() as cur:
        cur.execute(
            "SELECT a.id, a.data_pub, a.entidade_sistema, c.texto FROM atos a JOIN ato_corpo c ON c.ato_id = a.id"
            " WHERE a.data_pub BETWEEN %s AND %s AND MATCH(c.texto) AGAINST (%s IN BOOLEAN MODE)",
            (desde, ate, VERBOS),
        )
        for ato, pub, classe, texto in cur.fetchall():
            if classe in fora:
                continue
            for c in candidatos({"texto": texto, "id_ioerj": ato, "data_pub": str(pub)}):
                if entidade_da_decisao(c) == entidade:
                    achadas.append({"ato_id": ato, "classe": classe, "orgao_cargo": c["orgao_cargo"],
                                    "trecho": c["evidencia"][:420]})
    random.Random(semente).shuffle(achadas)
    return achadas


def autoteste() -> int:
    casos = [
        ("Secretaria de Estado de Ciência, Tecnologia e Inovação", "secti"),
        ("Secretaria de Estado Ciência, Tecnologia e Inovação", "secti"),
        ("Fundação Centro de Ciências e Educação Superior à Distância do Estado do Rio de Janeiro", "cecierj"),
        ("Fundação de Apoio à Escola Técnica do Estado do Rio de Janeiro", "faetec"),
        ("Secretaria de Estado de Desenvolvimento Econômico, Indústria, Comércio, Serviços, Ciência, Tecnologia e Inovação", None),
        ("Secretaria de Estado da Casa Civil", None),
        (None, None),
    ]
    falhas = [(o, e, entidade_do_orgao(o)) for o, e in casos if entidade_do_orgao(o) != e]
    for o, e, r in falhas:
        print(f"FALHA {o!r}: esperava {e}, deu {r}")
    print("autoteste ok" if not falhas else f"{len(falhas)} falha(s)")
    return 1 if falhas else 0


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--carregar", action="store_true", help="grava na tabela ato_entidade_cargo")
    p.add_argument("--desde", type=date.fromisoformat, default=date(1900, 1, 1))
    p.add_argument("--ate", type=date.fromisoformat, default=date.max)
    p.add_argument("--amostra", type=int, help="sorteia N decisões que a tabela acrescenta a --entidade e imprime")
    p.add_argument("--entidade", default="secti")
    p.add_argument("--autoteste", action="store_true")
    args = p.parse_args()
    if args.autoteste:
        return autoteste()
    c = ligar()
    try:
        if args.amostra:
            achadas = amostra(c, args.desde, args.ate, args.entidade)
            for linha in achadas[: args.amostra]:
                print(json.dumps(linha, ensure_ascii=False))
            print(json.dumps({"decisoes_acrescentadas": len(achadas),
                              "materias_acrescentadas": len({a["ato_id"] for a in achadas})}))
        else:
            print(processar(c, args.desde, args.ate, args.carregar))
    finally:
        c.close()
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
