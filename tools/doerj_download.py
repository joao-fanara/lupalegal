"""Baixa o PDF do Diário Oficial do Estado do Rio de Janeiro.

    python tools/doerj_download.py --inicio 2026-09-22
    python tools/doerj_download.py --inicio 2026-09-01 --fim 2026-09-22
    python tools/doerj_download.py --inicio 2026-09-22 --todos

Grava em `dados/AAAA/MM/AAAA-MM-DD-<caderno>.pdf`. Só a biblioteca padrão.


COMO O SITE FUNCIONA, porque não é óbvio e custou caro descobrir
---------------------------------------------------------------

São três passos, e o terceiro é uma pequena charada:

1. `do_seleciona_edicao.php?data=<base64 de AAAAMMDD>` devolve o HTML com a
   lista de cadernos do dia.

2. Cada caderno vem como `mostra_edicao.php?session=<token>`. O token é
   **base64 aplicado três vezes** sobre `<GUID><timestamp>`. Três, não uma.

3. O GUID sozinho não baixa nada. A URL do arquivo é montada em JavaScript,
   dentro do `viewer-min.js`, e a montagem enfia uma letra **no meio do GUID**,
   na posição 12:

       k = guid[:12] + "P" + guid[12:]     -> o documento inteiro
       k = guid[:12] + "D" + guid[12:] + n -> só a página n

   O `P` e o `D` estão escritos no fonte como `String.fromCharCode(80)` e
   `String.fromCharCode(68)`, junto com o `?` e o `k=`. É ofuscação leve, do
   tipo que não impede ninguém e só custa tempo de quem está de boa fé.

O que o downloader NÃO faz: inventar o token. Ele lê o token da listagem, como
um navegador faria. O timestamp embutido sugere validade curta, e reconstruir
isso na mão seria adivinhar uma regra que o IOERJ pode mudar amanhã.


O 200 QUE NÃO É SUCESSO
-----------------------

`mostra_edicao.php` responde **200 com corpo vazio** para chave malformada, e
responde `Erro.` (5 bytes) quando não recebe chave nenhuma. Nas duas situações
o código HTTP é 200.

Por isso a conferência aqui é sobre o conteúdo: `Content-Type`, tamanho mínimo
e a assinatura `%PDF` nos primeiros bytes. Confiar no status faria esta
ferramenta gravar arquivos vazios em silêncio e escrever "ok" no log.


ESTE PDF NÃO TEM VALOR LEGAL
----------------------------

O próprio IOERJ nomeia o arquivo `Nao_Possui_Valor_Legal_*.pdf`. O que se baixa
aqui serve para consulta, busca e pesquisa. Não substitui a publicação oficial,
e o portal que for construído em cima disto precisa dizer isso na cara do
usuário, não num rodapé.
"""

from __future__ import annotations

import argparse
import base64
import hashlib
import http.cookiejar
import json
import re
import sys
import time
import unicodedata
import urllib.error
import urllib.request
from datetime import date, datetime, timedelta
from pathlib import Path

BASE = "https://www.ioerj.com.br/portal/modules/conteudoonline"
NAVEGADOR = (
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
    "(KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36"
)

# Um Diário de verdade tem dezenas de páginas. Qualquer coisa menor que isto é
# página de erro disfarçada de PDF, ou PDF truncado.
TAMANHO_MINIMO = 20 * 1024

# O cron continua tratando qualquer falha como erro. O código 2 permite à recarga histórica distinguir
# "só caderno auxiliar faltou" de falha na Parte I ou na listagem, sem examinar texto de log.
SAIDA_FALHA_PRINCIPAL = 1
SAIDA_FALHA_AUXILIAR = 2

LINK = re.compile(
    r'<a[^>]*href="mostra_edicao\.php\?session=([^"]+)"[^>]*>(.*?)</a>',
    re.IGNORECASE | re.DOTALL,
)


# Sem --todos: a Parte I, que o pipeline processa, e a Parte IB, onde o TCE-RJ publica os
# próprios atos (afastamento e convocação de conselheiros, composição). A IB só é guardada;
# o pipeline lê a Parte I pelo nome do arquivo e não a toca.
PADRAO = ("parte-i-poder-executivo", "parte-ib-tribunal-de-contas")


def chave(guid: str) -> str:
    """Monta o valor de `?k=` a partir do GUID. Ver o cabeçalho do arquivo."""
    return guid[:12] + "P" + guid[12:]


def guid_do_token(token: str) -> str:
    """Desembrulha as três camadas de base64 e devolve o GUID."""
    v = token
    for _ in range(3):
        v = base64.b64decode(v + "=" * (-len(v) % 4)).decode("ascii")
    return v[:36]


def apelido(nome: str) -> str:
    """'Parte I (Poder Executivo)' -> 'parte-i-poder-executivo'."""
    sem_acento = unicodedata.normalize("NFKD", nome).encode("ascii", "ignore").decode()
    return re.sub(r"-+", "-", re.sub(r"[^a-z0-9]+", "-", sem_acento.lower())).strip("-")


def dias(inicio: date, fim: date):
    atual = inicio
    while atual <= fim:
        yield atual
        atual += timedelta(days=1)


class Ioerj:
    def __init__(self, intervalo: float = 2.0, tentativas: int = 3, listagem_estrita: bool = False,
                 sem_edicao_confirmada: bool = False):
        self.listagem_estrita = listagem_estrita
        self.sem_edicao_confirmada = sem_edicao_confirmada
        self.intervalo = intervalo
        self.tentativas = tentativas
        self._ultima = 0.0
        biscoitos = http.cookiejar.CookieJar()
        self.op = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(biscoitos)
        )
        self.op.addheaders = [("User-Agent", NAVEGADOR)]

    def _buscar(self, url: str, referer: str | None = None):
        # Uma requisição por vez, com respiro entre elas. É um site de governo
        # estadual, e derrubá-lo encerraria o projeto.
        espera = self.intervalo - (time.monotonic() - self._ultima)
        if espera > 0:
            time.sleep(espera)

        pedido = urllib.request.Request(url)
        if referer:
            pedido.add_header("Referer", referer)

        ultimo_erro = None
        for tentativa in range(1, self.tentativas + 1):
            try:
                with self.op.open(pedido, timeout=90) as r:
                    corpo, cabecalhos = r.read(), dict(r.headers)
                self._ultima = time.monotonic()
                return corpo, cabecalhos
            except (urllib.error.URLError, TimeoutError, OSError) as e:
                ultimo_erro = e
                self._ultima = time.monotonic()
                if tentativa < self.tentativas:
                    time.sleep(self.intervalo * 2 * tentativa)
        raise RuntimeError(f"{url}: {ultimo_erro}")

    def cadernos(self, quando: date) -> list[tuple[str, str]]:
        """Os cadernos publicados na data, como (nome, GUID).

        Lista vazia significa dia sem edição, e isso é resposta normal: fim de
        semana e feriado não têm Diário.
        """
        d = base64.b64encode(quando.strftime("%Y%m%d").encode()).decode()
        corpo, _ = self._buscar(f"{BASE}/do_seleciona_edicao.php?data={d}")
        html = corpo.decode("latin-1")

        links = LINK.findall(html)
        if self.listagem_estrita:
            # Por exemplo, o site usa a mesma frase para "sem permissão" e
            # "data não encontrada". Sem fonte independente não é seguro
            # converter um HTTP 200 sem links em dia sem edição.
            referencias = re.findall(r"""href\s*=\s*["'][^"']*mostra_edicao\.php\?session=""", html, re.I)
            if self.sem_edicao_confirmada:
                if links or referencias:
                    raise ValueError("listagem diverge do calendário; há links num dia marcado sem edição")
                try:
                    pagina = corpo.decode("utf-8")
                except UnicodeDecodeError:
                    pagina = html
                if re.search(r'<div id="xo-content">\s*Você não possui permissão para visualizar esta data ou a data não foi encontrada\.\s*</div>', pagina):
                    return []
                raise ValueError("listagem inesperada para dia confirmado sem edição")
            if not links or len(links) != len(referencias):
                raise ValueError("listagem vazia ou incompleta; ausência de edição não comprovada")
        achados = []
        for token, rotulo in links:
            nome = re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", rotulo)).strip()
            try:
                guid = guid_do_token(token)
                if self.listagem_estrita and (not nome or not re.fullmatch(
                        r"[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}", guid, re.I)):
                    raise ValueError("GUID ou rótulo do caderno inválido")
                achados.append((nome, guid))
            except Exception as e:
                if self.listagem_estrita:
                    raise ValueError("link de edição ilegível; listagem indeterminada") from e
                print(f"    token ilegível em {quando}, ignorado", file=sys.stderr)
        if self.listagem_estrita and len({g.lower() for _, g in achados}) != len(achados):
            raise ValueError("GUID de edição duplicado na listagem; listagem indeterminada")
        return achados

    def pdf(self, guid: str) -> bytes:
        corpo, cabecalhos = self._buscar(
            f"{BASE}/mostra_edicao.php?k={chave(guid)}",
            referer=f"{BASE}/do_seleciona_edicao.php",
        )

        tipo = next((valor for nome, valor in cabecalhos.items() if nome.lower() == "content-type"), "")
        if "pdf" not in tipo.lower():
            raise ValueError(
                f"veio {tipo or 'sem tipo'} em vez de PDF, {len(corpo)} bytes"
            )
        if not corpo.startswith(b"%PDF"):
            raise ValueError(f"não começa com %PDF, {len(corpo)} bytes")
        if len(corpo) < TAMANHO_MINIMO:
            raise ValueError(f"só {len(corpo)} bytes, menos que o mínimo plausível")
        return corpo


def destino_de(raiz: Path, quando: date, nome: str, ja_vistos: dict[str, int]) -> Path:
    # Dias com edição extra repetem o nome do caderno. 2024-01-15 tem duas
    # "Parte I (Poder Executivo)". Numerar a partir da segunda mantém a
    # primeira com o nome limpo e não renomeia nada do que já está em disco.
    base = apelido(nome)
    ja_vistos[base] = ja_vistos.get(base, 0) + 1
    if ja_vistos[base] > 1:
        base = f"{base}-{ja_vistos[base]}"
    pasta = raiz / f"{quando:%Y}" / f"{quando:%m}"
    return pasta / f"{quando:%Y-%m-%d}-{base}.pdf"


def destino_por_guid(raiz: Path, quando: date, nome: str, guid: str, reservados: set[Path]) -> Path:
    # O nome do arquivo segue o GUID, não a ordem da listagem. Em 15/12/2026 o
    # IOERJ passou a listar uma segunda Parte I de 14/12 (GUID novo) ANTES da
    # original: pela ordem, a nova herdou o nome do arquivo já em disco e foi
    # pulada, e a original foi baixada de novo como "-2". Agora: se um arquivo
    # do dia já tem este GUID na ficha .json, é ele; senão, o primeiro nome
    # livre (sem sufixo, -2, -3...), sem renomear nada do que está em disco.
    base = apelido(nome)
    pasta = raiz / f"{quando:%Y}" / f"{quando:%m}"
    candidatos = [pasta / f"{quando:%Y-%m-%d}-{base}{'' if n == 1 else f'-{n}'}.pdf" for n in range(1, 10)]
    for c in candidatos:
        ficha = c.with_suffix(".json")
        if ficha.exists():
            try:
                if json.loads(ficha.read_text(encoding="utf-8")).get("guid") == guid:
                    return c
            except ValueError:
                pass
    for c in candidatos:
        if c not in reservados and not c.exists() and not c.with_suffix(".json").exists():
            reservados.add(c)
            return c
    raise RuntimeError(f"{quando} {base}: mais de 9 edições com o mesmo caderno")


def ja_baixado(caminho: Path) -> bool:
    """Idempotência: o cron repete, e vai repetir."""
    if not caminho.exists() or caminho.stat().st_size < TAMANHO_MINIMO:
        return False
    with caminho.open("rb") as f:
        return f.read(4) == b"%PDF"


def baixar(
    inicio: date, fim: date, raiz: Path, todos: bool, intervalo: float,
    caderno: str | None = None, detalhes: dict[str, int] | None = None,
    *, listagem_estrita: bool = False, sem_edicao_confirmada: bool = False,
) -> tuple[int, int, int]:
    io = Ioerj(intervalo=intervalo, listagem_estrita=listagem_estrita,
               sem_edicao_confirmada=sem_edicao_confirmada)
    gravados = pulados = falhas = falhas_principais = 0

    for quando in dias(inicio, fim):
        try:
            disponiveis = io.cadernos(quando)
        except Exception as e:
            print(f"{quando}  FALHOU ao listar: {e}", file=sys.stderr)
            falhas += 1
            falhas_principais += 1
            continue

        if not disponiveis:
            print(f"{quando}  sem edição")
            continue

        reservados: set[Path] = set()
        for nome, guid in disponiveis:
            if not todos and not apelido(nome).startswith(PADRAO):
                continue
            if caderno and not (apelido(nome) == caderno or apelido(nome).startswith(caderno + '-')):
                continue
            # O nome segue o GUID (destino_por_guid): a ordem da listagem muda
            # quando o IOERJ publica uma edição extra depois da original.
            caminho = destino_por_guid(raiz, quando, nome, guid, reservados)

            if ja_baixado(caminho):
                print(f"{quando}  já tenho  {caminho.name}")
                pulados += 1
                continue

            try:
                conteudo = io.pdf(guid)
            except Exception as e:
                print(f"{quando}  FALHOU  {nome}: {e}", file=sys.stderr)
                falhas += 1
                if apelido(nome).startswith("parte-i-poder-executivo"):
                    falhas_principais += 1
                continue

            # Grava ao lado e renomeia: assim uma interrupção no meio do
            # download não deixa meio PDF com o nome definitivo, que a próxima
            # execução leria como arquivo pronto.
            caminho.parent.mkdir(parents=True, exist_ok=True)
            parcial = caminho.with_suffix(".parcial")
            parcial.write_bytes(conteudo)
            parcial.replace(caminho)

            # A ficha ao lado do PDF. O GUID vive na listagem do IOERJ, e só
            # esta ferramenta o vê: o extrator recebe o arquivo, não a origem.
            # Sem isto, o portal não consegue montar o link de volta para a
            # fonte — e um acervo que não mostra de onde tirou cada coisa é
            # exatamente o que este projeto não quer ser.
            caminho.with_suffix(".json").write_text(
                json.dumps({
                    "guid": guid,
                    "url_pdf": f"{BASE}/mostra_edicao.php?k={chave(guid)}",
                    "caderno": nome,
                    "data_pub": quando.isoformat(),
                    "bytes": len(conteudo),
                    "sha256": hashlib.sha256(conteudo).hexdigest(),
                    "baixado_em": datetime.now().astimezone().isoformat(timespec="seconds"),
                }, ensure_ascii=False, indent=1),
                encoding="utf-8",
            )
            print(f"{quando}  {len(conteudo) / 1024:7.0f} KB  {caminho.name}")
            gravados += 1

    if detalhes is not None:
        detalhes["principais"] = falhas_principais
    return gravados, pulados, falhas


def codigo_saida(falhas: int, falhas_principais: int) -> int:
    """Distingue falha auxiliar sem mudar o contrato de três contagens de baixar()."""
    if not falhas:
        return 0
    return SAIDA_FALHA_PRINCIPAL if falhas_principais else SAIDA_FALHA_AUXILIAR


def autoteste() -> int:
    """As partes que não dependem da rede, conferidas contra casos reais."""
    g = "B8EA790C-E3E3-4518-BD90-0E237E54B7CA"
    assert chave(g) == "B8EA790C-E3EP3-4518-BD90-0E237E54B7CA", chave(g)
    assert len(chave(g)) == 37

    # Token de verdade, capturado da listagem de 22/09/2026 (Parte II). Serve
    # para provar que as três camadas são mesmo três: com duas, sai base64; com
    # quatro, estoura.
    token = (
        "VDBSRk1GSnFXVEpSYWxGMFQwVldSRTU1TURCT1JHczBURlZHUlU1VVRYUlJl"
        "a1pHVVZSRk1GRlZUa1ZOVlVVd1RWUmpOVTFFUVRWTmVrVXpUbmM5UFE9PQ=="
    )
    assert guid_do_token(token) == "814F66B4-8EC7-4498-AD53-C1EA14ACD1A4"

    # E a volta: o token carrega GUID mais um timestamp Unix.
    embrulho = "B8EA790C-E3E3-4518-BD90-0E237E54B7CA1790093177"
    for _ in range(3):
        embrulho = base64.b64encode(embrulho.encode()).decode()
    assert guid_do_token(embrulho) == g, guid_do_token(embrulho)

    assert apelido("Parte I (Poder Executivo)") == "parte-i-poder-executivo"
    assert apelido("Parte IB (Tribunal de Contas)").startswith(PADRAO)
    assert not apelido("Parte II (Poder Legislativo)").startswith(PADRAO)
    assert apelido("Parte V (Publicações a Pedido)") == "parte-v-publicacoes-a-pedido"
    assert apelido("Parte IB - (Tribunal de Contas)") == "parte-ib-tribunal-de-contas"

    vistos: dict[str, int] = {}
    raiz, dia = Path("dados"), date(2024, 1, 15)
    um = destino_de(raiz, dia, "Parte I (Poder Executivo)", vistos)
    dois = destino_de(raiz, dia, "Parte I (Poder Executivo)", vistos)
    assert um.name == "2024-01-15-parte-i-poder-executivo.pdf", um.name
    assert dois.name == "2024-01-15-parte-i-poder-executivo-2.pdf", dois.name
    assert um.parent == raiz / "2024" / "01"

    # O caso de 15/12/2026: a original de 14/12 já está em disco; a listagem
    # passa a trazer uma Parte I nova (outro GUID) antes dela.
    import tempfile
    with tempfile.TemporaryDirectory() as tmp:
        r, d14 = Path(tmp), date(2026, 12, 14)
        velho, novo = "2A225FB1-431C-4E6F-8B85-6A419B3CF443", "253E2087-77D8-41A2-81F9-E32CB89EAA52"
        orig = r / "2026" / "12" / "2026-12-14-parte-i-poder-executivo.pdf"
        orig.parent.mkdir(parents=True)
        orig.write_bytes(b"%PDF" + b"0" * TAMANHO_MINIMO)
        orig.with_suffix(".json").write_text(json.dumps({"guid": velho}), encoding="utf-8")
        res: set[Path] = set()
        a = destino_por_guid(r, d14, "Parte I (Poder Executivo)", novo, res)
        b = destino_por_guid(r, d14, "Parte I (Poder Executivo)", velho, res)
        assert a.name == "2026-12-14-parte-i-poder-executivo-2.pdf", a.name   # a nova ganha o primeiro nome livre
        assert b == orig, b                                                     # a original continua sendo o arquivo em disco
        assert ja_baixado(b) and not ja_baixado(a)

    assert len(list(dias(date(2026, 9, 21), date(2026, 9, 23)))) == 3

    print("autoteste: tudo certo")
    return 0


def main() -> int:
    p = argparse.ArgumentParser(
        description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter
    )
    p.add_argument("--inicio", help="data inicial, AAAA-MM-DD")
    p.add_argument("--fim", help="data final, AAAA-MM-DD. Em branco, usa a inicial")
    p.add_argument("--destino", default="dados", help="pasta de saída")
    p.add_argument(
        "--todos",
        action="store_true",
        help="baixa todos os cadernos, e não só a Parte I e a Parte IB (Tribunal de Contas)",
    )
    p.add_argument(
        "--caderno", default=None,
        help="baixa só o caderno cujo apelido contém este texto (ex.: parte-ii)",
    )
    p.add_argument(
        "--intervalo",
        type=float,
        default=2.0,
        help="segundos de espera entre requisições",
    )
    p.add_argument("--listagem-estrita", action="store_true",
                   help="recarga histórica: não confundir uma listagem incerta com dia sem edição")
    p.add_argument("--sem-edicao-confirmada", action="store_true",
                   help=argparse.SUPPRESS)
    p.add_argument("--autoteste", action="store_true", help="confere a lógica e sai")
    o = p.parse_args()

    if o.autoteste:
        return autoteste()
    if not o.inicio:
        p.error("informe --inicio, ou --autoteste")

    try:
        inicio = date.fromisoformat(o.inicio)
        fim = date.fromisoformat(o.fim) if o.fim else inicio
    except ValueError as e:
        p.error(f"data inválida: {e}")

    if fim < inicio:
        p.error("a data final é anterior à inicial")

    if o.sem_edicao_confirmada and (not o.listagem_estrita or inicio != fim):
        p.error("--sem-edicao-confirmada vale somente para um dia em modo estrito")
    detalhes: dict[str, int] = {}
    gravados, pulados, falhas = baixar(
        inicio, fim, Path(o.destino), o.todos, o.intervalo, o.caderno, detalhes,
        listagem_estrita=o.listagem_estrita, sem_edicao_confirmada=o.sem_edicao_confirmada,
    )

    print()
    print(f"{gravados} gravado(s), {pulados} já existia(m), {falhas} falha(s)")

    # Falha vira código de saída para o cron e o GitHub Actions enxergarem.
    # Coletar nada também é falha quando havia dias úteis no intervalo, mas
    # quem decide isso é a conferência do fluxo, que sabe o calendário.
    return codigo_saida(falhas, detalhes["principais"])


if __name__ == "__main__":
    raise SystemExit(main())
