"""Recarrega o texto de um intervalo de edições, dia a dia, e refaz o que deriva dele.

    python tools/doerj_recarga.py --inicio 2026-01-01 --fim 2026-10-01 --ensaio    # só mostra o plano
    python tools/doerj_recarga.py --inicio 2026-08-27 --fim 2026-08-27             # um dia, para testar
    setsid nohup python tools/doerj_recarga.py --inicio 2026-01-01 --fim 2026-10-01 &

POR QUE EXISTE

O acervo de 2019 a 09/2026 foi carregado em 28/09, antes do commit 7c5f504 (02/10), que passou a ler a página em
faixas. Matéria que atravessa páginas saía em mais de um registro com o mesmo `id_ioerj`, e o carregador grava o
último por cima dos outros: o começo se perdia. Em 2026, 33 de 1.453 matérias de cinco datas tinham menos de 70% do
texto (STEPS.md, "Texto truncado no acervo"). Recarregar a edição com o extrator atual corrige o texto sem mudar o
endereço das fichas: o carregador atualiza o ato que já existe (`edicao_id` + `id_ioerj`) e `REPLACE`a o corpo.

COMO RODA (os limites vêm da hospedagem: 120 s de CPU por processo)

- Um dia por vez: baixa, extrai, classifica e carrega. Cada passo é um processo. O PDF e o jsonl do dia são apagados
  no fim, porque são ~4 MB por dia.
- Depois de cada mês, os derivados do mês (relações, contratações, acordos, entidade do cargo), com `--desde/--ate`:
  "desde janeiro" leria dez meses de atos num processo só. No fim, prazos (que olha o acervo todo, como no cron) e
  os decretos de crédito do ano.
- Mantém uma trava exclusiva própria (`recarga.lock`) durante toda a execução histórica: outra recarga histórica na
  mesma pasta de trabalho é recusada, sem tocar banco ou estado.
- Pega também a trava do cron (`cron.lock`), **só enquanto trabalha num dia ou etapa** e a solta entre um e outro, para o
  cron das 09h15 não achar a trava presa. Mesmo assim, não começa um dia na janela do cron (08h45 a 09h45, dias úteis).
- Retoma de onde parou: o último dia concluído fica em `estado/recarga-<inicio>-<fim>.json`.
- Se o download terminar com saída 2 (somente cadernos auxiliares falharam) e a Parte I estiver disponível, o dia segue e o
  incidente fica em `incidentes` no estado. Saída 1 (falha na Parte I ou na listagem), qualquer outro código ou a ausência da
  Parte I continuam obrigatórios. Isso impede que só a Parte IB ausente interrompa meses de recarga.
- A carga histórica usa `--trava-guid-oficial`: a edição já cadastrada só é atualizada se GUID oficial e sequência
  coincidirem; divergência, colisão ou GUID ausente interrompe o dia antes de qualquer escrita. O cron diário não usa a trava.
- Não mexe em pessoal, titulares nem anexos de crédito: esses leem o PDF direto e não sofreram a perda.
"""
from __future__ import annotations

import argparse
import hashlib
import json
import os
import subprocess
import sys
import tempfile
import time
from contextlib import contextmanager
from datetime import date, datetime, timedelta
from pathlib import Path
from zoneinfo import ZoneInfo

FUSO = ZoneInfo("America/Sao_Paulo")
FERRAMENTAS = Path(__file__).resolve().parent


class RecargaEmAndamento(RuntimeError):
    """Outra recarga histórica mantém a trava exclusiva da pasta de trabalho."""


@contextmanager
def trava_da_recarga(caminho: Path):
    """Trava exclusiva não bloqueante, de sistema operacional, para toda a recarga."""
    caminho.parent.mkdir(parents=True, exist_ok=True)
    with caminho.open("a+b") as arquivo:
        if os.name == "nt":
            import msvcrt

            arquivo.seek(0, os.SEEK_END)
            if arquivo.tell() == 0:
                arquivo.write(b"\0")
                arquivo.flush()
            arquivo.seek(0)
            try:
                msvcrt.locking(arquivo.fileno(), msvcrt.LK_NBLCK, 1)
            except OSError as erro:
                raise RecargaEmAndamento("outra recarga histórica já está rodando") from erro
            try:
                yield
            finally:
                try:
                    arquivo.seek(0)
                    msvcrt.locking(arquivo.fileno(), msvcrt.LK_UNLCK, 1)
                except OSError:
                    pass
        else:
            import fcntl

            try:
                fcntl.flock(arquivo.fileno(), fcntl.LOCK_EX | fcntl.LOCK_NB)
            except OSError as erro:
                raise RecargaEmAndamento("outra recarga histórica já está rodando") from erro
            try:
                yield
            finally:
                try:
                    fcntl.flock(arquivo.fileno(), fcntl.LOCK_UN)
                except OSError:
                    pass


def dias(inicio: date, fim: date):
    d = inicio
    while d <= fim:
        yield d
        d += timedelta(days=1)


def meses(inicio: date, fim: date) -> list[tuple[date, date]]:
    """Os meses do intervalo, cada um recortado pelas pontas: [(1º dia, último dia), ...]."""
    saida = []
    d = inicio
    while d <= fim:
        proximo = (d.replace(day=1) + timedelta(days=32)).replace(day=1)
        saida.append((d, min(fim, proximo - timedelta(days=1))))
        d = proximo
    return saida


def na_janela_do_cron(agora: datetime) -> bool:
    """O cron roda às 09h15 nos dias úteis; a recarga não começa etapa entre 08h45 e 09h45.

    A margem de 30 minutos antes é pela etapa mais longa (os derivados de um mês, uns 8 minutos): ela não pode
    estar segurando a trava quando o cron tentar pegá-la, porque o cron desiste em vez de esperar."""
    agora = agora.astimezone(FUSO)
    return agora.weekday() < 5 and (8, 45) <= (agora.hour, agora.minute) < (9, 45)


def autoteste() -> int:
    assert list(meses(date(2026, 1, 1), date(2026, 3, 15))) == [
        (date(2026, 1, 1), date(2026, 1, 31)), (date(2026, 2, 1), date(2026, 2, 28)), (date(2026, 3, 1), date(2026, 3, 15))]
    assert meses(date(2026, 8, 27), date(2026, 8, 27)) == [(date(2026, 8, 27), date(2026, 8, 27))]
    assert meses(date(2026, 12, 20), date(2027, 1, 5)) == [
        (date(2026, 12, 20), date(2026, 12, 31)), (date(2027, 1, 1), date(2027, 1, 5))]
    quinta = datetime(2026, 11, 19, 9, 15, tzinfo=FUSO)
    assert na_janela_do_cron(quinta)
    assert not na_janela_do_cron(quinta.replace(hour=9, minute=45))
    assert na_janela_do_cron(quinta.replace(hour=8, minute=45))
    assert not na_janela_do_cron(quinta.replace(hour=8, minute=44))
    assert not na_janela_do_cron(datetime(2026, 11, 21, 9, 15, tzinfo=FUSO)), "sábado não tem cron"
    print("autoteste: tudo certo")
    return 0


class Recarga:
    def __init__(self, raiz: Path, trabalho: Path, inicio: date, fim: date, python: str, ambiente: dict[str, str],
                 dias_sem_edicao: set[date] | None = None, parar_em: date | None = None):
        if parar_em is not None and parar_em not in {b for _, b in meses(inicio, fim)}:
            raise ValueError("--parar-em precisa ser o último dia de um mês do intervalo")
        self.parar_em = parar_em
        self.retidas: frozenset[date] = frozenset()
        self.raiz, self.trabalho, self.inicio, self.fim = raiz, trabalho, inicio, fim
        self.python, self.ambiente = python, ambiente
        self.dados = trabalho / "recarga" / "dados"
        self.extraido = trabalho / "recarga" / "extraido"
        self.estado = trabalho / "estado" / f"recarga-{inicio}-{fim}.json"
        self.incidentes: list[dict[str, object]] = []
        self.dias_sem_edicao = frozenset(dias_sem_edicao or ())
        self.mes_feito: str | None = None
        self.pdfs_feitos = 0
        self.concluido = False

    def rodar(self, ferramenta: str, *args) -> None:
        import os
        comando = [self.python, str(FERRAMENTAS / ferramenta), *map(str, args)]
        print("  $", ferramenta, *map(str, args), flush=True)
        subprocess.run(comando, cwd=self.raiz, env={**os.environ, **self.ambiente, "TZ": "America/Sao_Paulo"}, check=True)

    def retomar(self) -> date | None:
        try:
            bruto = self.estado.read_text(encoding="utf-8")
        except FileNotFoundError:
            return None
        try:
            dados = json.loads(bruto)
            if not isinstance(dados, dict):
                raise ValueError("objeto esperado")
            ultimo = date.fromisoformat(dados["ultimo_dia"])
            incidentes = dados.get("incidentes", [])
            feitos = dados.get("pdfs", 0)
            mes_feito = dados.get("derivados")
            concluido = dados.get("concluido", False)
            limites = {a.strftime("%Y-%m"): b for a, b in meses(self.inicio, self.fim)}
            if not self.inicio <= ultimo <= self.fim:
                raise ValueError("último dia fora do intervalo")
            if not isinstance(incidentes, list) or not all(isinstance(i, dict) for i in incidentes):
                raise ValueError("incidentes inválidos")
            if type(feitos) is not int or feitos < 0 or type(concluido) is not bool:
                raise ValueError("progresso inválido")
            if mes_feito is not None and (mes_feito not in limites or limites[mes_feito] > ultimo):
                raise ValueError("mês dos derivados inconsistente")
            if concluido and ultimo != self.fim:
                raise ValueError("conclusão antes do último dia")
        except (ValueError, KeyError, TypeError) as e:
            raise RuntimeError("Estado da recarga inválido; preserve o arquivo e confira a cópia de segurança") from e
        self.incidentes, self.pdfs_feitos, self.mes_feito, self.concluido = incidentes, feitos, mes_feito, concluido
        return ultimo

    def marcar(self, dia: date, **extra) -> None:
        self.estado.parent.mkdir(parents=True, exist_ok=True)
        dados = {"ultimo_dia": dia.isoformat(), "em": datetime.now(FUSO).isoformat(), **extra}
        if self.mes_feito:
            dados["derivados"] = self.mes_feito
        if self.incidentes:
            dados["incidentes"] = self.incidentes
        temporario = None
        try:
            with tempfile.NamedTemporaryFile(mode="w", dir=self.estado.parent, encoding="utf-8", delete=False) as f:
                temporario = Path(f.name)
                json.dump(dados, f)
                f.flush()
                os.fsync(f.fileno())
            temporario.replace(self.estado)
        finally:
            if temporario is not None:
                temporario.unlink(missing_ok=True)

    def anotar_incidente(self, dia: date, etapa: str, saida: int, detalhe: str) -> None:
        incidente = {"dia": dia.isoformat(), "etapa": etapa, "saida": saida, "detalhe": detalhe}
        if incidente not in self.incidentes:
            self.incidentes.append(incidente)
        print(f"  INCIDENTE {dia} {etapa}: {detalhe} (saída {saida})", file=sys.stderr, flush=True)

    def codigo_de_saida(self) -> int:
        """3 = o intervalo terminou, mas há incidentes para conferir à mão."""
        return 3 if self.incidentes else 0

    def com_trava(self, trabalho_na_trava):
        """Pega a trava do cron e espera se ela estiver ocupada, em vez de desistir como o cron faz."""
        sys.path.insert(0, str(FERRAMENTAS))
        from doerj_cron import ExecucaoEmAndamento, trava_exclusiva
        while True:
            while na_janela_do_cron(datetime.now(FUSO)):
                time.sleep(60)
            try:
                with trava_exclusiva(self.trabalho / "cron.lock"):
                    return trabalho_na_trava()
            except ExecucaoEmAndamento:
                time.sleep(30)

    def um_dia(self, dia: date) -> int:
        from doerj_cron import pdfs_da_janela
        from doerj_download import BASE, SAIDA_FALHA_AUXILIAR, TAMANHO_MINIMO, chave
        self.dados.mkdir(parents=True, exist_ok=True)
        self.extraido.mkdir(parents=True, exist_ok=True)
        # A Parte I que legitima a saída 2 precisa ter sido baixada da listagem
        # desta tentativa. Arquivos de outras tentativas não participam.
        with tempfile.TemporaryDirectory(prefix=f"{dia}-", dir=self.dados) as tmp_dados, \
                tempfile.TemporaryDirectory(prefix=f"{dia}-", dir=self.extraido) as tmp_extraido:
            dados, extraido = Path(tmp_dados), Path(tmp_extraido)
            falha_download = None
            try:
                opts = ["--sem-edicao-confirmada"] if dia in self.dias_sem_edicao else []
                self.rodar("doerj_download.py", "--inicio", dia, "--fim", dia,
                           "--listagem-estrita", *opts, "--destino", dados)
            except subprocess.CalledProcessError as e:
                if e.returncode != SAIDA_FALHA_AUXILIAR:
                    raise
                falha_download = e
            pdfs = pdfs_da_janela(dados, dia, dia)
            if not pdfs:
                if falha_download is not None:
                    raise falha_download
                return 0
            guids = set()
            for pdf in pdfs:
                try:
                    ficha = json.loads(pdf.with_suffix(".json").read_text(encoding="utf-8"))
                    guid = ficha["guid"]
                    conteudo = pdf.read_bytes()
                    if (not isinstance(guid, str) or not guid or guid in guids
                            or ficha["data_pub"] != dia.isoformat()
                            or ficha["url_pdf"] != f"{BASE}/mostra_edicao.php?k={chave(guid)}"
                            or ficha["bytes"] != len(conteudo)
                            or ficha["sha256"] != hashlib.sha256(conteudo).hexdigest()
                            or len(conteudo) < TAMANHO_MINIMO or not conteudo.startswith(b"%PDF")):
                        raise ValueError("data, GUID, origem, tamanho ou SHA inconsistente")
                    guids.add(guid)
                except (OSError, ValueError, KeyError, TypeError) as e:
                    raise RuntimeError(f"Parte I sem comprovação de download íntegro: {pdf.name}") from e
            if falha_download is not None:
                self.anotar_incidente(
                    dia, "download", falha_download.returncode,
                    "Parte I disponível; falha de caderno auxiliar não interrompeu o dia",
                )
            jsonls = [extraido / f"{p.stem}.jsonl" for p in pdfs]
            self.rodar("doerj_extrair.py", *pdfs, "--saida", extraido)
            for jsonl in jsonls:
                # O carregador pula JSONL vazio: sem isto a edição some e o dia passa por concluído.
                if jsonl.is_file() and not jsonl.read_text(encoding="utf-8").strip():
                    self.anotar_incidente(dia, "extracao", 0, f"{jsonl.stem}: nenhuma matéria lida; edição não carregada")
            self.rodar("doerj_temas.py", *jsonls)
            self.rodar("doerj_carregar.py", *jsonls, "--pdf", dados, "--trava-guid-oficial")
            return len(pdfs)

    def derivados_do_mes(self, a: date, b: date) -> None:
        self.rodar("doerj_relacoes.py", "--desde", a, "--ate", b)
        self.rodar("doerj_contratacoes.py", "--carregar", "--desde", a, "--ate", b)
        self.rodar("doerj_acordos.py", "--carregar", "--desde", a, "--ate", b)
        self.rodar("doerj_entidade_cargo.py", "--carregar", "--desde", a, "--ate", b)

    def tudo(self) -> int:
        """Mantém a trava do intervalo inteiro; a trava diária continua por etapa."""
        with trava_da_recarga(self.trabalho / "recarga.lock"):
            return self._tudo()

    def _tudo(self) -> int:
        retomado = self.retomar()
        comeco = retomado + timedelta(days=1) if retomado else self.inicio
        if retomado:
            print(f"retomando depois de {retomado}", flush=True)
        total = self.pdfs_feitos
        if self.concluido:
            print("recarga já concluída; estado preservado", flush=True)
            return total
        for a, b in meses(self.inicio, self.fim):
            mes = f"{a:%Y-%m}"
            # No estado legado, dias até o último checkpoint contam como
            # feitos, mas um mês que terminou justo ali pode dever derivados.
            if b < comeco and (b != retomado or self.mes_feito == mes):
                continue
            if self.parar_em is not None and a > self.parar_em:
                print(f"lote encerrado em {self.parar_em}; a próxima chamada continua daqui", flush=True)
                return total
            lote = ("--desde", a, "--ate", b, "--pasta", self.trabalho / "recarga" / "lotes")
            self.com_trava(lambda lote=lote: self.rodar("doerj_lote.py", "guardar", *lote))
            for dia in dias(max(a, comeco), b):
                print(f"[{datetime.now(FUSO):%H:%M:%S}] {dia}", flush=True)
                if dia in self.retidas:
                    self.anotar_incidente(dia, "retida", 0, "identidade da edição a decidir; dia não recarregado")
                    self.marcar(dia, pdfs=total)
                    continue
                total += self.com_trava(lambda d=dia: self.um_dia(d))
                self.marcar(dia, pdfs=total)
            print(f"derivados de {mes}", flush=True)
            self.com_trava(lambda a=a, b=b: self.derivados_do_mes(a, b))
            self.com_trava(lambda lote=lote: self.rodar("doerj_lote.py", "fechar", *lote))
            self.mes_feito = mes
            self.marcar(b, pdfs=total)
        print("prazos e decretos de crédito", flush=True)
        self.com_trava(lambda: self.rodar("doerj_prazos.py"))
        for ano in sorted({self.inicio.year, self.fim.year}):
            self.com_trava(lambda ano=ano: self.rodar("doerj_credito_decretos.py", "--carregar", "--desde", ano))
        self.marcar(self.fim, pdfs=total, concluido=True)
        print(f"recarga concluída: {total} PDF(s)", flush=True)
        return total


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--raiz", type=Path, default=FERRAMENTAS.parent)
    p.add_argument("--trabalho", type=Path, default=Path.home() / "doerj-var")
    p.add_argument("--inicio", type=date.fromisoformat)
    p.add_argument("--fim", type=date.fromisoformat)
    p.add_argument("--parar-em", type=date.fromisoformat, help="último dia de um mês: encerra ali e guarda o ponto")
    p.add_argument("--reter", type=date.fromisoformat, action="append", default=[], metavar="DATA",
                   help="não recarrega esta data e a registra como incidente; pode repetir")
    p.add_argument("--calendario-oficial", type=Path, help="cópia conferida do calendário HTML do IOERJ")
    p.add_argument("--calendario-sha256", help="SHA-256 da cópia conferida do calendário")
    p.add_argument("--ensaio", action="store_true", help="mostra o plano e sai")
    p.add_argument("--autoteste", action="store_true")
    a = p.parse_args()
    if a.autoteste:
        return autoteste()
    if not a.inicio or not a.fim or a.fim < a.inicio:
        p.error("informe --inicio e --fim (o fim não pode vir antes do início)")
    if (a.calendario_oficial is None) != (a.calendario_sha256 is None):
        p.error("informe o arquivo do calendário e seu SHA-256 juntos")
    if a.parar_em and a.parar_em not in {fim for _, fim in meses(a.inicio, a.fim)}:
        p.error("--parar-em precisa ser o último dia de um mês do intervalo")
    dias_sem_edicao = set()
    if a.calendario_oficial is not None:
        from doerj_calendario import sem_edicao_confirmada
        try:
            dias_sem_edicao = sem_edicao_confirmada(a.calendario_oficial, a.calendario_sha256, a.inicio, a.fim)
        except (OSError, ValueError) as e:
            p.error(f"calendário inválido: {e}")
    if a.ensaio:
        if a.calendario_oficial is not None:
            print(f"calendário conferido: {sum(a.inicio <= d <= a.fim for d in dias_sem_edicao)} dia(s) sem edição")
        print(f"{(a.fim - a.inicio).days + 1} dias em {len(meses(a.inicio, a.fim))} mês(es):")
        for x, y in meses(a.inicio, a.fim):
            print(f"  {x} a {y}: baixar, extrair e carregar cada dia; depois relações, contratações, acordos e cargos")
        print("no fim: prazos e decretos de crédito")
        return 0
    sys.path.insert(0, str(FERRAMENTAS))
    from doerj_cron import checar_ambiente, ler_banco
    programas = checar_ambiente()
    banco = ler_banco(a.raiz / "config" / "config.php", programas["php"])
    ambiente = {"DOERJ_HOST": banco.host, "DOERJ_PORT": str(banco.porta), "DOERJ_USER": banco.usuario,
                "DOERJ_SENHA": banco.senha, "DOERJ_BANCO": banco.nome}
    try:
        recarga = Recarga(a.raiz.resolve(), a.trabalho.resolve(), a.inicio, a.fim, sys.executable, ambiente, dias_sem_edicao,
                          a.parar_em)
        recarga.retidas = frozenset(a.reter)
        recarga.tudo()
    except RecargaEmAndamento as erro:
        print(str(erro), file=sys.stderr)
        return 75
    if recarga.incidentes:
        print(f"{len(recarga.incidentes)} incidente(s) para conferir em {recarga.estado}", file=sys.stderr)
    return recarga.codigo_de_saida()


if __name__ == "__main__":
    raise SystemExit(main())
