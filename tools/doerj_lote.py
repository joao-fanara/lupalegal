"""Imagem de um lote da recarga e reversão que preserva o que veio depois.

  doerj_lote.py guardar  --desde 2016-02-01 --ate 2016-02-29 --pasta LOTES    antes de recarregar
  doerj_lote.py fechar   --desde ... --ate ... --pasta LOTES                  depois, com os derivados prontos
  doerj_lote.py reverter --desde ... --ate ... --pasta LOTES                  ensaio: só conta
  doerj_lote.py reverter ... --aplicar                                        devolve o estado anterior

A unidade da reversão é o ato, com todas as suas linhas. Se alguma delas mudou depois do `fechar`, ou foi conferida
por pessoa durante o lote, o ato inteiro fica como está e entra na conta de preservados. Uma transação, tudo ou nada.
O status dos atos e os prazos ficam fora da comparação porque são recalculados do resto: `reverter` refaz o status, e
`doerj_prazos.py` deve ser rodado em seguida.

Os arquivos têm o texto dos atos: ficam na pasta de trabalho do servidor (modo 600) e nunca no repositório.
"""
from __future__ import annotations

import argparse
import gzip
import hashlib
import json
import os
import sys
from collections import Counter, defaultdict
from datetime import date
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from doerj_carregar import ligar  # noqa: E402

# Pai antes de filho. Tudo que a recarga e os derivados do mês escrevem.
FILHAS = ("ato_corpo", "ato_natureza", "ato_ramo", "ato_relacoes", "contratacao_instrumento", "contratacao_empresa",
          "licitacao_publicacao", "acordo_instrumento", "ato_entidade_cargo", "credito_decreto")
# Refeita inteira por `doerj_prazos.py` a cada rodada; não prova gravação de ninguém.
REFEITAS = ("ato_prazo",)
# Relógio do banco e valor recalculado: diferença aqui não é gravação de ninguém.
VOLATEIS = {"status", "criado_em", "atualizado_em", "coletado_em", "extraido_em"}


def _impressao(linha: dict) -> str:
    util = {k: v for k, v in linha.items() if k not in VOLATEIS}
    return hashlib.sha256(json.dumps(util, sort_keys=True, ensure_ascii=False).encode()).hexdigest()


def _colunas(c, tabela: str) -> list[str]:
    c.execute("SELECT column_name FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=%s"
              " AND extra NOT LIKE '%%VIRTUAL%%' AND extra NOT LIKE '%%STORED%%' ORDER BY ordinal_position", (tabela,))
    return [r[0] for r in c.fetchall()]


def _linhas(c, tabela: str, onde: str, args) -> list[dict]:
    colunas = _colunas(c, tabela)
    c.execute(f"SELECT {','.join(f't.`{x}`' for x in colunas)} FROM `{tabela}` t {onde}", args)
    return [{k: v if v is None or isinstance(v, (int, str)) else str(v) for k, v in zip(colunas, r)}
            for r in c.fetchall()]


def fotografar(c, desde: str, ate: str) -> dict[str, list[dict]]:
    janela = "WHERE t.data_pub BETWEEN %s AND %s"
    foto = {t: _linhas(c, t, janela, (desde, ate)) for t in ("edicoes", "atos")}
    for t in FILHAS:
        foto[t] = _linhas(c, t, "JOIN atos a ON a.id=t.ato_id WHERE a.data_pub BETWEEN %s AND %s", (desde, ate))
    return foto


def _por_ato(foto: dict[str, list[dict]]) -> dict[str, dict[str, list[dict]]]:
    saida: dict[str, dict[str, list[dict]]] = defaultdict(lambda: defaultdict(list))
    for t in ("atos", *FILHAS):
        for r in foto[t]:
            saida[r["id"] if t == "atos" else r["ato_id"]][t].append(r)
    return saida


def _marca(ato: dict[str, list[dict]] | None) -> list | None:
    """Conteúdo do ato, sem depender da ordem das linhas."""
    return None if ato is None else sorted([t, _impressao(r)] for t, rs in ato.items() for r in rs)


def _conferidas(ato: dict[str, list[dict]] | None) -> Counter:
    return Counter((t, _impressao(r)) for t, rs in (ato or {}).items() for r in rs
                   if "conferido" in (r.get("origem"), r.get("status_origem")))


def _gravar_arquivo(caminho: Path, conteudo) -> None:
    caminho.parent.mkdir(parents=True, exist_ok=True)
    tmp = caminho.with_suffix(".tmp")
    with os.fdopen(os.open(tmp, os.O_WRONLY | os.O_CREAT | os.O_TRUNC, 0o600), "wb") as bruto:
        with gzip.GzipFile(fileobj=bruto, mode="wb", compresslevel=1) as z:
            z.write(json.dumps(conteudo, ensure_ascii=False).encode())
        bruto.flush()
        os.fsync(bruto.fileno())
    if _ler_arquivo(tmp) != conteudo:
        raise RuntimeError(f"a releitura de {tmp.name} não confere")
    os.replace(tmp, caminho)


def _ler_arquivo(caminho: Path):
    with gzip.open(caminho, "rb") as z:
        return json.loads(z.read())


def _inserir(c, tabela: str, linha: dict) -> None:
    nomes = ",".join(f"`{k}`" for k in linha)
    c.execute(f"INSERT INTO `{tabela}` ({nomes}) VALUES ({','.join(['%s'] * len(linha))})", tuple(linha.values()))


def _atualizar(c, tabela: str, linha: dict) -> None:
    campos = {k: v for k, v in linha.items() if k not in ("id", "status")}
    c.execute(f"UPDATE `{tabela}` SET {','.join(f'`{k}`=%s' for k in campos)} WHERE id=%s",
              (*campos.values(), linha["id"]))


def _dependentes_de_fora(c) -> list[tuple[str, str]]:
    """Tabelas com chave estrangeira para `atos` que a recarga não escreve: apagar o ato levaria linha alheia."""
    c.execute("SELECT table_name, column_name FROM information_schema.key_column_usage"
              " WHERE table_schema=DATABASE() AND referenced_table_name='atos'")
    return [(t, col) for t, col in c.fetchall() if t not in FILHAS + REFEITAS]


def reverter(c, antes: dict, depois: dict, desde: str, ate: str) -> Counter:
    c.execute("SELECT id FROM edicoes WHERE data_pub BETWEEN %s AND %s FOR UPDATE", (desde, ate))
    c.execute("SELECT id FROM atos WHERE data_pub BETWEEN %s AND %s FOR UPDATE", (desde, ate))
    agora = fotografar(c, desde, ate)
    a, d, g = _por_ato(antes), depois["atos"], _por_ato(agora)
    fora = _dependentes_de_fora(c)
    conta: Counter = Counter()
    voltar: list[str] = []
    for ident in sorted(set(a) | set(d)):
        velho, novo, atual = _marca(a.get(ident)), d.get(ident), _marca(g.get(ident))
        if velho == novo:
            conta["atos que a recarga não mudou"] += 1
        elif atual == velho:
            conta["atos já no estado anterior"] += 1
        elif atual != novo or _conferidas(g.get(ident)) - _conferidas(a.get(ident)):
            conta["atos PRESERVADOS por gravação posterior"] += 1
        elif velho is None and any(
                c.execute(f"SELECT 1 FROM `{t}` WHERE `{col}`=%s LIMIT 1", (ident,)) for t, col in fora):
            conta["atos PRESERVADOS por dependente de fora do lote"] += 1
        else:
            voltar.append(ident)
            conta["atos devolvidos" if velho else "atos criados pela recarga e removidos"] += 1

    ed_antes = {r["id"]: r for r in antes["edicoes"]}
    ed_agora = {r["id"]: r for r in agora["edicoes"]}
    for ident, r in ed_antes.items():
        if ident not in ed_agora:
            raise RuntimeError(f"a edição {ident} sumiu desde a imagem; reversão recusada")
        if _impressao(r) == depois["edicoes"].get(str(ident)):
            continue
        if _impressao(ed_agora[ident]) == depois["edicoes"].get(str(ident)):
            _atualizar(c, "edicoes", r)
            conta["edições devolvidas"] += 1
        elif _impressao(ed_agora[ident]) != _impressao(r):
            conta["edições PRESERVADAS por gravação posterior"] += 1

    for ident in voltar:
        for t in FILHAS:
            if g[ident].get(t):
                c.execute(f"DELETE FROM `{t}` WHERE ato_id=%s", (ident,))
        if ident not in a:
            c.execute("DELETE FROM atos WHERE id=%s", (ident,))
            continue
        linha = a[ident]["atos"][0]
        (_atualizar if g[ident].get("atos") else _inserir)(c, "atos", linha)
        for t in FILHAS:
            for r in a[ident].get(t, []):
                _inserir(c, t, r)

    for ident in set(map(int, depois["edicoes"])) - set(ed_antes):
        usada = any(c.execute(f"SELECT 1 FROM `{t}` WHERE edicao_id=%s LIMIT 1", (ident,))
                    for t in ("atos", "credito_anexo", "credito_linha"))
        if ident in ed_agora and not usada and _impressao(ed_agora[ident]) == depois["edicoes"][str(ident)]:
            c.execute("DELETE FROM edicoes WHERE id=%s", (ident,))
            conta["edições criadas pela recarga e removidas"] += 1
        elif ident in ed_agora:
            conta["edições novas PRESERVADAS"] += 1
    from doerj_relacoes import atualizar_status
    atualizar_status(c)
    return conta


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("acao", choices=("guardar", "fechar", "reverter"))
    p.add_argument("--desde", type=date.fromisoformat, required=True)
    p.add_argument("--ate", type=date.fromisoformat, required=True)
    p.add_argument("--pasta", type=Path, required=True)
    p.add_argument("--aplicar", action="store_true")
    o = p.parse_args()
    desde, ate = o.desde.isoformat(), o.ate.isoformat()
    antes_em, depois_em = (o.pasta / f"{desde}_{ate}-{x}.json.gz" for x in ("antes", "depois"))
    if o.acao == "guardar" and antes_em.exists():
        # Retomada no meio do mês: a imagem boa é a de antes da primeira tentativa.
        print(f"imagem anterior preservada: {antes_em.name}")
        return 0
    if o.acao != "guardar" and not antes_em.exists():
        print(f"não há imagem anterior em {antes_em}", file=sys.stderr)
        return 1
    if o.acao == "reverter" and not depois_em.exists():
        print("o lote não foi fechado: rode `fechar` antes de reverter", file=sys.stderr)
        return 1
    ligacao = ligar()
    try:
        with ligacao.cursor() as c:
            if o.acao == "reverter":
                conta = reverter(c, _ler_arquivo(antes_em), _ler_arquivo(depois_em), desde, ate)
                ligacao.commit() if o.aplicar else ligacao.rollback()
                print("reversão aplicada" if o.aplicar else "ensaio, nada gravado")
                for motivo, n in sorted(conta.items()):
                    print(f"  {motivo}: {n}")
                return 0
            foto = fotografar(c, desde, ate)
            if o.acao == "guardar":
                _gravar_arquivo(antes_em, foto)
            else:
                _gravar_arquivo(depois_em, {
                    "atos": {k: _marca(v) for k, v in _por_ato(foto).items()},
                    "edicoes": {str(r["id"]): _impressao(r) for r in foto["edicoes"]},
                })
            print(f"{o.acao}: {len(foto['edicoes'])} edição(ões), {len(foto['atos'])} ato(s)")
    except Exception:
        ligacao.rollback()
        raise
    finally:
        ligacao.close()
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
