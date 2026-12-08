"""Imprime `export DOERJ_...` lidos do config.php do servidor, para rodar as ferramentas por SSH sem arquivo intermediário:

    ssh hostgator-fanara 'cd ~/doerj/tools && eval "$(~/doerj-var/venv/bin/python doerj_ambiente.py)" && \
        ~/doerj-var/venv/bin/python doerj_socios.py - 2026-10' < socios.csv

A saída tem a senha do banco: só serve para o `eval`, nunca para log nem arquivo.
"""
from __future__ import annotations

import shlex
from pathlib import Path

try:
    from .doerj_cron import ler_banco
except ImportError:
    from doerj_cron import ler_banco

if __name__ == '__main__':
    b = ler_banco(Path(__file__).resolve().parent.parent / 'config' / 'config.php')
    for k, v in (('DOERJ_HOST', b.host), ('DOERJ_PORT', str(b.porta)), ('DOERJ_USER', b.usuario),
                 ('DOERJ_SENHA', b.senha), ('DOERJ_BANCO', b.nome)):
        print(f'export {k}={shlex.quote(str(v))}')
