"""Candidato privado. Migração/latch de leitores exige homologação separada."""
import fcntl
import hashlib
import json
import os
import re
import stat
import uuid
from contextlib import contextmanager
from pathlib import Path


class CargaPendente(RuntimeError):
    pass


def sync_dir(pasta):
    fd = os.open(pasta, os.O_RDONLY | os.O_DIRECTORY)
    try:
        os.fsync(fd)
    finally:
        os.close(fd)


def criar_exclusivo(path, conteudo):
    fd = os.open(path, os.O_CREAT | os.O_EXCL | os.O_WRONLY | os.O_NOFOLLOW, 0o600)
    with os.fdopen(fd, "w", encoding="utf-8") as f:
        json.dump(conteudo, f, ensure_ascii=False, sort_keys=True)
        f.flush()
        os.fsync(f.fileno())
    sync_dir(path.parent)


def identidades(grupos):
    chaves = []
    for registros in grupos:
        if not registros:
            raise CargaPendente("entrada vazia não certificável")
        nomes = {(r.get("data_pub"), r.get("caderno"), r.get("sequencia") or 1) for r in registros}
        if len(nomes) != 1:
            raise CargaPendente("edição heterogênea")
        data, caderno, seq = nomes.pop()
        chave = f"{data}-{caderno}-{seq}"
        if not re.fullmatch(r"\d{4}-\d\d-\d\d-[a-z0-9-]+-\d+", chave):
            raise CargaPendente("chave inválida")
        chaves.append(chave)
    if not chaves or len(chaves) != len(set(chaves)):
        raise CargaPendente("lote vazio ou edição duplicada")
    return sorted(chaves)


@contextmanager
def preparar(fila, grupos):
    if fila is None:
        raise CargaPendente("carga requer fila privada preexistente")
    fila = Path(fila)
    # Não criar cadeia de diretórios nem prometer durabilidade de pais não verificados.
    st = fila.lstat()
    if not stat.S_ISDIR(st.st_mode) or st.st_mode & 0o077:
        raise CargaPendente("fila deve ser diretório privado 0700")
    chaves = identidades(grupos)
    fd = os.open(fila / ".carga.lock", os.O_CREAT | os.O_RDWR | os.O_NOFOLLOW, 0o600)
    with os.fdopen(fd, "r+b") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        journal = fila / ".carga-pendente.json"
        if os.path.lexists(journal) or any(fila.glob("*.novo")):
            raise CargaPendente("operação anterior exige reconciliação, sem retry automático")
        op = uuid.uuid4().hex
        plano = hashlib.sha256(json.dumps(chaves, separators=(",", ":")).encode()).hexdigest()
        criar_exclusivo(journal, {"v": 1, "op": op, "plano": plano, "edicoes": chaves, "estado": "PREPARED"})
        yield journal, op, plano
        # Não executar em exceção. ACK e sincronização das filas precisam ter ocorrido.
        journal.unlink()
        sync_dir(fila)


def marcar_lote(cursor, op, plano):
    # Marker atômico com dados da edição. Não autentica conteúdo sozinho.
    cursor.execute("INSERT INTO carga_journal_lote (op, plano) VALUES (%s,%s)", (op, plano))
    if cursor.rowcount != 1:
        raise CargaPendente("ledger não confirmou uma linha")
