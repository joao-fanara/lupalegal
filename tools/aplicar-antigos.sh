#!/bin/bash
#
# Acrescenta os anos antigos a um banco que já está no ar, RODANDO NO SERVIDOR.
#
#   DOERJ_RAIZ=<pasta do projeto> DOERJ_BANCO_DIR=<pasta dos dumps> setsid nohup bash aplicar-antigos.sh > aplicar-antigos.log 2>&1 < /dev/null &
#
# Aplica `$DOERJ_BANCO_DIR/antigos.sql.gz`, gerado por
# `tools/gerar_dump_incremental.py`. Diferente do `instalar-banco.sh`, **não derruba
# nenhuma tabela**: o arquivo só tem `INSERT IGNORE`, a troca das relações e o
# status. Pode ser rodado de novo se a hospedagem interromper o processo.
#
# Lê a credencial do `config.php`, como o instalador. Senha em linha de comando
# fica no histórico do shell e na lista de processos.

set -euo pipefail

RAIZ=${DOERJ_RAIZ:?defina DOERJ_RAIZ com a pasta do projeto no servidor}
CONFIG=$RAIZ/config/config.php
ARQ=${DOERJ_BANCO_DIR:?defina DOERJ_BANCO_DIR com a pasta dos dumps}/antigos.sql.gz

ler() { php -r "\$c = require \"$CONFIG\"; echo \$c[\"banco\"][\"$1\"] ?? \"\";"; }
NOME=$(ler nome); USUARIO=$(ler usuario); SENHA=$(ler senha)
[ -n "$SENHA" ] || { echo "A senha em $CONFIG está vazia." >&2; exit 1; }

CNF=$(mktemp); chmod 600 "$CNF"
trap 'rm -f "$CNF"' EXIT
# Entre aspas: o `#` de uma senha vira comentário no formato .cnf (ver docs/publicacao.md).
printf '[client]\nuser=%s\npassword="%s"\nhost=localhost\n' "$USUARIO" "$SENHA" > "$CNF"
M="mysql --defaults-extra-file=$CNF $NOME"

echo "[$(date +%T)] conferindo o arquivo e o banco..."
gzip -t "$ARQ"
if ps -u "$USER" -o cmd | grep -E "doerj_cron|doerj_carregar|instalar-banco" | grep -v grep >/dev/null; then
  echo "O cron ou uma carga está rodando; tente de novo depois." >&2; exit 1
fi
ATOS_ANTES=$($M -N -B -e "SELECT COUNT(*) FROM atos")
echo "atos antes: $ATOS_ANTES | cabeçalho do dump: $(gunzip -c "$ARQ" | head -3 | tr '\n' ' ')"

BK=$HOME/backup-banco-antes-antigos-$(date +%Y%m%d-%H%M).sql.gz
echo "[$(date +%T)] guardando o banco atual em $BK..."
mysqldump --defaults-extra-file="$CNF" --no-tablespaces "$NOME" | gzip > "$BK"
gzip -t "$BK"
echo "[$(date +%T)] backup ok ($(du -h "$BK" | cut -f1))"

echo "[$(date +%T)] aplicando os anos antigos..."
gunzip -c "$ARQ" | $M
echo "[$(date +%T)] aplicado."

echo "Contagens:"
$M -e "SELECT (SELECT COUNT(*) FROM atos) AS atos, (SELECT COUNT(*) FROM ato_corpo) AS corpos,
              (SELECT COUNT(*) FROM edicoes) AS edicoes, (SELECT MAX(id) FROM edicoes) AS max_edicao,
              (SELECT COUNT(*) FROM ato_relacoes) AS relacoes,
              (SELECT COUNT(*) FROM atos WHERE status='Alterado') AS alterados,
              (SELECT COUNT(*) FROM atos WHERE status='Revogado') AS revogados,
              (SELECT MIN(data_pub) FROM atos) AS primeira, (SELECT MAX(data_pub) FROM atos) AS ultima;"
echo "[$(date +%T)] FIM"
