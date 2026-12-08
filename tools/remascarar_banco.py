"""Remascara o texto PÚBLICO já gravado no banco, com a máscara atual de `tools/lgpd.py`.

    python tools/remascarar_banco.py                          # SIMULAÇÃO (padrão): conta, não grava
    python tools/remascarar_banco.py --gravar --confirmo-que-ha-backup
    python tools/remascarar_banco.py --gravar --confirmo-que-ha-backup --tabela ato_corpo --a-partir-de CHAVE

Ligação pelo ambiente, como `doerj_carregar` (DOERJ_HOST, DOERJ_PORT, DOERJ_USER, DOERJ_SENHA, DOERJ_BANCO).

POR QUE EXISTE
A revisão de segurança de 2026-10-20 (A1) achou que a máscara deixava passar o ID funcional em dois formatos: rótulo
partido pelo layout do PDF ("ID de 2026, FUNCIONAL Nº 5098...") e "Funcional nº 4189721-8" sem o "ID". No texto bruto
de 2026 eram 351 ocorrências. A máscara foi corrigida para as cargas NOVAS; o que já está gravado (2008 em diante)
só muda com esta ferramenta.

O QUE ELA FAZ E NÃO FAZ
- Reaplica `lgpd.mascarar` (sem `manter_id_funcional`) ao texto de `ato_corpo.texto`, `atos.ementa/cabecalho/rotulo` e
  `ato_prazo.instrumento/partes/objeto`. Idempotente: texto já mascarado não muda, então rodar de novo não faz nada.
- Só grava a linha que MUDA, e só as colunas que mudam. Soma o que ocultou em `atos.documentos_ocultados`.
- NÃO toca nas tabelas `pessoal_*` (o observatório guarda ID de propósito, DP-20), nem em `edicoes` (o hash do texto
  do PDF, `sha256_texto`, é do PDF inteiro e não do que está em `ato_corpo`: continua valendo).
- NÃO imprime texto nem ID: só contagens e a última chave, para retomar.

COMO RODAR NA PRODUÇÃO (a HostGator mata o processo que passa de 120 s de CPU)
1. Faça um backup do banco e confirme que ele abre. A ferramenta só grava com `--confirmo-que-ha-backup`.
2. Rode a simulação e veja quantas linhas mudariam.
3. Rode com `--gravar`: ela trabalha em lotes e PARA sozinha ao passar de `--max-segundos` (padrão 60), dizendo com
   qual `--tabela`/`--a-partir-de` continuar. Repita até aparecer "concluído".
4. Por padrão só examina linhas que contenham "FUNC" ou " ID " solto (as formas de ID exigem uma das duas).
   `--completo` examina tudo, o que é muito mais lento e só serve para uma varredura geral.
5. Depois, regenere o `dados.sql` público (`tools/gerar_dump.py`) e confira por amostra.
"""

from __future__ import annotations

import argparse
import collections
import sys
import time
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from lgpd import CPF_OCULTO, ID_OCULTO, RG_OCULTO, mascarar  # noqa: E402

# (tabela, coluna-chave, colunas de texto, como achar o ato dono para somar documentos_ocultados)
#   "propria": a chave é o próprio id do ato; "ato_id": a coluna ato_id aponta para o ato; None: sem contador.
ALVOS = (
    ("ato_corpo", "ato_id", ("texto",), "ato_id"),
    ("atos", "id", ("ementa", "cabecalho", "rotulo"), "propria"),
    ("ato_prazo", "id", ("instrumento", "partes", "objeto"), None),
)
# "% id:%", "% id n%", "% id.%", "%/id %" e "%i.d.%" são os layouts da Rodada 3 (ver lgpd.LAYOUTS_DE_ID_RODADA3).
PRE_FILTRO = ["%func%", "% id %", "% id:%", "% id n%", "% id.%", "%/id %", "%i.d.%"]
MARCADORES = (ID_OCULTO, CPF_OCULTO, RG_OCULTO)
LIMITE_CONTADOR = 65535  # atos.documentos_ocultados é SMALLINT UNSIGNED


def remascarar_valores(valores: dict[str, str | None]) -> tuple[dict[str, str], int]:
    """Aplica a máscara a cada coluna. Devolve só as colunas que MUDAM e o total de documentos ocultados."""
    mudou: dict[str, str] = {}
    total = 0
    for coluna, texto in valores.items():
        if not texto:
            continue
        novo, _ = mascarar(texto)
        if novo != texto:
            mudou[coluna] = novo
            # Conta só o que ESTA passada ocultou: diferença de marcadores. O contador devolvido por `mascarar` também
            # soma CPF que já estava mascarado (o padrão casa de novo com "***.***.***-**") e inflaria o total.
            total += max(sum(novo.count(m) - texto.count(m) for m in MARCADORES), 1)
    return mudou, total


class RepoSQL:
    """Fala com o MySQL. Nomes de tabela e coluna vêm de `ALVOS` (constantes), nunca de entrada externa."""

    def __init__(self, cursor):
        self.cur = cursor

    def buscar(self, alvo, ultima, lote: int, completo: bool):
        tabela, chave, colunas, _ = alvo
        onde, par = [], []
        if ultima is not None:
            onde.append(f"{chave} > %s")
            par.append(ultima)
        if not completo:
            # Pré-filtro barato: as formas de ID exigem "FUNC..." ou um " ID " solto ("Fulano, ID 2810962-7, do cargo").
            onde.append("(" + " OR ".join(f"{c} LIKE %s" for c in colunas for _ in PRE_FILTRO) + ")")
            for _ in colunas:
                par += PRE_FILTRO
        sql = (f"SELECT {chave}, {', '.join(colunas)} FROM {tabela}"
               + (" WHERE " + " AND ".join(onde) if onde else "") + f" ORDER BY {chave} LIMIT %s")
        self.cur.execute(sql, (*par, lote))
        return [(linha[0], dict(zip(colunas, linha[1:]))) for linha in self.cur.fetchall()]

    def gravar(self, alvo, chave_valor, novos: dict[str, str], ocultados: int):
        tabela, chave, _, dono = alvo
        sets = ", ".join(f"{c} = %s" for c in novos)
        self.cur.execute(f"UPDATE {tabela} SET {sets} WHERE {chave} = %s", (*novos.values(), chave_valor))
        if dono and ocultados:
            self.cur.execute("UPDATE atos SET documentos_ocultados = LEAST(documentos_ocultados + %s, %s) WHERE id = %s",
                             (ocultados, LIMITE_CONTADOR, chave_valor))

    def commit(self):
        self.cur.connection.commit()


def processar(repo, alvo, *, gravar: bool, lote: int, a_partir_de, completo: bool,
              relogio=time.monotonic, orcamento: float | None = None):
    """Varre uma tabela em lotes por chave. Devolve (contagens, última chave vista, concluído?)."""
    contagens: collections.Counter = collections.Counter()
    ultima = a_partir_de
    inicio = relogio()
    while True:
        linhas = repo.buscar(alvo, ultima, lote, completo)
        if not linhas:
            return contagens, ultima, True
        for chave_valor, valores in linhas:
            contagens["examinadas"] += 1
            novos, ocultados = remascarar_valores(valores)
            if novos:
                contagens["alteradas"] += 1
                contagens["documentos ocultados"] += ocultados
                for coluna in novos:
                    contagens["coluna " + coluna] += 1
                if gravar:
                    repo.gravar(alvo, chave_valor, novos, ocultados)
            ultima = chave_valor
        if gravar:
            repo.commit()
        if orcamento is not None and relogio() - inicio >= orcamento:
            return contagens, ultima, False


def main() -> int:
    from doerj_carregar import ligar

    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--gravar", action="store_true", help="grava (o padrão é só simular)")
    p.add_argument("--confirmo-que-ha-backup", action="store_true", dest="backup",
                   help="exigido com --gravar: existe um backup recente e aberto")
    p.add_argument("--tabela", choices=[a[0] for a in ALVOS], help="só esta tabela (para retomar)")
    p.add_argument("--a-partir-de", default=None, help="retoma depois desta chave (a última impressa)")
    p.add_argument("--lote", type=int, default=200)
    p.add_argument("--max-segundos", type=float, default=60.0, help="para sozinha depois deste tempo (limite de CPU)")
    p.add_argument("--completo", action="store_true", help="examina tudo, não só linhas com FUNC (lento)")
    a = p.parse_args()
    if a.gravar and not a.backup:
        p.error("--gravar exige --confirmo-que-ha-backup: faça e confira o backup antes")

    alvos = [x for x in ALVOS if not a.tabela or x[0] == a.tabela]
    conexao = ligar()
    concluido_tudo = True
    try:
        with conexao.cursor() as cur:
            repo = RepoSQL(cur)
            restante = a.max_segundos
            for alvo in alvos:
                t0 = time.monotonic()
                inicio = a.a_partir_de if a.tabela else None
                if a.a_partir_de is not None and alvo[0] in ("ato_prazo",):
                    inicio = int(a.a_partir_de)
                contagens, ultima, concluido = processar(
                    repo, alvo, gravar=a.gravar, lote=a.lote, a_partir_de=inicio, completo=a.completo, orcamento=restante)
                restante -= time.monotonic() - t0
                resumo = ", ".join(f"{k} {v}" for k, v in sorted(contagens.items())) or "nada examinado"
                print(f"{alvo[0]}: {resumo}")
                if not concluido:
                    concluido_tudo = False
                    print(f"  PAROU por tempo. Continue com: --tabela {alvo[0]} --a-partir-de {ultima}")
                    break
    finally:
        conexao.close()
    modo = "gravado" if a.gravar else "SIMULAÇÃO (nada foi gravado)"
    print(f"{modo}; " + ("concluído" if concluido_tudo else "incompleto: repita com a retomada acima"))
    return 0


if __name__ == "__main__":
    sys.exit(main())
