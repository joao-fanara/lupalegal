#!/bin/bash
# Atualiza a linha do tempo societária quando a Receita publica uma edição nova. Roda NESTA máquina (tarefa agendada
# "DOERJ linha do tempo", toda semana), não no cron do servidor: o quadro de sócios de edições passadas é dado pessoal e
# não pode ficar em arquivo no servidor (incidente de 25/11/2026). Aqui ficam só as linhas filtradas das contratadas.
#   1. edição mais recente no compartilhamento da Receita; já baixada -> sai sem fazer nada
#   2. lista de CNPJs contratados vem do banco pela saída padrão do ssh (sem arquivo no servidor)
#   3. baixa Sócios, Estabelecimentos e Empresas da edição, já filtrados; edição quebrada na origem -> sai com erro e tenta na semana seguinte
#   4. gera a linha do tempo com todas as edições locais e grava pela entrada padrão (substitui tudo); apaga o CSV
# Log: $PASTA/linha-tempo-mensal.log
set -euo pipefail
cd "$(dirname "$0")/.."
PASTA=/c/projetos/dados-receita-cnpj
H=${DOERJ_SSH:?defina DOERJ_SSH com o alias SSH do servidor}
R=${DOERJ_RAIZ_REMOTA:?defina DOERJ_RAIZ_REMOTA com a pasta do projeto no servidor}
T=${DOERJ_TRABALHO_REMOTO:?defina DOERJ_TRABALHO_REMOTO com a pasta de trabalho no servidor}
LOG=$PASTA/linha-tempo-mensal.log
exec >>"$LOG" 2>&1
echo "== $(date '+%Y-%m-%d %H:%M') início"

ED=$(python tools/receita_baixar_socios.py --ultima)
if [ -f "$PASTA/$ED/.socios-ok" ] && [ -f "$PASTA/$ED/.estabelecimentos-ok" ] && [ -f "$PASTA/$ED/.empresas-ok" ]; then
  echo "edição $ED já baixada: nada a fazer"; exit 0
fi
echo "edição nova: $ED"

ssh "$H" "cd $R/tools && eval \"\$($T/venv/bin/python doerj_ambiente.py)\" && $T/venv/bin/python -c \"
import doerj_prazos, doerj_vinculos
c = doerj_prazos.ligar(); print(chr(10).join(doerj_vinculos.cnpjs(c))); c.close()\"" > outputs/cnpjs.tsv.novo
[ "$(wc -l < outputs/cnpjs.tsv.novo)" -gt 1000 ] || { echo "lista de CNPJs curta demais; nada alterado"; exit 1; }
mv outputs/cnpjs.tsv.novo outputs/cnpjs.tsv

# Parte quebrada na origem é descartada pelo baixador; carrega-se o que veio e a próxima semana tenta o resto.
python tools/receita_baixar_socios.py "$PASTA" outputs/cnpjs.tsv --cadastro "$ED" || echo "aviso: parte da edição $ED não veio; segue com o que há"

CSV=$(mktemp)
trap 'rm -f "$CSV"' EXIT
python tools/receita_linha_tempo.py "$PASTA" outputs/cnpjs.tsv "$CSV"
ssh "$H" "umask 077; cd $R/tools && eval \"\$($T/venv/bin/python doerj_ambiente.py)\" && $T/venv/bin/python doerj_linha_tempo.py -" < "$CSV"
echo "== $(date '+%Y-%m-%d %H:%M') fim: $ED carregada"
