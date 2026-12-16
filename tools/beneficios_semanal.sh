#!/bin/bash
set -euo pipefail
umask 077
cd "$(dirname "$0")"
venv="$HOME/doerj-var/venv/bin/python"
ambiente=$("$venv" doerj_ambiente.py)
eval "$ambiente"
unset ambiente
exec flock -n "$HOME/doerj-var/beneficios.lock" "$venv" doerj_beneficios.py "$@"
