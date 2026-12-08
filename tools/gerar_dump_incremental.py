"""Gera o dump que ACRESCENTA anos antigos a um banco que já está no ar.

    python tools/gerar_dump_incremental.py                  # anos antes de 2019
    python tools/gerar_dump_incremental.py --antes 2019-01-01 --saida outputs/

Escreve `outputs/antigos.sql.gz`. Ligação pelo ambiente, como o `gerar_dump.py`.


POR QUE NÃO O `instalar-banco.sh`

Ele derruba as tabelas e recarrega tudo. Em 2026-10-03 o `DROP` falhou no meio
(chave estrangeira de `credito_linha`) e o site ficou 30 minutos fora do ar. Para
acrescentar linhas não se derruba nada: o arquivo só tem `INSERT IGNORE`, então
rodar duas vezes não duplica e rodar pela metade deixa o banco consistente.


O QUE VAI, E O QUE NÃO VAI

- `edicoes`, `atos`, `ato_corpo`, `ato_natureza`, `ato_ramo`: só as linhas com
  `data_pub` anterior ao corte. `INSERT IGNORE` deixa como está o que já existe.
- `ato_relacoes`: **a tabela inteira, trocada** (`DELETE` e `INSERT`). As relações
  são recalculadas sobre o acervo todo, e uma norma de 2012 passa a ser alvo
  identificável de um ato de 2024.
- `status` dos atos: um `UPDATE` que zera e reaplica `Alterado`/`Revogado`, porque
  a mesma recontagem muda também o status de linhas que já estão no ar.
- **Não vão** `credito_linha`, `pasta_titular` e `ato_prazo`: não mudam com anos
  antigos.

O `edicao_id` vai com o número do banco de origem, e o destino cria edições
novas todo dia (o cron). Para os números não colidirem, `--deslocar N --acima M`
soma N ao número das edições antigas da origem (e ao `edicao_id` dos atos delas)
quando o número é maior que M, o maior do destino. Faça isso uma vez, antes de
gerar o dump, e confira o `MAX(id)` do destino. O `--conferir` imprime os números.

As relações só são trocadas para os atos que a origem tem (até a data mais nova
dela): os atos que o destino recebeu depois mantêm o que têm.
"""

from __future__ import annotations

import argparse
import gzip
import os
import shutil
import subprocess
import sys
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent
OPCOES = [
    "--default-character-set=utf8mb4", "--no-create-info", "--complete-insert",
    "--extended-insert", "--insert-ignore", "--single-transaction",
    "--set-gtid-purged=OFF", "--no-tablespaces", "--skip-add-locks", "--skip-disable-keys",
]


def achar(nome: str) -> str:
    achado = os.environ.get(f"DOERJ_{nome.upper()}") or shutil.which(nome)
    if achado:
        return achado
    for p in Path("C:/Program Files/MySQL").glob(f"*/bin/{nome}.exe"):
        return str(p)
    sys.exit(f"Não achei o {nome}. Aponte DOERJ_{nome.upper()} para ele.")


def ligacao() -> list[str]:
    args = ["-u", os.environ.get("DOERJ_USER", "root"),
            "-h", os.environ.get("DOERJ_HOST", "127.0.0.1"),
            "-P", os.environ.get("DOERJ_PORT", "3306")]
    if os.environ.get("DOERJ_SENHA"):
        args.append("-p" + os.environ["DOERJ_SENHA"])
    return args


def consulta(banco: str, sql: str) -> str:
    r = subprocess.run([achar("mysql"), *ligacao(), banco, "-N", "-B", "-e", sql],
                       capture_output=True, text=True, encoding="utf-8")
    if r.returncode:
        sys.exit(r.stderr.strip()[:400])
    return r.stdout.strip()


def despejar(banco: str, tabela: str, onde: str | None, saida, opcoes=None) -> None:
    """Grava o dump da tabela em `saida` em blocos: o `ato_corpo` tem alguns GB, e
    capturar tudo na memória derrubou a máquina de desenvolvimento (0,6 GB livres)."""
    cmd = [achar("mysqldump"), *ligacao(), *(opcoes or OPCOES)]
    if onde:
        cmd.append(f"--where={onde}")
    cmd += [banco, tabela]
    with subprocess.Popen(cmd, stdout=subprocess.PIPE, stderr=subprocess.PIPE) as proc:
        while bloco := proc.stdout.read(1 << 20):
            saida.write(bloco)
        erro = proc.stderr.read().decode("utf-8", "replace")
    if proc.returncode:
        sys.exit(f"mysqldump de {tabela} falhou: {erro[:400]}")


def deslocar(banco: str, corte: str, n: int, acima: int) -> None:
    """Soma `n` ao número das edições antigas maiores que `acima`, e aos atos delas."""
    novas = consulta(banco, f"SELECT COUNT(*) FROM edicoes WHERE data_pub >= '{corte}' AND id > {acima}")
    if int(novas or 0):
        sys.exit(f"{novas} edição(ões) posteriores ao corte têm número acima de {acima}: "
                 "deslocar só as antigas deixaria o banco inconsistente. Confira o --acima.")
    consulta(banco, "SET FOREIGN_KEY_CHECKS=0; "
             f"UPDATE atos a JOIN edicoes e ON a.edicao_id = e.id SET a.edicao_id = e.id + {n} "
             f"WHERE e.data_pub < '{corte}' AND e.id > {acima}; "
             f"UPDATE edicoes SET id = id + {n} WHERE data_pub < '{corte}' AND id > {acima}; "
             "SET FOREIGN_KEY_CHECKS=1;")
    print(f"edições antigas com número > {acima} deslocadas em +{n}")


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--antes", default="2019-01-01", help="corte: só data_pub anterior a esta data")
    p.add_argument("--saida", type=Path, default=RAIZ / "outputs")
    p.add_argument("--banco", default=os.environ.get("DOERJ_BANCO", "doerj"))
    p.add_argument("--conferir", action="store_true", help="só imprime os números de origem")
    p.add_argument("--deslocar", type=int, default=0, help="soma N ao número das edições antigas")
    p.add_argument("--acima", type=int, default=0, help="só as de número maior que este (o maior do destino)")
    o = p.parse_args()

    corte = o.antes
    if o.deslocar:
        deslocar(o.banco, corte, o.deslocar, o.acima)
    antigos = f"(SELECT id FROM atos WHERE data_pub < '{corte}')"
    contagens = {
        "edicoes": f"SELECT COUNT(*) FROM edicoes WHERE data_pub < '{corte}'",
        "atos": f"SELECT COUNT(*) FROM atos WHERE data_pub < '{corte}'",
        "ato_corpo": f"SELECT COUNT(*) FROM ato_corpo WHERE ato_id IN {antigos}",
        "ato_relacoes": "SELECT COUNT(*) FROM ato_relacoes",
        "atos_nao_ativos": "SELECT COUNT(*) FROM atos WHERE status <> 'Ativo'",
        "max_id_edicoes": "SELECT MAX(id) FROM edicoes",
        "total_atos": "SELECT COUNT(*) FROM atos",
    }
    n = {k: int(consulta(o.banco, v) or 0) for k, v in contagens.items()}
    for k, v in n.items():
        print(f"{k:16} {v:>10}")
    if o.conferir:
        return 0

    o.saida.mkdir(parents=True, exist_ok=True)
    destino = o.saida / "antigos.sql.gz"
    cab = (
        f"-- atos antes de {corte}: {n['atos']}\n"
        f"-- total de atos na origem: {n['total_atos']}\n"
        f"-- max(id) de edicoes na origem: {n['max_id_edicoes']}\n"
        "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET UNIQUE_CHECKS=0;\n"
    )
    with gzip.open(destino, "wb", compresslevel=6) as f:
        f.write(cab.encode())
        despejar(o.banco, "edicoes", f"data_pub < '{corte}'", f)
        despejar(o.banco, "atos", f"data_pub < '{corte}'", f)
        for tabela in ("ato_corpo", "ato_natureza", "ato_ramo"):
            despejar(o.banco, tabela, f"ato_id IN {antigos}", f)
        # Relações: troca a tabela inteira. Sem `--insert-ignore`, o INSERT vem limpo.
        ate = consulta(o.banco, "SELECT MAX(data_pub) FROM atos")
        f.write(f"\nDELETE FROM ato_relacoes WHERE ato_id IN (SELECT id FROM atos WHERE data_pub <= '{ate}');\n".encode())
        despejar(o.banco, "ato_relacoes", None, f, [x for x in OPCOES if x != "--insert-ignore"])
        # Status: zera e reaplica. Só o que é Alterado ou Revogado precisa de linha.
        f.write(b"\nUPDATE atos SET status = 'Ativo' WHERE status <> 'Ativo';\n")
        linhas = consulta(o.banco, "SELECT id, status FROM atos WHERE status <> 'Ativo'")
        for lin in linhas.splitlines():
            i, st = lin.split("\t")
            f.write(f"UPDATE atos SET status = '{st}' WHERE id = '{i.replace(chr(39), chr(39) * 2)}';\n".encode())
        f.write(b"\nSET UNIQUE_CHECKS=1;\nSET FOREIGN_KEY_CHECKS=1;\n")
    print(f"\n{destino}  ({destino.stat().st_size / 1048576:.1f} MB)")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
