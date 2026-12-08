"""Aplica ao banco os papéis de anexo definidos em `backend/seed/pessoal-papeis-anexo-2026.json`.

    python tools/doerj_papeis.py            # só confere e mostra o que faria
    python tools/doerj_papeis.py --gravar   # grava

Ligação pelo ambiente, como `doerj_carregar` (DOERJ_HOST, DOERJ_PORT, DOERJ_USER, DOERJ_SENHA, DOERJ_BANCO).

O arquivo foi preenchido automaticamente por leitura do artigo de cada decreto, por autorização do
usuário em 2026-10-20. O autor gravado diz isso (`AUTOR`): é proveniência automática, não conferência
humana.

REGRAS
- Idempotente: o mesmo papel já gravado por esta ferramenta não gera linha nova nem histórico.
- Nunca sobrescreve um papel definido por uma pessoa na tela: se o autor atual não é `AUTOR`, o anexo
  é pulado e listado.
- Anexo do arquivo que não tem linhas no banco é avisado, e anexo com linhas e sem papel também.
"""

from __future__ import annotations

import argparse
import json
import sys
from pathlib import Path

PAPEIS = {"nomeacao", "exoneracao", "transferencia", "outro"}
AUTOR = "Claude (automático, autorizado pelo usuário em 2026-10-20)"
ARQUIVO = Path(__file__).resolve().parent.parent / "backend" / "seed" / "pessoal-papeis-anexo-2026.json"


def ler_papeis(caminho: Path = ARQUIVO) -> list[dict]:
    """Lê e valida o arquivo. Levanta ValueError se algo não fecha."""
    itens = json.loads(caminho.read_text(encoding="utf-8"))["papeis"]
    vistos: set[tuple[str, str]] = set()
    for p in itens:
        chave = (p["id_ioerj"], p["anexo"])
        if chave in vistos:
            raise ValueError(f"anexo repetido: {chave}")
        vistos.add(chave)
        if p["papel"] not in PAPEIS:
            raise ValueError(f"papel inválido em {chave}: {p['papel']}")
        if len(p["base"].strip()) < 10:
            raise ValueError(f"sem base (artigo) em {chave}")
    return itens


def aplicar(cursor, itens: list[dict], gravar: bool) -> dict[str, list]:
    """Aplica os papéis com o cursor dado. Devolve o que fez/pulou, por categoria."""
    r: dict[str, list] = {"novos": [], "iguais": [], "trocados": [], "humanos": [], "sem_linhas": []}
    for p in itens:
        cursor.execute("SELECT COUNT(*) FROM pessoal_anexo_linha WHERE id_ioerj = %s AND anexo = %s",
                       (p["id_ioerj"], p["anexo"]))
        if cursor.fetchone()[0] == 0:
            r["sem_linhas"].append((p["id_ioerj"], p["anexo"]))
            continue
        cursor.execute("SELECT papel, autor, versao FROM pessoal_anexo_papel WHERE id_ioerj = %s AND anexo = %s",
                       (p["id_ioerj"], p["anexo"]))
        atual = cursor.fetchone()
        chave = (p["id_ioerj"], p["anexo"])
        if atual is None:
            r["novos"].append(chave)
            if gravar:
                cursor.execute("INSERT INTO pessoal_anexo_papel (id_ioerj, anexo, papel, autor, justificativa)"
                               " VALUES (%s, %s, %s, %s, %s)", (*chave, p["papel"], AUTOR, p["base"]))
                cursor.execute("INSERT INTO pessoal_anexo_papel_hist (id_ioerj, anexo, autor, papel_antes, papel_depois,"
                               " justificativa, versao_nova) VALUES (%s, %s, %s, NULL, %s, %s, 1)",
                               (*chave, AUTOR, p["papel"], p["base"]))
        elif atual[1] != AUTOR:
            r["humanos"].append(chave)
        elif atual[0] == p["papel"]:
            r["iguais"].append(chave)
        else:
            r["trocados"].append(chave)
            if gravar:
                # Só se continua sendo a versão e o autor lidos acima: uma pessoa que definiu o papel entre a
                # leitura e a gravação não pode ser sobrescrita pela ferramenta.
                cursor.execute("UPDATE pessoal_anexo_papel SET papel = %s, justificativa = %s, versao = versao + 1"
                               " WHERE id_ioerj = %s AND anexo = %s AND autor = %s AND versao = %s",
                               (p["papel"], p["base"], *chave, AUTOR, atual[2]))
                if cursor.rowcount != 1:
                    r["trocados"].remove(chave)
                    r["humanos"].append(chave)
                    continue
                cursor.execute("INSERT INTO pessoal_anexo_papel_hist (id_ioerj, anexo, autor, papel_antes, papel_depois,"
                               " justificativa, versao_nova) VALUES (%s, %s, %s, %s, %s, %s, %s)",
                               (*chave, AUTOR, atual[0], p["papel"], p["base"], atual[2] + 1))
    return r


def main() -> int:
    sys.path.insert(0, str(Path(__file__).resolve().parent))
    from doerj_carregar import ligar

    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--gravar", action="store_true")
    a = p.parse_args()
    itens = ler_papeis()
    conexao = ligar()
    try:
        with conexao.cursor() as cur:
            r = aplicar(cur, itens, a.gravar)
            cur.execute("SELECT DISTINCT l.id_ioerj, l.anexo FROM pessoal_anexo_linha l"
                        " LEFT JOIN pessoal_anexo_papel p ON p.id_ioerj = l.id_ioerj AND p.anexo = l.anexo"
                        " WHERE p.papel IS NULL")
            sem_papel = cur.fetchall()
        if a.gravar:
            conexao.commit()
    finally:
        conexao.close()
    print(("gravado" if a.gravar else "simulação") + ": " + ", ".join(f"{k} {len(v)}" for k, v in r.items()))
    if r["humanos"]:
        print("  pulados por já terem papel definido por uma pessoa:", r["humanos"])
    if r["sem_linhas"]:
        print("  no arquivo e sem linhas no banco:", r["sem_linhas"])
    print(f"  anexos com linhas e sem papel agora: {len(sem_papel) if a.gravar else len(sem_papel) - len(r['novos'])}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
