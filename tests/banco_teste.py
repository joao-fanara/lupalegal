"""Banco MySQL de teste com nome próprio por execução (evita colisão entre provas simultâneas)."""
import atexit
import os
import secrets

import pymysql


def criar(cur, base: str) -> str:
    """Cria `<base>_<8 hex>` e agenda o DROP ao fim do processo (conexão nova); devolve o nome."""
    nome = f"{base}_{secrets.token_hex(4)}"
    cur.execute(f"CREATE DATABASE {nome} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")

    def apagar() -> None:
        try:
            c = pymysql.connect(host=os.getenv("DOERJ_HOST", "127.0.0.1"), port=int(os.getenv("DOERJ_PORT", "3307")),
                                user=os.getenv("DOERJ_USER", "root"), password=os.getenv("DOERJ_SENHA", ""))
            c.cursor().execute(f"DROP DATABASE IF EXISTS {nome}")
            c.close()
        except Exception:
            pass

    atexit.register(apagar)
    return nome
