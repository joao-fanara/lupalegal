"""Prova de núcleo de retenção no Percona Server 5.7.44-48, versão-alvo não atestada em produção. Só dados fictícios.

    Somente workflow GitHub-hosted ack63-nucleo-percona.yml (porta 3357).

Recusa banco que não seja o descartável: outro endereço, outra versão, senha preenchida ou banco que já tenha dados.
Roda cinco testes do núcleo em duas tabelas fictícias InnoDB. Falha ou teste pulado reprova.
"""
from __future__ import annotations

import os
import sys
import ipaddress
import json
import re
import subprocess
import time
import unittest


VERSAO = "5.7.44-48"  # versão-alvo da prova, não atestado de produção
IMAGEM = "percona/percona-server:5.7.44-48"
PORTA = "3357"
MODO = {"STRICT_TRANS_TABLES", "NO_ZERO_DATE", "NO_ZERO_IN_DATE", "ERROR_FOR_DIVISION_BY_ZERO", "NO_ENGINE_SUBSTITUTION"}
DO_SISTEMA = {"information_schema", "mysql", "performance_schema", "sys"}



def pre_recusa(ambiente: dict) -> str | None:
    if (ambiente.get("LUPA_PROVA_PERCONA57") != "1" or ambiente.get("GITHUB_ACTIONS") != "true"
            or ambiente.get("RUNNER_ENVIRONMENT") != "github-hosted" or ambiente.get("RUNNER_OS") != "Linux"
            or ambiente.get("GITHUB_REPOSITORY") != "joao-fanara/lupalegal"
            or ambiente.get("GITHUB_EVENT_NAME") != "push"
            or ambiente.get("GITHUB_REF") != "refs/heads/codex/ack63-nucleo-fixture-percona"
            or ambiente.get("GITHUB_REF_TYPE") != "branch"
            or ambiente.get("GITHUB_HEAD_REF") or ambiente.get("GITHUB_BASE_REF")):
        return "somente CI hospedada desta prova"
    if (ambiente.get("DOERJ_HOST") != "127.0.0.1" or ambiente.get("DOERJ_PORT") != PORTA
            or ambiente.get("DOERJ_USER") != "root" or ambiente.get("DOERJ_SENHA") != ""):
        return "endereço/porta/credencial sintética divergentes"
    if any(k.startswith("DOERJ_") and k not in {"DOERJ_HOST", "DOERJ_PORT", "DOERJ_USER", "DOERJ_SENHA"} for k in ambiente):
        return "DSN/schema externo não permitido"
    if not all(re.fullmatch(r"[0-9]+", ambiente.get(k, "")) for k in ("GITHUB_RUN_ID", "GITHUB_RUN_ATTEMPT")):
        return "identidade da execução ausente"
    if not re.fullmatch(r"[0-9a-f]{64}", ambiente.get("LUPA_PERCONA_CONTAINER_ID", "")):
        return "container da execução ausente"
    try:
        g = ambiente.get("LUPA_PERCONA_GATEWAY", ""); ip = ipaddress.IPv4Address(g)
        if str(ip) != g or not any(ip in ipaddress.IPv4Network(n) for n in ("10.0.0.0/8", "172.16.0.0/12", "192.168.0.0/16")):
            return "gateway descartável inválido"
    except (ValueError, TypeError):
        return "gateway descartável inválido"
    return None


def provar_container(ambiente: dict, info: dict) -> str | None:
    motivo = pre_recusa(ambiente)
    if motivo:
        return motivo
    run = ambiente["GITHUB_RUN_ID"] + "-" + ambiente["GITHUB_RUN_ATTEMPT"]
    nome = "percona57-" + run; gateway = ambiente["LUPA_PERCONA_GATEWAY"]
    try:
        config, host, rede = info["Config"], info["HostConfig"], info["NetworkSettings"]
        bind = [{"HostIp": "127.0.0.1", "HostPort": PORTA}]
        if (info["Id"] != ambiente["LUPA_PERCONA_CONTAINER_ID"] or info["Name"] != "/" + nome
                or not info["State"]["Running"] or config["Image"] != IMAGEM
                or config["Labels"].get("lupalegal.fixture") != run
                or host["PortBindings"] != {"3306/tcp": bind} or rede["Ports"].get("3306/tcp") != bind
                or set(rede["Networks"]) != {nome} or rede["Networks"][nome]["Gateway"] != gateway
                or host.get("Privileged") or host.get("Binds") or host.get("Mounts")
                or host.get("NetworkMode") != nome
                or any(m.get("Type") != "volume" for m in info["Mounts"])):
            return "serviço Docker diverge da fixture"
        env = config["Env"]
        def valores(k):
            return [x.split("=",1)[1] for x in env if x.startswith(k+"=")]
        if (valores("MYSQL_ALLOW_EMPTY_PASSWORD") != ["yes"] or valores("MYSQL_ROOT_HOST") != [gateway]
                or valores("PERCONA_TELEMETRY_DISABLE") != ["1"]
                or valores("MYSQL_ROOT_PASSWORD") not in ([], [""])):
            return "configuração sintética divergente"
    except (KeyError, TypeError, AttributeError):
        return "metadados da fixture incompletos"
    return None


def verificar_container(ambiente: dict) -> str | None:
    try:
        r = subprocess.run(["docker", "inspect", "--type", "container", ambiente["LUPA_PERCONA_CONTAINER_ID"]],
                           capture_output=True, text=True, timeout=5, check=True)
        infos = json.loads(r.stdout)
        if not isinstance(infos, list) or len(infos) != 1:
            return "container da fixture não encontrado"
        return provar_container(ambiente, infos[0])
    except (OSError, ValueError, KeyError, subprocess.SubprocessError):
        return "não foi possível comprovar o container da fixture"


def recusa(ambiente: dict, versao: str, comentario: str, modo: str, bancos: set[str]) -> str | None:
    motivo = pre_recusa(ambiente)
    if motivo:
        return motivo
    normal = "".join(comentario.lower().split())
    if versao != VERSAO or not all(x in normal for x in ("percona","release48","revision497f936a373")):
        return "versão/comentário do servidor divergentes"
    if set(modo.split(",")) != MODO:
        return "sql_mode diferente do previsto"
    if bancos != DO_SISTEMA:
        return "servidor não contém somente schemas de sistema esperados"
    return None


def codigo_mysql(e):
    # Não imprimir str(e), args inteiros, host/usuário ou credenciais.
    codigo = e.args[0] if e.args else None
    return codigo if type(codigo) is int and 1000 <= codigo <= 9999 else None


def _conectar_pronto(pymysql, cfg, permit):
    """Somente após pre_recusa e inspeção Docker em main; sem DDL/replay."""
    if permit is not _PERMIT:
        raise ValueError("readiness somente fixture atestada")
    for tentativa in range(1, 13):
        try:
            return pymysql.connect(**cfg, autocommit=True)
        except pymysql.err.OperationalError as e:
            codigo = codigo_mysql(e)
            # Falha de acesso (1045), protocolo/SQL e desconhecidos são terminais.
            if codigo not in (2002, 2003, 2006, 2013) or tentativa == 12:
                raise
            print(f"AGUARDANDO: etapa=connect_tcp codigo={codigo} tentativa={tentativa}/12", flush=True)
            time.sleep(2)



def main() -> int:
    ambiente = dict(os.environ)
    motivo = pre_recusa(ambiente)
    if not motivo and sys.flags.optimize:
        motivo = "assertions desabilitadas"
    if not motivo:
        motivo = verificar_container(ambiente)
    if motivo:
        print(f"RECUSADO: {motivo}", file=sys.stderr)
        return 2
    import pymysql
    cfg = dict(host="127.0.0.1", port=int(PORTA), user="root", password="",
               connect_timeout=5, read_timeout=10, write_timeout=10)
    admin = None
    etapa = "connect_tcp"
    try:
        # A mesma sessão atestada é usada para CREATE/DROP do schema fictício.
        admin = _conectar_pronto(pymysql, cfg, _PERMIT)
        etapa = "atestacao_select"
        with admin.cursor() as cur:
            cur.execute("SELECT VERSION(), @@version_comment, @@GLOBAL.sql_mode, @@explicit_defaults_for_timestamp, USER(), CURRENT_USER(), @@SESSION.sql_mode, @@character_set_server, @@collation_server")
            versao, comentario, modo, estampa, peer, conta, sessao, charset, collation = cur.fetchone()
            etapa = "atestacao_schemas"
            cur.execute("SHOW DATABASES")
            bancos = {b for b, in cur.fetchall()}
        etapa = "atestacao_invariantes"
        motivo = recusa(ambiente, versao, comentario, modo, bancos)
        esperado = "root@" + ambiente["LUPA_PERCONA_GATEWAY"]
        if not motivo and (peer != esperado or conta != esperado):
            motivo = "peer/conta MySQL divergentes da rede descartável"
        if not motivo and (set(sessao.split(",")) != MODO or (charset,collation)!=("utf8mb4","utf8mb4_unicode_ci")):
            motivo = "sessão/charset/collation divergentes"
        if motivo:
            print(f"RECUSADO: {motivo}", file=sys.stderr)
            return 2
        print(f"{comentario} {versao}; explicit_defaults_for_timestamp={estampa}", flush=True)
        etapa = "fixture"
        return executar_fixture(pymysql,admin,cfg,_PERMIT)
    except Exception as e:
        print(f"RECUSADO: etapa={etapa} tipo={type(e).__name__} codigo={codigo_mysql(e)}", file=sys.stderr)
        return 2
    finally:
        if admin is not None: admin.close()


_PERMIT = object()  # contrato interno de fixture; não é barreira de segurança
def executar_fixture(pymysql,admin=None,cfg=None,permit=None):
    if permit is not _PERMIT or admin is None or cfg is None:
        return 2
    import secrets
    from test_stamp import Cases
    nome = "ack63_" + secrets.token_hex(12)
    if not re.fullmatch(r"ack63_[0-9a-f]{24}", nome):
        raise ValueError("schema fixture inválido")
    criado = False
    try:
        with admin.cursor() as q:
            q.execute(f"CREATE DATABASE `{nome}`")
            criado = True

        class Percona(Cases, unittest.TestCase):
            def connect(self):
                return pymysql.connect(**cfg, database=nome, autocommit=False)
            def seed(self):
                c = self.connect()
                try:
                    with c.cursor() as q:
                        q.execute("DROP TABLE IF EXISTS atos")
                        q.execute("DROP TABLE IF EXISTS edicoes")
                        q.execute("CREATE TABLE edicoes (id INT PRIMARY KEY, extraido_em DATETIME NULL) ENGINE=InnoDB")
                        q.execute("CREATE TABLE atos (id INT PRIMARY KEY, edicao_id INT, id_ioerj VARCHAR(64)) ENGINE=InnoDB")
                        q.execute("INSERT INTO edicoes VALUES (1,'2099-01-01 01:00:00')")
                        q.execute("INSERT INTO atos VALUES (1,1,'FICTICIO-X')")
                    c.commit()
                finally:
                    c.close()

        r = unittest.TextTestRunner(verbosity=2).run(
            unittest.defaultTestLoader.loadTestsFromTestCase(Percona))
        if not r.wasSuccessful() or r.testsRun != 5 or bool(r.skipped):
            return 1
        # Separate focal protocol, same already-attested isolated schema.
        from test_focal_sql import FocalCases
        class PerconaFocal(FocalCases, unittest.TestCase):
            def connect(self):
                return pymysql.connect(**cfg, database=nome, autocommit=False)
            def seed(self):
                super().seed()
                c=self.connect()
                try:
                    with c.cursor() as q:
                        q.execute("SELECT TABLE_NAME, ENGINE FROM information_schema.tables WHERE TABLE_SCHEMA=%s", (nome,))
                        engines=dict(q.fetchall())
                    from test_focal_sql import TABLES
                    self.assertEqual(engines,{t:"InnoDB" for t in TABLES})
                finally:
                    c.close()
        focal=unittest.TextTestRunner(verbosity=2).run(
            unittest.defaultTestLoader.loadTestsFromTestCase(PerconaFocal))
        if not focal.wasSuccessful() or focal.testsRun != 10 or bool(focal.skipped):
            return 1
        # Distinct reconciliation proof; same guard, same disposable schema, no live DB.
        import hashlib
        from pathlib import Path
        helper=Path(__file__).with_name("doerj_journal.py")
        if hashlib.sha256(helper.read_bytes()).hexdigest()!="08e5b4b2aeb5b027db2efe27b4027c74c6eadacb63c885def91d0fa833d79e8b":
            return 2
        from test_ledger_percona import LedgerCases
        class PerconaLedger(LedgerCases, unittest.TestCase):
            schema=nome
            def connect(self):
                return pymysql.connect(**cfg,database=nome,autocommit=False)
        ledger=unittest.TextTestRunner(verbosity=2).run(
            unittest.defaultTestLoader.loadTestsFromTestCase(PerconaLedger))
        if not ledger.wasSuccessful() or ledger.testsRun != 6 or bool(ledger.skipped):
            return 1
        # Identity contract fixture, exact SHA pins; no runtime loader/data.
        for filename, expected in (("id_contrato.py", "f1b485d8f65cfd0c878f7c9f51d0ddd26ee9ef6a909abb6d9e53a1a990af1254"),
                                   ("test_id_percona.py", "629dbc325bdb6a3e0b6f0f69753a18ed027aa30905de6630fbec6781263c3773")):
            if hashlib.sha256(Path(__file__).with_name(filename).read_bytes()).hexdigest() != expected:
                return 2
        from test_id_percona import IdCases
        class PerconaId(IdCases, unittest.TestCase):
            def connect(self):
                return pymysql.connect(**cfg, database=nome, autocommit=False, charset="utf8mb4")
        identity=unittest.TextTestRunner(verbosity=2).run(
            unittest.defaultTestLoader.loadTestsFromTestCase(PerconaId))
        if not identity.wasSuccessful() or identity.testsRun != 3 or bool(identity.skipped):
            return 1
        # Compositional test-only custody/status model; no private runtime or PDO.
        custody_test=Path(__file__).with_name("test_custodia_status_percona.py")
        if hashlib.sha256(custody_test.read_bytes()).hexdigest()!="acdf28128229b1df25fc95bbca2720c1e03fc4da3ee2447029151f6aad90df71":
            return 2
        from test_custodia_status_percona import StatusCustodyCases
        class PerconaCustodyStatus(StatusCustodyCases, unittest.TestCase):
            schema=nome
            def connect(self):
                return pymysql.connect(**cfg,database=nome,autocommit=False,charset="utf8mb4")
        suite=unittest.TestSuite(PerconaCustodyStatus(n) for n in
                                ("test_clean_status_76","test_retida_lost_ack_status_77"))
        custody=unittest.TextTestRunner(verbosity=2).run(suite)
        return int(not custody.wasSuccessful() or custody.testsRun != 2 or bool(custody.skipped))
    finally:
        if criado:
            with admin.cursor() as q:
                q.execute(f"DROP DATABASE `{nome}`")


if __name__ == "__main__":
    raise SystemExit(main())
