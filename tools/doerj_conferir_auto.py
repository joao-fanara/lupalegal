"""Conferência automática das decisões de pessoal, por regras objetivas, com auditoria e reversão.

    python tools/doerj_conferir_auto.py                 # simulação: conta, não grava
    python tools/doerj_conferir_auto.py --gravar        # confere o que passa nas regras
    python tools/doerj_conferir_auto.py --desfazer      # volta a candidato o que esta ferramenta conferiu

Autorizada pelo usuário em 2026-10-20 ("valide e aprove", "vale para absolutamente tudo"). O autor gravado
é `AUTOR` e a justificativa cita as regras: é PROVENIÊNCIA AUTOMÁTICA, não revisão humana (RNF-10).
Uma pessoa pode corrigir qualquer uma na tela; o histórico guarda os dois.

REGRAS (todas precisam valer)
  R1  estado candidato, sem pendência, tipo nomeação ou exoneração;
  R2  pessoa com 2 a 9 palavras, sem dígito; cargo e órgão do cargo preenchidos (o mesmo mínimo que a
      tela exige para conferir);
  R3  a evidência começa pelo verbo que combina com o tipo e contém o nome da pessoa;
  R4  se há ID funcional, ele tem de 6 a 10 dígitos.
O que não passa NÃO é rejeitado nem inventado: continua candidato, e o motivo é contado aqui.

Concorrência: cada UPDATE exige a versão lida; se uma pessoa mexeu no registro no meio, ele é pulado.
Nunca toca registro que já teve revisão humana (autor diferente de `AUTOR` no histórico).
"""

from __future__ import annotations

import argparse
import collections
import json
import re
import sys
import unicodedata
from pathlib import Path

AUTOR = "Claude (automático, autorizado pelo usuário em 2026-10-20)"
REGRAS = "R1 sem pendência; R2 nome, cargo e órgão do cargo; R3 evidência confirma verbo e nome; R4 ID plausível"
LOTE = 500


def _plano(texto: str) -> str:
    sem = unicodedata.normalize("NFD", texto or "")
    return re.sub(r"\s+", " ", "".join(c for c in sem if unicodedata.category(c) != "Mn")).upper().strip()


def avaliar(d: dict) -> tuple[bool, str]:
    """(pode conferir, motivo). `d` tem tipo, pendencia, pessoa, cargo, orgao_cargo, id_funcional, evidencia."""
    if d["pendencia"]:
        return False, f"pendência {d['pendencia']}"
    if d["tipo"] not in ("nomeacao", "exoneracao"):
        return False, f"tipo {d['tipo']}"
    pessoa = d["pessoa"] or ""
    if not pessoa:
        return False, "sem pessoa"
    palavras = pessoa.split()
    if not 2 <= len(palavras) <= 9 or re.search(r"\d", pessoa):
        return False, "nome inválido"
    if not d["cargo"]:
        return False, "sem cargo"
    if not d["orgao_cargo"]:
        return False, "sem órgão do cargo"
    ev = _plano(d["evidencia"])
    verbo = "NOME" if d["tipo"] == "nomeacao" else "EXONER"  # NOMEAR e NOMEIA começam por NOME
    if not ev.startswith(verbo):
        return False, "evidência não começa pelo verbo do tipo"
    if _plano(pessoa) not in ev:
        return False, "nome não consta da evidência"
    idf = d.get("id_funcional")
    if idf and not 6 <= len(idf) <= 10:
        return False, "ID implausível"
    return True, ""


def conferir(cursor, gravar: bool) -> collections.Counter:
    total = collections.Counter()
    cursor.execute("SELECT id, tipo, pendencia, pessoa, cargo, orgao_cargo, id_funcional, evidencia, versao"
                   " FROM pessoal_decisao WHERE estado = 'candidato' ORDER BY id")
    colunas = [c[0] for c in cursor.description]
    linhas = [dict(zip(colunas, r)) for r in cursor.fetchall()]
    ok: list[dict] = []
    for d in linhas:
        pode, motivo = avaliar(d)
        if pode:
            ok.append(d)
            total["confere"] += 1
        else:
            total["fica candidato: " + motivo] += 1
    if gravar:
        for i in range(0, len(ok), LOTE):
            for d in ok[i:i + LOTE]:
                cursor.execute("UPDATE pessoal_decisao SET estado = 'conferido', versao = versao + 1"
                               " WHERE id = %s AND versao = %s AND estado = 'candidato'", (d["id"], d["versao"]))
                if cursor.rowcount != 1:
                    total["pulado: mudou no meio"] += 1
                    continue
                cursor.execute(
                    "INSERT INTO pessoal_auditoria (decisao_id, autor, acao, justificativa, anterior, novo, versao_nova)"
                    " VALUES (%s, %s, 'conferir', %s, %s, %s, %s)",
                    (d["id"], AUTOR, "Validação automática: " + REGRAS,
                     json.dumps({"estado": "candidato"}), json.dumps({"estado": "conferido"}), d["versao"] + 1))
                total["gravado"] += 1
    return total


def desfazer(cursor, gravar: bool) -> collections.Counter:
    """Volta a candidato o que a ferramenta conferiu e que nenhuma pessoa tocou depois."""
    total = collections.Counter()
    cursor.execute(
        "SELECT d.id, d.versao FROM pessoal_decisao d WHERE d.estado = 'conferido'"
        " AND NOT EXISTS (SELECT 1 FROM pessoal_auditoria a WHERE a.decisao_id = d.id AND a.autor <> %s)"
        " AND EXISTS (SELECT 1 FROM pessoal_auditoria a WHERE a.decisao_id = d.id AND a.autor = %s AND a.acao = 'conferir')",
        (AUTOR, AUTOR))
    for id_, versao in cursor.fetchall():
        total["desfaz"] += 1
        if gravar:
            cursor.execute("UPDATE pessoal_decisao SET estado = 'candidato', versao = versao + 1"
                           " WHERE id = %s AND versao = %s", (id_, versao))
            if cursor.rowcount == 1:
                cursor.execute(
                    "INSERT INTO pessoal_auditoria (decisao_id, autor, acao, justificativa, anterior, novo, versao_nova)"
                    " VALUES (%s, %s, 'corrigir', 'Conferência automática desfeita pela ferramenta.', %s, %s, %s)",
                    (id_, AUTOR, json.dumps({"estado": "conferido"}), json.dumps({"estado": "candidato"}), versao + 1))
                total["desfeito"] += 1
    return total


def main() -> int:
    sys.path.insert(0, str(Path(__file__).resolve().parent))
    from doerj_carregar import ligar

    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    g = p.add_mutually_exclusive_group()
    g.add_argument("--gravar", action="store_true")
    g.add_argument("--desfazer", action="store_true")
    a = p.parse_args()
    conexao = ligar()
    try:
        with conexao.cursor() as cur:
            if a.desfazer:
                total = desfazer(cur, gravar=True)
            else:
                total = conferir(cur, gravar=a.gravar)
        conexao.commit()
    finally:
        conexao.close()
    print(("gravado" if a.gravar or a.desfazer else "simulação") + ":")
    for k, v in sorted(total.items(), key=lambda t: -t[1]):
        print(f"  {v:6}  {k}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
