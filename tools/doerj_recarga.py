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
- Pega a mesma trava do cron (`cron.lock`), **só enquanto trabalha num dia** e a solta entre um e outro, para o cron
  das 09h15 não achar a trava presa. Mesmo assim, não começa um dia na janela do cron (08h45 a 09h45, dias úteis).
- Retoma de onde parou: o último dia concluído fica em `estado/recarga-<inicio>-<fim>.json`.
- Se o download terminar com saída 2 (somente cadernos auxiliares falharam) e a Parte I estiver disponível, o dia segue e o
  incidente fica em `incidentes` no estado. Saída 1 (falha na Parte I ou na listagem), qualquer outro código ou a ausência da
  Parte I continuam obrigatórios. Isso impede que só a Parte IB ausente interrompa meses de recarga.
- Não mexe em pessoal, titulares nem anexos de crédito: esses leem o PDF direto e não sofreram a perda.
"""
from __future__ import annotations

import argparse
import json
import subprocess
import sys
import time
from datetime import date, datetime, timedelta
from pathlib import Path
from zoneinfo import ZoneInfo

FUSO = ZoneInfo("America/Sao_Paulo")
FERRAMENTAS = Path(__file__).resolve().parent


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
    def __init__(self, raiz: Path, trabalho: Path, inicio: date, fim: date, python: str, ambiente: dict[str, str]):
        self.raiz, self.trabalho, self.inicio, self.fim = raiz, trabalho, inicio, fim
        self.python, self.ambiente = python, ambiente
        self.dados = trabalho / "recarga" / "dados"
        self.extraido = trabalho / "recarga" / "extraido"
        self.estado = trabalho / "estado" / f"recarga-{inicio}-{fim}.json"
        self.incidentes: list[dict[str, object]] = []

    def rodar(self, ferramenta: str, *args) -> None:
        import os
        comando = [self.python, str(FERRAMENTAS / ferramenta), *map(str, args)]
        print("  $", ferramenta, *map(str, args), flush=True)
        subprocess.run(comando, cwd=self.raiz, env={**os.environ, **self.ambiente, "TZ": "America/Sao_Paulo"}, check=True)

    def retomar(self) -> date | None:
        try:
            dados = json.loads(self.estado.read_text(encoding="utf-8"))
            incidentes = dados.get("incidentes", [])
            self.incidentes = incidentes if isinstance(incidentes, list) else []
            return date.fromisoformat(dados["ultimo_dia"])
        except (OSError, ValueError, KeyError, TypeError):
            self.incidentes = []
            return None

    def marcar(self, dia: date, **extra) -> None:
        self.estado.parent.mkdir(parents=True, exist_ok=True)
        dados = {"ultimo_dia": dia.isoformat(), "em": datetime.now(FUSO).isoformat(), **extra}
        if self.incidentes:
            dados["incidentes"] = self.incidentes
        self.estado.write_text(json.dumps(dados), encoding="utf-8")

    def anotar_incidente(self, dia: date, etapa: str, saida: int, detalhe: str) -> None:
        incidente = {"dia": dia.isoformat(), "etapa": etapa, "saida": saida, "detalhe": detalhe}
        if incidente not in self.incidentes:
            self.incidentes.append(incidente)
        print(f"  INCIDENTE {dia} {etapa}: {detalhe} (saída {saida})", file=sys.stderr, flush=True)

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
        from doerj_download import SAIDA_FALHA_AUXILIAR
        self.dados.mkdir(parents=True, exist_ok=True)
        self.extraido.mkdir(parents=True, exist_ok=True)
        falha_download = None
        try:
            self.rodar("doerj_download.py", "--inicio", dia, "--fim", dia, "--destino", self.dados)
        except subprocess.CalledProcessError as e:
            falha_download = e
        pdfs = pdfs_da_janela(self.dados, dia, dia)
        if falha_download is not None:
            if falha_download.returncode != SAIDA_FALHA_AUXILIAR or not pdfs:
                raise falha_download
            self.anotar_incidente(
                dia, "download", falha_download.returncode,
                "Parte I disponível; falha de caderno auxiliar não interrompeu o dia",
            )
        if not pdfs:
            return 0
        jsonls = [self.extraido / f"{p.stem}.jsonl" for p in pdfs]
        self.rodar("doerj_extrair.py", *pdfs, "--saida", self.extraido)
        self.rodar("doerj_temas.py", *jsonls)
        self.rodar("doerj_carregar.py", *jsonls, "--pdf", self.dados)
        for p in pdfs:
            for sobra in (p, p.with_suffix(".json"), self.extraido / f"{p.stem}.jsonl"):
                sobra.unlink(missing_ok=True)
        return len(pdfs)

    def derivados_do_mes(self, a: date, b: date) -> None:
        self.rodar("doerj_relacoes.py", "--desde", a, "--ate", b)
        self.rodar("doerj_contratacoes.py", "--carregar", "--desde", a, "--ate", b)
        self.rodar("doerj_acordos.py", "--carregar", "--desde", a, "--ate", b)
        self.rodar("doerj_entidade_cargo.py", "--carregar", "--desde", a, "--ate", b)

    def tudo(self) -> int:
        retomado = self.retomar()
        comeco = retomado + timedelta(days=1) if retomado else self.inicio
        if retomado:
            print(f"retomando depois de {retomado}", flush=True)
        total = 0
        for a, b in meses(self.inicio, self.fim):
            if b < comeco:
                continue
            for dia in dias(max(a, comeco), b):
                print(f"[{datetime.now(FUSO):%H:%M:%S}] {dia}", flush=True)
                total += self.com_trava(lambda d=dia: self.um_dia(d))
                self.marcar(dia, pdfs=total)
            print(f"[{datetime.now(FUSO):%H:%M:%S}] derivados de {a:%Y-%m}", flush=True)
            self.com_trava(lambda a=a, b=b: self.derivados_do_mes(a, b))
            self.marcar(b, pdfs=total, derivados=f"{a:%Y-%m}")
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
    p.add_argument("--ensaio", action="store_true", help="mostra o plano e sai")
    p.add_argument("--autoteste", action="store_true")
    a = p.parse_args()
    if a.autoteste:
        return autoteste()
    if not a.inicio or not a.fim or a.fim < a.inicio:
        p.error("informe --inicio e --fim (o fim não pode vir antes do início)")
    if a.ensaio:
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
    Recarga(a.raiz.resolve(), a.trabalho.resolve(), a.inicio, a.fim, sys.executable, ambiente).tudo()
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
