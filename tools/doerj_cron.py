"""Orquestra a importação automática do DOERJ na hospedagem.

O cron chama somente este arquivo. As etapas especializadas continuam nos
scripts próprios em ``tools/``.
"""

from __future__ import annotations

import argparse
from contextlib import contextmanager, redirect_stderr, redirect_stdout
from dataclasses import asdict, dataclass
from datetime import date, datetime, timedelta
import gzip
import hashlib
import importlib
import json
import os
from pathlib import Path
import re
import shutil
import subprocess
import sys
import tempfile
import traceback
from typing import Sequence
from zoneinfo import ZoneInfo

FUSO_RIO = ZoneInfo("America/Sao_Paulo")


def janela_padrao(agora: datetime | None = None) -> tuple[date, date]:
    instante = agora or datetime.now(tz=FUSO_RIO)
    hoje = instante.astimezone(FUSO_RIO).date()
    return hoje - timedelta(days=3), hoje


def pdfs_da_janela(pasta: Path, inicio: date, fim: date) -> list[Path]:
    encontrados: list[Path] = []
    dia = inicio
    while dia <= fim:
        mes = pasta / f"{dia:%Y}" / f"{dia:%m}"
        encontrados.extend(
            mes.glob(f"{dia:%Y-%m-%d}-parte-i-poder-executivo*.pdf")
        )
        dia += timedelta(days=1)
    def ordem(caminho: Path) -> tuple[str, int]:
        extra = re.search(r"-(\d+)$", caminho.stem)
        base = caminho.stem[: extra.start()] if extra else caminho.stem
        return base, int(extra.group(1)) if extra else 1

    return sorted(encontrados, key=ordem)


def jsonls_dos_pdfs(pdfs: Sequence[Path], pasta: Path) -> list[Path]:
    return [pasta / f"{pdf.stem}.jsonl" for pdf in pdfs]


@dataclass(frozen=True)
class Contexto:
    raiz: Path
    trabalho: Path
    inicio: date
    fim: date
    python: str
    ambiente: dict[str, str]

    @property
    def dados(self) -> Path:
        return self.trabalho / "dados"

    @property
    def extraido(self) -> Path:
        return self.trabalho / "extraido"


@dataclass(frozen=True)
class Resultado:
    inicio: str
    fim: str
    pdfs: int
    jsonls: int
    contagens: dict[str, int]


@dataclass(frozen=True)
class Banco:
    host: str
    porta: int
    nome: str
    usuario: str
    senha: str


def _valor_cnf(valor: str) -> str:
    if "\n" in valor or "\r" in valor or "\0" in valor:
        raise ValueError("valor inválido para arquivo MySQL")
    return valor.replace("\\", "\\\\").replace('"', '\\"')


@contextmanager
def arquivo_cnf(banco: Banco):
    descritor, nome = tempfile.mkstemp(prefix="doerj-", suffix=".cnf")
    caminho = Path(nome)
    try:
        os.chmod(caminho, 0o600)
        with os.fdopen(descritor, "w", encoding="utf-8") as arquivo:
            arquivo.write(
                "[client]\n"
                f'host="{_valor_cnf(banco.host)}"\n'
                f"port={banco.porta}\n"
                f'user="{_valor_cnf(banco.usuario)}"\n'
                f'password="{_valor_cnf(banco.senha)}"\n'
            )
        yield caminho
    finally:
        caminho.unlink(missing_ok=True)


class ExecucaoEmAndamento(RuntimeError):
    pass


@contextmanager
def trava_exclusiva(caminho: Path):
    import fcntl

    caminho.parent.mkdir(parents=True, exist_ok=True)
    with caminho.open("a+", encoding="utf-8") as arquivo:
        try:
            fcntl.flock(arquivo.fileno(), fcntl.LOCK_EX | fcntl.LOCK_NB)
        except BlockingIOError as erro:
            raise ExecucaoEmAndamento("outra importação já está rodando") from erro
        yield


def gravar_estado(destino: Path, payload: dict) -> None:
    destino.parent.mkdir(parents=True, exist_ok=True)
    texto = json.dumps(payload, ensure_ascii=False, indent=2) + "\n"
    temporario = destino.with_suffix(destino.suffix + ".tmp")
    temporario.write_text(texto, encoding="utf-8")
    temporario.replace(destino)


def ler_banco(config_php: Path, php: str = "php") -> Banco:
    codigo = (
        '$c=require $argv[1]; '
        'echo json_encode($c["banco"], JSON_THROW_ON_ERROR);'
    )
    resultado = subprocess.run(
        [php, "-r", codigo, str(config_php)],
        check=True,
        capture_output=True,
        text=True,
        encoding="utf-8",
    )
    bruto = json.loads(resultado.stdout)
    campos = ("host", "porta", "nome", "usuario", "senha")
    if any(bruto.get(campo) in (None, "") for campo in campos):
        raise RuntimeError("config.php não contém todos os campos do banco")
    return Banco(
        str(bruto["host"]),
        int(bruto["porta"]),
        str(bruto["nome"]),
        str(bruto["usuario"]),
        str(bruto["senha"]),
    )


def fazer_backup(contexto: Contexto, mysqldump: list[str] | None = None) -> Path:
    """`mysqldump | gzip -1`, com a compressão FORA deste processo.

    A HostGator mata com SIGKILL o processo que passa de 120 s de CPU
    (`ulimit -t 120`). Este cron compactava o banco com o `gzip` do Python, em
    nível 9, e o banco dobrou com os anos de 2008–2018: de 06/10 a 09/10/2026 o
    cron morreu logo depois do backup, sem erro no log, e nenhuma edição entrou.
    Cada programa tem o seu próprio limite, então o trabalho pesado vai para o
    `gzip` do sistema, em nível 1, e a conferência para o `gzip -t`. Aqui só se
    liga um cano no outro.
    """
    banco = ler_banco(contexto.raiz / "config" / "config.php")
    pasta = contexto.trabalho / "backups"
    pasta.mkdir(parents=True, exist_ok=True)
    destino = pasta / f"doerj-{datetime.now(FUSO_RIO):%Y%m%d-%H%M%S}.sql.gz"
    try:
        with arquivo_cnf(banco) as cnf, tempfile.TemporaryFile() as erros, \
                destino.open("wb") as saida:
            dump = subprocess.Popen(
                [*(mysqldump or ["mysqldump"]),
                 f"--defaults-extra-file={cnf}", "--no-tablespaces", banco.nome],
                stdout=subprocess.PIPE,
                stderr=erros,
            )
            if dump.stdout is None:
                raise RuntimeError("não consegui abrir a saída do mysqldump")
            compacta = subprocess.Popen(
                ["gzip", "-1"], stdin=dump.stdout, stdout=saida, stderr=erros
            )
            # Fechar a ponta deste processo: sem isso o gzip não vê o fim do dump.
            dump.stdout.close()
            codigo = compacta.wait() or dump.wait()
            erros.seek(0)
            erro = erros.read()
        if codigo:
            raise RuntimeError(
                erro.decode("utf-8", errors="replace").strip() or f"saiu com {codigo}"
            )
        subprocess.run(["gzip", "-t", str(destino)], check=True, capture_output=True)
        with gzip.open(destino, "rb") as verificador:
            if not verificador.read(1):
                raise RuntimeError("backup vazio")
    except Exception:
        if destino.exists():
            destino.unlink(missing_ok=True)
        raise
    return destino


def consultar_contagens(contexto: Contexto) -> dict[str, int]:
    banco = ler_banco(contexto.raiz / "config" / "config.php")
    consulta = (
        "SELECT (SELECT COUNT(*) FROM atos),"
        "(SELECT COUNT(*) FROM edicoes),"
        "(SELECT COUNT(*) FROM ato_relacoes),"
        "(SELECT COUNT(*) FROM ato_prazo)"
    )
    with arquivo_cnf(banco) as cnf:
        resultado = subprocess.run(
            [
                "mysql",
                f"--defaults-extra-file={cnf}",
                "-N",
                "-B",
                banco.nome,
                "-e",
                consulta,
            ],
            check=True,
            capture_output=True,
            text=True,
            encoding="utf-8",
        )
    valores = [int(valor) for valor in resultado.stdout.strip().split("\t")]
    if len(valores) != 4:
        raise RuntimeError("o MySQL não devolveu as quatro contagens esperadas")
    return dict(zip(("atos", "edicoes", "relacoes", "prazos"), valores))


def limpar_antigos(pasta: Path, dias: int, agora: datetime, manter: str | None = None) -> None:
    limite = agora.timestamp() - dias * 86400
    for caminho in pasta.rglob("*"):
        if manter and caminho.match(manter):
            continue
        if caminho.is_file() and caminho.stat().st_mtime < limite:
            caminho.unlink()
    diretorios = (caminho for caminho in pasta.rglob("*") if caminho.is_dir())
    for caminho in sorted(diretorios, reverse=True):
        if not any(caminho.iterdir()):
            caminho.rmdir()


def checar_ambiente(localizar=shutil.which, importar=importlib.import_module):
    resultado = {}
    for programa in ("php", "mysql", "mysqldump"):
        caminho = localizar(programa)
        if not caminho:
            raise RuntimeError(f"programa obrigatório ausente: {programa}")
        resultado[programa] = caminho
    for modulo in ("fitz", "pymysql"):
        importar(modulo)
        resultado[modulo] = "ok"
    return resultado


def argumentos(argv=None):
    raiz_padrao = Path(__file__).resolve().parent.parent
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--raiz", type=Path, default=raiz_padrao)
    parser.add_argument("--trabalho", type=Path, default=Path.home() / "doerj-var")
    parser.add_argument("--inicio", type=date.fromisoformat)
    parser.add_argument("--fim", type=date.fromisoformat)
    parser.add_argument("--checar-ambiente", action="store_true")
    parser.add_argument("--contar", action="store_true")
    args = parser.parse_args(argv)
    if args.fim and not args.inicio:
        parser.error("--fim exige --inicio")
    if args.inicio and args.fim and args.fim < args.inicio:
        parser.error("a data final é anterior à inicial")
    return args


def _contexto(args, inicio: date, fim: date, banco: Banco) -> Contexto:
    return Contexto(
        raiz=args.raiz.resolve(),
        trabalho=args.trabalho.resolve(),
        inicio=inicio,
        fim=fim,
        python=sys.executable,
        ambiente={
            "DOERJ_HOST": banco.host,
            "DOERJ_PORT": str(banco.porta),
            "DOERJ_USER": banco.usuario,
            "DOERJ_SENHA": banco.senha,
            "DOERJ_BANCO": banco.nome,
        },
    )


def main(argv=None) -> int:
    args = argumentos(argv)
    try:
        programas = checar_ambiente()
    except Exception as erro:
        print(f"ambiente inválido: {erro}", file=sys.stderr)
        return 1
    if args.checar_ambiente:
        print(json.dumps(programas, ensure_ascii=False, indent=2))
        return 0

    inicio, fim = (
        (args.inicio, args.fim or args.inicio) if args.inicio else janela_padrao()
    )
    try:
        banco = ler_banco(
            args.raiz / "config" / "config.php", programas["php"]
        )
    except Exception as erro:
        print(f"configuração inválida: {erro}", file=sys.stderr)
        return 1
    contexto = _contexto(args, inicio, fim, banco)
    if args.contar:
        print(json.dumps(consultar_contagens(contexto), indent=2))
        return 0

    agora = datetime.now(FUSO_RIO)
    logs = contexto.trabalho / "logs"
    estado = contexto.trabalho / "estado"
    logs.mkdir(parents=True, exist_ok=True)
    log = logs / f"{agora:%Y-%m-%d-%H%M%S}.log"
    try:
        with log.open("w", encoding="utf-8") as registro:
            with redirect_stdout(registro), redirect_stderr(registro):
                with trava_exclusiva(contexto.trabalho / "cron.lock"):
                    resultado = rodar_pipeline(
                        contexto,
                        backup=fazer_backup,
                        contagens=consultar_contagens,
                    )
                    payload = {
                        "estado": "sucesso",
                        "executado_em": datetime.now(FUSO_RIO).isoformat(),
                        **asdict(resultado),
                    }
                    gravar_estado(estado / "ultimo-sucesso.json", payload)
                    limpar_antigos(contexto.trabalho / "backups", 14, agora)
                    limpar_antigos(logs, 30, agora)
                    # A Parte IB (atos do TCE-RJ) fica: ninguém a processa, é acervo (~300 KB por dia).
                    limpar_antigos(contexto.dados, 14, agora, manter="*-parte-ib-tribunal-de-contas*.pdf")
                    limpar_antigos(contexto.extraido, 14, agora)
    except ExecucaoEmAndamento as erro:
        print(str(erro), file=sys.stderr)
        return 75
    except Exception as erro:
        with log.open("a", encoding="utf-8") as registro:
            traceback.print_exc(file=registro)
        gravar_estado(
            estado / "ultima-falha.json",
            {
                "estado": "falha",
                "executado_em": datetime.now(FUSO_RIO).isoformat(),
                "tipo": type(erro).__name__,
                "mensagem": str(erro),
                "log": str(log),
            },
        )
        print(f"importação falhou; consulte {log}", file=sys.stderr)
        return 1
    print(
        f"importação concluída: {resultado.pdfs} PDF(s), "
        f"{resultado.contagens.get('atos', 0)} ato(s)"
    )
    return 0


def executar(comando, *, cwd: Path, env: dict[str, str]) -> None:
    print("+", " ".join(str(parte) for parte in comando))
    subprocess.run(comando, cwd=cwd, env=env, check=True)


def passos_da_leitura(hoje: date) -> list[list[str]]:
    """Argumentos de tools/leitura_casos.php do dia: o diário sempre; o semanal na segunda-feira (semana ISO anterior); o mensal no dia 1 (mês anterior)."""
    passos = [["--diario"]]
    if hoje.weekday() == 0:
        ano, semana, _ = (hoje - timedelta(days=7)).isocalendar()
        passos.append(["--semanal", f"{ano}-W{semana:02d}"])
    if hoje.day == 1:
        anterior = hoje - timedelta(days=1)
        passos.append(["--mensal", f"{anterior.year}-{anterior.month:02d}"])
    return passos


def carregar_siga_e_itens(contexto, executar, ambiente):
    """Vincula os itens ao ZIP exato cuja carga de contratos foi confirmada.
    O recibo é exclusivo desta execução e fica fora do site.
    """
    ferramentas = contexto.raiz / "tools"
    pasta = contexto.trabalho / "siga"
    zip_contratos = pasta / "CONTRATOS.zip"
    with tempfile.TemporaryDirectory(prefix="siga-recibo-", dir=contexto.trabalho) as tmp:
        recibo = Path(tmp) / "contratos.sha256"
        executar([contexto.python, ferramentas / "doerj_siga.py", "--carregar",
                  "--trabalho", pasta, "--recibo-contratos", recibo],
                 cwd=contexto.raiz, env=ambiente)
        try:
            esperado = recibo.read_text(encoding="ascii").strip()
            if not re.fullmatch(r"[0-9a-f]{64}", esperado):
                raise ValueError("recibo inválido")
            h = hashlib.sha256()
            with zip_contratos.open("rb") as f:
                for bloco in iter(lambda: f.read(1024 * 1024), b""):
                    h.update(bloco)
            if h.hexdigest() != esperado:
                raise ValueError("ZIP divergente")
        except (OSError, ValueError, UnicodeError):
            print("SIGA itens: contratos da rodada não confirmados; mantidos os itens anteriores.")
            return
        executar([contexto.python, ferramentas / "doerj_siga_itens.py",
                  "--carregar", "--zip", zip_contratos],
                 cwd=contexto.raiz, env=ambiente)


def rodar_pipeline(
    contexto: Contexto,
    *,
    executar=executar,
    backup,
    contagens,
) -> Resultado:
    ferramentas = contexto.raiz / "tools"
    ambiente = {**os.environ, **contexto.ambiente, "TZ": "America/Sao_Paulo"}
    contexto.dados.mkdir(parents=True, exist_ok=True)
    contexto.extraido.mkdir(parents=True, exist_ok=True)

    executar(
        [
            contexto.python,
            ferramentas / "doerj_download.py",
            "--inicio",
            contexto.inicio.isoformat(),
            "--fim",
            contexto.fim.isoformat(),
            "--destino",
            contexto.dados,
        ],
        cwd=contexto.raiz,
        env=ambiente,
    )
    pdfs = pdfs_da_janela(contexto.dados, contexto.inicio, contexto.fim)
    if not pdfs:
        return Resultado(
            contexto.inicio.isoformat(),
            contexto.fim.isoformat(),
            0,
            0,
            {},
        )

    jsonls = jsonls_dos_pdfs(pdfs, contexto.extraido)
    executar(
        [
            contexto.python,
            ferramentas / "doerj_extrair.py",
            *pdfs,
            "--saida",
            contexto.extraido,
        ],
        cwd=contexto.raiz,
        env=ambiente,
    )
    executar(
        [contexto.python, ferramentas / "doerj_temas.py", *jsonls],
        cwd=contexto.raiz,
        env=ambiente,
    )
    # Janela fria (18/12/2026): da primeira carga ao fim do aquecimento os caches da área interna têm chave nova e ainda não existem;
    # com este marcador (pasta de cache de Interno::emCache = <trabalho>/cache), o visitante recebe a versão anterior em vez de recalcular.
    # O finally o apaga mesmo se o cron falhar (volta o cálculo na hora); o limite de 3 h do PHP cobre o processo morto.
    marcador = contexto.trabalho / "cache" / "aquecendo"
    marcador.parent.mkdir(mode=0o700, parents=True, exist_ok=True)
    marcador.touch()
    try:
        backup(contexto)
        executar(
            [
                contexto.python,
                ferramentas / "doerj_carregar.py",
                *jsonls,
                "--pdf",
                contexto.dados,
            ],
            cwd=contexto.raiz,
            env=ambiente,
        )
        # Quem comandava cada pasta, lido da capa de cada edição (só a primeira página, barato). Ficou fora do
        # cron até 18/11/2026, e "A SECTI desde 2019" parou em 25/09 e chegou a mostrar uma data de saída falsa
        # para o secretário. Grava por data, substituindo: rodar de novo não duplica.
        executar(
            [contexto.python, ferramentas / "doerj_titulares.py", *pdfs, "--gravar"],
            cwd=contexto.raiz,
            env=ambiente,
        )
        # As relações olham só a janela. Recalcular o acervo inteiro passou dos 120 s
        # de CPU por processo da HostGator e morria com SIGKILL desde 29/09/2026.
        for nome, extra in (
            ("doerj_relacoes.py", ["--desde", contexto.inicio.isoformat()]),
            ("doerj_prazos.py", []),
            ("doerj_contratacoes.py", ["--carregar", "--desde", contexto.inicio.isoformat()]),
        ):
            executar([contexto.python, ferramentas / nome, *extra], cwd=contexto.raiz, env=ambiente)
        # A carga de itens depende do CONTRATOS.zip aceito nesta mesma rodada.
        carregar_siga_e_itens(contexto, executar, ambiente)
        for nome, extra in (
            # Licitações e participantes do SIGA (08/12/2026): carga pesada, em fatias; só roda se a última tem 6 dias ou mais.
            ("doerj_siga_licitacoes.py", ["--carregar", "--trabalho", contexto.trabalho / "siga-licitacoes"]),
            # Confirmação de CNPJ (26/11/2026), depois do SIGA, que ela consulta: promove o aproximado confirmado pelo SIGA ou pelo
            # texto e dá ao nome sem CNPJ o CNPJ escrito no Diário em outra publicação do mesmo nome (raiz única). Sem isto, as
            # publicações novas voltavam a separar a mesma empresa em duas fichas, como os Correios.
            ("doerj_confirmar_cnpj.py", ["--aplicar"]),
            # CGU: sanções federais (CEIS e CNEP) da lista mais recente. Mesma regra: se falhar, ficam as anteriores.
            ("doerj_cgu.py", ["--carregar", "--trabalho", contexto.trabalho / "cgu"]),
            # ALERJ: emendas impositivas (portal de transparência novo, 17/12/2026) com o CNPJ do beneficiário e a execução somada.
            # Site de fora, resposta às vezes lenta: se falhar, ficam as anteriores e o cron segue.
            ("doerj_alerj_emendas.py", ["--carregar"]),
            # ALERJ: CADIM (sanções do cadastro de inadimplentes, 18/12/2026), um pedido por tipo de sanção, só pessoa jurídica.
            # Página de erro com 200 ou queda grande no total recusa a carga e mantém a anterior; não derruba o cron.
            ("doerj_alerj_cadim.py", ["--carregar"]),
            # ALERJ: contratos em vigor (18/12/2026), com o CNPJ do contratado; só leitura, fora do score. Total ausente, soma diferente
            # do total declarado ou queda grande recusa a carga e mantém a anterior; não derruba o cron.
            ("doerj_alerj_contratos.py", ["--carregar"]),
            # ALERJ: licitações (editais do SCL, 18/12/2026), um pedido por modalidade (a paginação do site não funciona); só leitura, fora do
            # score. Erro do SCL com 200, página fora do formato, letra trocada ou queda grande recusa a carga e mantém a anterior; não derruba o cron.
            ("doerj_alerj_licitacoes.py", ["--carregar"]),
            # TCE-RJ: votos que citam o CNPJ das contratadas (contexto da ficha, fora do score), um pedido por raiz, em lotes.
            # Site de fora: se falhar, ficam os anteriores; varredura inicial de ~14,7 mil raízes leva ~25 dias a 600/dia.
            ("doerj_tcerj.py", ["--carregar", "--lote", "600", "--minutos", "25"]),
            # TCE-RJ: leitura do dispositivo pelo Claude Opus 5.5 (RF-TCE-13, fora do score), no máximo 50 chamadas por execução (~US$ 1,10).
            # Chave em <trabalho>/anthropic.env, fora do git; sem ela o passo avisa e segue.
            ("doerj_tcerj_dispositivo.py", ["--ler", "--lote", "80", "--max-chamadas", "50", "--minutos", "20", "--chave-arquivo", contexto.trabalho / "anthropic.env"]),
            # PNCP: compras do Estado dos 2 ultimos meses (prazo de propostas, R003). Mesma regra: se falhar, ficam as anteriores.
            ("doerj_pncp.py", ["--carregar"]),
            # PNCP, contratos: publicacao fora do prazo do art. 94 (indicador do orgao, fora do score). Os 2 ultimos meses por data de publicacao.
            ("doerj_pncp_contratos.py", ["--carregar"]),
            ("doerj_acordos.py", ["--carregar", "--desde", contexto.inicio.isoformat()]),
            # A entidade de cada cargo nomeado ou exonerado (filtro "SECTI" da busca), da janela.
            ("doerj_entidade_cargo.py", ["--carregar", "--desde", contexto.inicio.isoformat()]),
        ):
            executar(
                [contexto.python, ferramentas / nome, *extra],
                cwd=contexto.raiz,
                env=ambiente,
            )
        # Crédito suplementar: anexos da janela (lidos pela geometria do PDF e ligados ao decreto pelas matérias em
        # `extraido`), depois o que o texto dos decretos diz e o nome dos programas de trabalho.
        creditos = [contexto.extraido / "creditos" / (pdf.stem + ".jsonl") for pdf in pdfs]
        for nome, extra in (
            ("doerj_creditos.py", [*pdfs, "--saida", contexto.extraido]),
            # O decreto antes da carga dos anexos: a carga liga o anexo ao decreto pelo valor declarado.
            ("doerj_credito_decretos.py", ["--carregar", "--desde", str(contexto.inicio.year)]),
            ("doerj_creditos.py", ["--carregar", *creditos]),
            ("doerj_credito_nomes.py", ["--carregar"]),
        ):
            executar(
                [contexto.python, ferramentas / nome, *extra],
                cwd=contexto.raiz,
                env=ambiente,
            )
        # Pessoal (nomeações e exonerações): um processo por PDF, por causa do limite de 120 s de CPU da HostGator.
        # A gravação é idempotente; depois, a conferência automática (regras R1 a R4, autorizadas pelo usuário).
        for pdf in pdfs:
            executar(
                [contexto.python, ferramentas / "doerj_pessoal.py", pdf,
                 "-o", contexto.extraido / "pessoal" / (pdf.stem + ".jsonl"), "--gravar"],
                cwd=contexto.raiz,
                env=ambiente,
            )
        executar(
            [contexto.python, ferramentas / "doerj_conferir_auto.py", "--gravar"],
            cwd=contexto.raiz,
            env=ambiente,
        )
        # Cache da área interna: as buscas de texto do 100 Dias e do Regimento levavam 34 s e 67 s por visita (25/11/2026).
        # Recalculadas aqui, com a edição nova já carregada, ficam prontas para o primeiro visitante.
        executar(["php", ferramentas / "aquecer_interno.php"], cwd=contexto.raiz, env=ambiente)
        # Alertas de contratação e método de leitura de casos (15/12/2026): cada lista pesada num processo PHP próprio (120 s de CPU por processo),
        # depois o histórico diário; relatório semanal na segunda-feira e mensal no dia 1, do período que acabou de fechar.
        for lista in ("inexigibilidade", "fora-do-ramo", "preco-unidade", "leitura", "orgaos", "eventos"):
            executar(["php", ferramentas / "aquecer_alertas.php", lista], cwd=contexto.raiz, env=ambiente)
    finally:
        marcador.unlink(missing_ok=True)
    for extra in passos_da_leitura(contexto.fim):
        if extra[0] == "--semanal":
            # Candidatos a evento do bloco semanal (RF-EVT-5): duas leituras do siga_contrato, num processo próprio, em cache para o semanal.
            executar(["php", ferramentas / "aquecer_alertas.php", "eventos-candidatos"], cwd=contexto.raiz, env=ambiente)
            # IA redatora e contraditora (RF-MET-7, AD-MET-2): só nos padrões novos ou com achados alterados, no máximo 60 chamadas (~US$ 2,30),
            # depois do diário (que atualiza os padrões) e antes do semanal (que traz a amostra para revisão). Chave em <trabalho>/anthropic.env;
            # sem ela, ou se falhar, o passo avisa e segue.
            executar(
                [contexto.python, ferramentas / "leitura_ia.py", "--lote", "30", "--max-chamadas", "60",
                 "--chave-arquivo", contexto.trabalho / "anthropic.env"],
                cwd=contexto.raiz,
                env=ambiente,
            )
        executar(["php", ferramentas / "leitura_casos.php", *extra], cwd=contexto.raiz, env=ambiente)
    # Boletim diário dos contratos SIGA novos (RF-CGE-5, 17/12/2026): por último, depois da carga do SIGA e dos itens. Se falhar, o
    # boletim anterior fica intacto e o cron termina com erro visível, sem ter perdido nenhum passo acima.
    executar(["php", ferramentas / "boletim_siga.php"], cwd=contexto.raiz, env=ambiente)
    numeros = contagens(contexto)
    return Resultado(
        contexto.inicio.isoformat(),
        contexto.fim.isoformat(),
        len(pdfs),
        len(jsonls),
        numeros,
    )


if __name__ == "__main__":
    raise SystemExit(main())
