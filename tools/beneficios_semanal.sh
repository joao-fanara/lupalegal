#!/bin/bash
set -euo pipefail
umask 077
cd "$(dirname "$0")"
venv="$HOME/doerj-var/venv/bin/python"
# No cron do cPanel, /usr/bin/php pode ser CGI.
php_dir="${DOERJ_PHP_DIR:-/usr/local/bin}"
ambiente=$(PATH="$php_dir:${PATH:-/usr/bin:/bin}" "$venv" doerj_ambiente.py)
eval "$ambiente"
unset ambiente
exec flock -n "$HOME/doerj-var/beneficios.lock" "$venv" doerj_beneficios.py "$@"
