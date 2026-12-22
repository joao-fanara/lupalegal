"""Carrega o JSONL da extração no banco.

    python tools/doerj_carregar.py extraido/*.jsonl
    python tools/doerj_carregar.py extraido/*.jsonl --pdf dados
    python tools/doerj_carregar.py --autoteste

Ligação pelo ambiente, com padrão de desenvolvimento local:

    DOERJ_HOST    127.0.0.1
    DOERJ_PORT    3306
    DOERJ_USER    root
    DOERJ_SENHA   vazia
    DOERJ_BANCO   doerj

Nunca senha em linha de comando: ela fica no histórico do shell e na lista de
processos da máquina.


IDEMPOTENTE, E DE GRAÇA
-----------------------

O IOERJ fecha cada matéria publicada com um `Id: 2765345`. Esse número é dele,
não nosso, e é único dentro da edição. Quando uma matéria é republicada, o
Diário conserva o mesmo ID; por isso a dupla `edicao_id` + `id_ioerj` identifica
a ocorrência. Recarregar a mesma edição atualiza as mesmas linhas.

Isso importa mais do que parece: a extração vai ser refeita muitas vezes
conforme o reconhecimento melhora, e cada refazer precisa ser seguro.


O QUE ELE NÃO DECIDE
--------------------

Carrega **toda** matéria, com número ou sem. Se movimentação de pessoal entra no
portal é a DP-05, e a resposta pertence a quem responde pelo produto — não ao
programa que escreve no banco. O que ele faz é marcar `reconhecido`, para a
decisão poder ser tomada depois com um `WHERE` em vez de uma recoleta.
"""

from __future__ import annotations

import argparse
import hashlib
import json
import os
import re
import sys
import unicodedata
from pathlib import Path

try:
    import pymysql
except ImportError:  # pragma: no cover
    sys.exit("Falta o PyMySQL. Instale com: pip install pymysql")

BASE_DO_PDF = "https://www.ioerj.com.br/portal/modules/conteudoonline/mostra_edicao.php?k="

GUID_OFICIAL = re.compile(
    r"^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-"
    r"[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$"
)


class ConflitoDeEdicao(ValueError):
    """A trava histórica recusou o lote antes de qualquer escrita."""


def ligar():
    return pymysql.connect(
        host=os.environ.get("DOERJ_HOST", "127.0.0.1"),
        port=int(os.environ.get("DOERJ_PORT", "3306")),
        user=os.environ.get("DOERJ_USER", "root"),
        password=os.environ.get("DOERJ_SENHA", ""),
        database=os.environ.get("DOERJ_BANCO", "doerj"),
        charset="utf8mb4",
        autocommit=False,
    )


def chave_do_pdf(guid: str) -> str:
    """O GUID com uma letra na posição 12. Ver o `doerj_download.py`."""
    return guid[:12] + "P" + guid[12:]


def apelido(texto: str | None) -> str | None:
    if not texto:
        return None
    sem = unicodedata.normalize("NFKD", texto).encode("ascii", "ignore").decode()
    s = re.sub(r"-+", "-", re.sub(r"[^a-z0-9]+", "-", sem.lower())).strip("-")
    return s[:120] or None


def identificador(registro: dict) -> str:
    """O endereço público do ato. Legível quando dá, estável sempre.

    Legível importa: é o que vai na URL e o que alguém cola num ofício. Mas
    legibilidade não pode custar unicidade, então o identificador da origem
    entra no fim quando o ato tem número, e sozinho quando não tem.
    """
    data = registro["data_pub"]
    ioerj = registro.get("id_ioerj") or ""
    if registro.get("tipo") and registro.get("numero"):
        miolo = apelido(f"{registro['tipo']}-{registro['numero']}")
        return f"{data}-{miolo}-{ioerj}"[:191]
    return f"{data}-m{ioerj}"[:191]


def identificador_com_edicao(registro: dict) -> str:
    """Desambigua URL somente quando outra edição já usa a URL base."""
    caderno = apelido(registro.get("caderno")) or "caderno"
    sufixo = f"-{caderno}-{registro.get('sequencia') or 1}"
    return f"{identificador(registro)[:191 - len(sufixo)]}{sufixo}"


def identificador_disponivel(cursor, registro: dict) -> str:
    """Devolve a URL base, ou a variante determinística da edição em colisão."""
    base = identificador(registro)
    cursor.execute("SELECT id FROM atos WHERE id=%s", (base,))
    return base if cursor.fetchone() is None else identificador_com_edicao(registro)


def ano_de(registro: dict) -> int | None:
    data = registro.get("data_ato") or registro.get("data_pub")
    return int(data[:4]) if data else None


def _guid_oficial(valor) -> str | None:
    """Forma canônica para comparar; o GUID gravado não é reescrito por causa disto."""
    if not isinstance(valor, str):
        return None
    guid = valor.strip()
    return guid.upper() if GUID_OFICIAL.fullmatch(guid) else None


def _ler_registros(caminho: Path) -> list[dict]:
    return [
        json.loads(linha)
        for linha in caminho.read_text(encoding="utf-8").split("\n")  # não splitlines: \x0c e  no texto não encerram registro
        if linha.strip()
    ]


def _localizar_pdf(caminho: Path, pasta_pdf: Path | None) -> Path | None:
    if not pasta_pdf:
        return None
    candidatos = list(pasta_pdf.rglob(f"{caminho.stem}.pdf"))
    return candidatos[0] if candidatos else None


def _entrada_historica(caminho: Path, registros: list[dict], pdf: Path | None) -> dict:
    """Valida a identidade oficial de um JSONL antes de o banco ser consultado."""
    primeiro = registros[0]
    data, caderno = primeiro.get("data_pub"), primeiro.get("caderno")
    sequencia = primeiro.get("sequencia") or 1
    origem = caminho.name
    if not isinstance(data, str) or not data or not isinstance(caderno, str) or not caderno:
        raise ConflitoDeEdicao(
            f"{origem}: JSONL sem data_pub/caderno; a trava histórica exige a identidade completa"
        )
    if isinstance(sequencia, bool) or not isinstance(sequencia, int) or sequencia < 1:
        raise ConflitoDeEdicao(f"{origem}: sequência inválida na trava histórica: {sequencia!r}")
    for r in registros[1:]:
        if (r.get("data_pub"), r.get("caderno"), r.get("sequencia") or 1) != (data, caderno, sequencia):
            raise ConflitoDeEdicao(
                f"{origem}: registros misturam data/caderno/sequência; "
                "a trava histórica exige uma edição por JSONL"
            )
    if pdf is None or not pdf.is_file():
        raise ConflitoDeEdicao(
            f"{origem}: PDF não encontrado em --pdf; sem a ficha lateral não há GUID oficial"
        )
    ficha = pdf.with_suffix(".json")
    if not ficha.is_file():
        raise ConflitoDeEdicao(
            f"{origem}: ficha {ficha.name} ausente; GUID oficial desconhecido"
        )
    try:
        dados = json.loads(ficha.read_text(encoding="utf-8"))
    except (OSError, ValueError) as e:
        raise ConflitoDeEdicao(f"{origem}: ficha {ficha.name} ilegível: {e}") from e
    if not isinstance(dados, dict):
        raise ConflitoDeEdicao(f"{origem}: ficha {ficha.name} não é um objeto JSON")
    valor = dados.get("guid")
    guid = _guid_oficial(valor)
    if guid is None:
        raise ConflitoDeEdicao(
            f"{origem}: GUID oficial ausente ou inválido na ficha {ficha.name}: {valor!r}"
        )
    return {
        "origem": origem,
        "caminho": caminho,
        "pdf": pdf,
        "registros": registros,
        "data_pub": data,
        "caderno": caderno,
        "sequencia": sequencia,
        "guid": guid,
    }


def _conferir_uma_contra_banco(cursor, entrada: dict, *, trancar: bool = False) -> None:
    data, caderno = entrada["data_pub"], entrada["caderno"]
    sequencia, guid = entrada["sequencia"], entrada["guid"]
    sufixo = " FOR UPDATE" if trancar else ""
    cursor.execute(
        "SELECT id, guid FROM edicoes"
        " WHERE data_pub=%s AND caderno_slug=%s AND sequencia=%s" + sufixo,
        (data, caderno, sequencia),
    )
    achado = cursor.fetchone()
    if achado is not None:
        guid_banco = _guid_oficial(achado[1])
        if guid_banco is None:
            raise ConflitoDeEdicao(
                f"{data} {caderno} sequência {sequencia}: edição já cadastrada está sem "
                f"GUID oficial ({achado[1]!r}); a trava não adivinha nem sobrescreve GUID"
            )
        if guid_banco != guid:
            raise ConflitoDeEdicao(
                f"{data} {caderno}: GUID e sequência divergem; banco tem sequência "
                f"{sequencia} = {guid_banco}; {entrada['origem']} tem sequência {sequencia} = {guid}"
            )

    cursor.execute(
        "SELECT data_pub, caderno_slug, sequencia FROM edicoes WHERE guid=%s" + sufixo,
        (guid,),
    )
    for data_banco, caderno_banco, sequencia_banco in cursor.fetchall():
        identidade = (str(data_banco), caderno_banco, int(sequencia_banco))
        if identidade != (data, caderno, sequencia):
            raise ConflitoDeEdicao(
                f"{entrada['origem']}: colisão de GUID {guid}; ele já pertence a "
                f"{data_banco} {caderno_banco} sequência {sequencia_banco}"
            )


def _coletar_entradas_historicas(caminhos, pasta_pdf: Path | None) -> list[dict]:
    entradas: list[dict] = []
    por_slot: dict[tuple[str, str, int], dict] = {}
    por_guid: dict[str, dict] = {}
    for caminho in map(Path, caminhos):
        registros = _ler_registros(caminho)
        if not registros:
            continue
        entrada = _entrada_historica(caminho, registros, _localizar_pdf(caminho, pasta_pdf))
        slot = (entrada["data_pub"], entrada["caderno"], entrada["sequencia"])
        if slot in por_slot:
            raise ConflitoDeEdicao(
                f"{entrada['origem']}: duas entradas para {slot[0]} {slot[1]} sequência {slot[2]}"
            )
        if entrada["guid"] in por_guid:
            raise ConflitoDeEdicao(
                f"{entrada['origem']}: colisão de GUID {entrada['guid']} repetido em "
                f"{por_guid[entrada['guid']]['origem']}"
            )
        por_slot[slot] = entrada
        por_guid[entrada["guid"]] = entrada
        entradas.append(entrada)
    return entradas


def _conferir_contra_banco(cursor, entradas: list[dict], *, trancar: bool = False) -> None:
    for entrada in entradas:
        _conferir_uma_contra_banco(cursor, entrada, trancar=trancar)

    grupos: dict[tuple[str, str], list[dict]] = {}
    for entrada in entradas:
        grupos.setdefault((entrada["data_pub"], entrada["caderno"]), []).append(entrada)
    for (data, caderno), lista in grupos.items():
        cursor.execute(
            "SELECT sequencia, guid FROM edicoes"
            " WHERE data_pub=%s AND caderno_slug=%s ORDER BY sequencia"
            + (" FOR UPDATE" if trancar else ""),
            (data, caderno),
        )
        existentes = cursor.fetchall()
        entradas_por_seq = {e["sequencia"]: e for e in lista}
        for sequencia_banco, guid_banco in existentes:
            sequencia = int(sequencia_banco)
            guid = _guid_oficial(guid_banco)
            if guid is None:
                raise ConflitoDeEdicao(
                    f"{data} {caderno} sequência {sequencia}: edição já cadastrada está sem "
                    f"GUID oficial ({guid_banco!r}); a trava não adivinha nem sobrescreve GUID"
                )
            entrada = entradas_por_seq.get(sequencia)
            if entrada is None:
                raise ConflitoDeEdicao(
                    f"{data} {caderno}: edição já cadastrada na sequência {sequencia} "
                    f"(GUID {guid}) não está no lote; carga interrompida"
                )
            if entrada["guid"] != guid:
                raise ConflitoDeEdicao(
                    f"{data} {caderno}: GUID e sequência divergem; banco tem sequência "
                    f"{sequencia} = {guid}; {entrada['origem']} tem sequência {sequencia} = {entrada['guid']}"
                )


def conferir_lote_historico(caminhos, pasta_pdf: Path | None) -> int:
    """Diagnóstico somente leitura; o carregamento histórico não usa esta conexão."""
    entradas = _coletar_entradas_historicas(caminhos, pasta_pdf)
    if not entradas:
        return 0
    ligacao = ligar()
    try:
        with ligacao.cursor() as c:
            _conferir_contra_banco(c, entradas)
        ligacao.rollback()
    finally:
        ligacao.close()
    return len(entradas)


def gravar_edicao(
    cursor, registro: dict, pdf: Path | None, *, trava_guid_oficial: bool = False
) -> int | None:
    """Garante a linha de `edicoes` e devolve o id. Sem PDF em mãos, devolve o
    que já estiver gravado, porque a edição pode ter vindo de outra execução."""
    data, caderno = registro.get("data_pub"), registro.get("caderno")
    sequencia = registro.get("sequencia") or 1
    if not data or not caderno:
        return None

    cursor.execute(
        "SELECT id, guid FROM edicoes"
        " WHERE data_pub=%s AND caderno_slug=%s AND sequencia=%s"
        + (" FOR UPDATE" if trava_guid_oficial else ""),
        (data, caderno, sequencia),
    )
    achado = cursor.fetchone()

    if pdf is None or not pdf.exists():
        return achado[0] if achado else None

    bytes_ = pdf.read_bytes()
    sha = hashlib.sha256(bytes_).hexdigest()
    paginas = None
    sha_texto = None
    caracteres = None
    try:
        import fitz

        with fitz.open(stream=bytes_, filetype="pdf") as d:
            paginas = d.page_count
            # A impressão digital que sobrevive ao download. O hash dos bytes
            # não serve: o IOERJ gera um PDF novo a cada requisição, e o mesmo
            # Diário baixado duas vezes dá números diferentes. Ver a migração
            # `006-impressao-do-texto.sql`.
            texto = re.sub(r"\s+", " ", "".join(p.get_text() for p in d)).strip()
            sha_texto = hashlib.sha256(texto.encode("utf-8")).hexdigest()
            caracteres = len(texto)
    except Exception:
        pass

    # O GUID e a URL vêm da ficha que o downloader deixa ao lado do PDF: ele é
    # o único que vê a listagem do IOERJ, e o extrator recebe só o arquivo.
    #
    # Sem a ficha, os dois ficam nulos. Nulo é melhor que inventado: a página do
    # ato passa a dizer que o endereço não foi registrado, em vez de oferecer um
    # link que não leva a lugar nenhum.
    guid, url = None, ""
    ficha = pdf.with_suffix(".json")
    if ficha.is_file():
        try:
            dados = json.loads(ficha.read_text(encoding="utf-8"))
            guid = dados.get("guid")
            url = dados.get("url_pdf") or ""
        except Exception:
            print(f"  ficha ilegível: {ficha.name}", file=sys.stderr)

    if trava_guid_oficial:
        guid_validado = _guid_oficial(guid)
        if guid_validado is None:
            raise ConflitoDeEdicao(
                f"{pdf.name}: GUID oficial ausente ou inválido na ficha: {guid!r}"
            )
        _conferir_uma_contra_banco(cursor, {
            "origem": pdf.name,
            "data_pub": str(data),
            "caderno": str(caderno),
            "sequencia": int(sequencia),
            "guid": guid_validado,
        }, trancar=True)

    # Edição que já existe é **atualizada**, e não ignorada. Ela pode ter sido
    # gravada antes de a ficha do downloader existir, e sem isto ficaria para
    # sempre sem o endereço do PDF: recarregar não consertaria o que está velho,
    # que é exatamente o que recarregar deveria servir para fazer.
    if achado:
        if trava_guid_oficial:
            cursor.execute(
                "UPDATE edicoes SET url_pdf=%s, paginas=%s,"
                " bytes=%s, sha256=%s, sha256_texto=%s, caracteres=%s WHERE id=%s",
                (url, paginas, len(bytes_), sha, sha_texto, caracteres, achado[0]),
            )
        else:
            cursor.execute(
                "UPDATE edicoes SET guid=COALESCE(%s, guid), url_pdf=%s, paginas=%s,"
                " bytes=%s, sha256=%s, sha256_texto=%s, caracteres=%s WHERE id=%s",
                (guid, url, paginas, len(bytes_), sha, sha_texto, caracteres, achado[0]),
            )
        return achado[0]

    cursor.execute(
        "INSERT INTO edicoes (data_pub, caderno, caderno_slug, sequencia, guid,"
        " url_pdf, paginas, bytes, sha256, sha256_texto, caracteres)"
        " VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s)",
        (data, caderno.replace("-", " ").title(), caderno, sequencia,
         guid or f"sem-guid-{data}-{caderno}"[:36], url, paginas, len(bytes_),
         sha, sha_texto, caracteres),
    )
    return cursor.lastrowid


def _gravar_registros(
    cursor, registros: list[dict], pdf: Path | None, *, trava_guid_oficial: bool
) -> tuple[int, int, int]:
    """Grava uma edição na transação corrente; quem chama decide quando confirmar."""
    novos = atualizados = pulados = 0
    edicao_id = gravar_edicao(
        cursor, registros[0], pdf, trava_guid_oficial=trava_guid_oficial
    )

    for r in registros:
        if not r.get("id_ioerj"):
            pulados += 1
            continue

        cursor.execute(
            "SELECT id FROM atos WHERE edicao_id=%s AND id_ioerj=%s",
            (edicao_id, r["id_ioerj"]),
        )
        ja = cursor.fetchone()
        ident = ja[0] if ja else identificador_disponivel(cursor, r)

        campos = (
            edicao_id, r["id_ioerj"], r.get("tipo"), r.get("numero"),
            ano_de(r), r.get("data_ato"), r["data_pub"],
            r.get("orgao"), apelido(r.get("orgao")),
            r.get("unidade"), apelido(r.get("unidade")),
            1 if r.get("e_cti") else 0, r.get("confianca"),
            (r.get("porque_cti") or "")[:80] or None,
            r.get("entidade_sistema"), r.get("processo"),
            r.get("ementa"), 1 if r.get("ementa_inferida") else 0,
            r.get("cabecalho"), r.get("rotulo"), 1 if r.get("reconhecido") else 0,
            r.get("atos_no_texto") or 0,
            str(r.get("pagina") or "")[:8],
            r.get("documentos_ocultados") or 0,
        )

        if ja:
            cursor.execute(
                "UPDATE atos SET edicao_id=%s, id_ioerj=%s, tipo=%s, numero=%s,"
                " ano=%s, data_ato=%s, data_pub=%s, orgao=%s, orgao_slug=%s,"
                " unidade=%s, unidade_slug=%s,"
                " e_cti=%s, confianca=%s, porque_cti=%s, entidade_sistema=%s,"
                " processo=%s,"
                " ementa=%s, ementa_inferida=%s, cabecalho=%s, rotulo=%s, reconhecido=%s,"
                " atos_no_texto=%s, pagina=%s, documentos_ocultados=%s WHERE id=%s",
                campos + (ident,),
            )
            atualizados += 1
        else:
            cursor.execute(
                "INSERT INTO atos (edicao_id, id_ioerj, tipo, numero, ano,"
                " data_ato, data_pub, orgao, orgao_slug, unidade,"
                " unidade_slug, e_cti, confianca, porque_cti,"
                " entidade_sistema, processo, ementa,"
                " ementa_inferida, cabecalho, rotulo, reconhecido, atos_no_texto,"
                " pagina, documentos_ocultados, id)"
                " VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,"
                "%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s)",
                campos + (ident,),
            )
            novos += 1

        # O corpo mora à parte, e `REPLACE` resolve os dois casos: a
        # primeira carga e a recarga depois de a extração melhorar.
        cursor.execute(
            "REPLACE INTO ato_corpo (ato_id, texto) VALUES (%s, %s)",
            (ident, r.get("texto") or ""),
        )

        # A classificação é refeita a cada carga, então as linhas
        # automáticas saem e voltam. As conferidas por pessoa ficam:
        # recarregar o JSONL não pode apagar curadoria.
        for tabela, coluna, valores in (
            ("ato_natureza", "natureza", r.get("naturezas") or []),
            ("ato_ramo", "ramo", r.get("ramos") or []),
        ):
            cursor.execute(
                f"DELETE FROM {tabela} WHERE ato_id=%s AND origem='automatico'",
                (ident,),
            )
            for valor in valores:
                cursor.execute(
                    f"INSERT IGNORE INTO {tabela} (ato_id, {coluna})"
                    " VALUES (%s, %s)",
                    (ident, valor),
                )

    if edicao_id:
        cursor.execute(
            "UPDATE edicoes SET extraido_em = NOW() WHERE id = %s", (edicao_id,)
        )
    return novos, atualizados, pulados


def carregar(
    caminho: Path, pasta_pdf: Path | None, *, trava_guid_oficial: bool = False
) -> tuple[int, int, int]:
    registros = _ler_registros(caminho)
    if not registros:
        return 0, 0, 0

    pdf = _localizar_pdf(caminho, pasta_pdf)
    if trava_guid_oficial:
        _coletar_entradas_historicas([caminho], pasta_pdf)

    ligacao = ligar()
    try:
        with ligacao.cursor() as c:
            resultado = _gravar_registros(
                c, registros, pdf, trava_guid_oficial=trava_guid_oficial
            )
        ligacao.commit()
    except Exception:
        # Meia edição no banco é pior que nenhuma: quem consultasse veria um
        # Diário que existe pela metade, sem nada avisando.
        ligacao.rollback()
        raise
    finally:
        ligacao.close()
    return resultado


def carregar_historico(
    caminhos, pasta_pdf: Path | None
) -> list[tuple[int, int, int]]:
    """Valida e grava todos os JSONLs do dia na mesma transação, com um só commit."""
    caminhos = [Path(caminho) for caminho in caminhos]
    entradas = _coletar_entradas_historicas(caminhos, pasta_pdf)
    resultados: dict[Path, tuple[int, int, int]] = {}
    ligacao = ligar()
    try:
        with ligacao.cursor() as c:
            _conferir_contra_banco(c, entradas, trancar=True)
            for entrada in entradas:
                resultados[entrada["caminho"]] = _gravar_registros(
                    c, entrada["registros"], entrada["pdf"], trava_guid_oficial=True
                )
        ligacao.commit()
    except Exception:
        ligacao.rollback()
        raise
    finally:
        ligacao.close()
    return [resultados.get(caminho, (0, 0, 0)) for caminho in caminhos]


def autoteste() -> int:
    assert chave_do_pdf("B8EA790C-E3E3-4518-BD90-0E237E54B7CA") == \
        "B8EA790C-E3EP3-4518-BD90-0E237E54B7CA"

    assert apelido("Secretaria de Estado de Educação") == "secretaria-de-estado-de-educacao"
    assert apelido("Parte IB - (Tribunal de Contas)") == "parte-ib-tribunal-de-contas"
    assert apelido(None) is None
    assert apelido("") is None

    com = {"data_pub": "2026-09-22", "id_ioerj": "2765346",
           "tipo": "Decreto", "numero": "50.485"}
    assert identificador(com) == "2026-09-22-decreto-50-485-2765346", identificador(com)

    sem = {"data_pub": "2026-09-22", "id_ioerj": "2765353", "tipo": None, "numero": None}
    assert identificador(sem) == "2026-09-22-m2765353", identificador(sem)

    # Dois decretos de mesmo número no mesmo dia não podem colidir: o
    # identificador da origem no fim é o que garante isso.
    a = {"data_pub": "2026-09-22", "id_ioerj": "111", "tipo": "Decreto", "numero": "1"}
    b = {"data_pub": "2026-09-22", "id_ioerj": "222", "tipo": "Decreto", "numero": "1"}
    assert identificador(a) != identificador(b)

    # Se o IOERJ republicar a mesma matéria no mesmo dia em outro caderno, a
    # URL base coincide; o sufixo da edição resolve sem adulterar o Id da fonte.
    base = {"data_pub": "2026-09-22", "id_ioerj": "2623228", "tipo": "Edital",
            "numero": "1", "caderno": "parte-i", "sequencia": 1}
    outro = {**base, "caderno": "parte-ib", "sequencia": 2}
    assert identificador(base) == "2026-09-22-edital-1-2623228"
    assert identificador_com_edicao(outro).endswith("-parte-ib-2")

    assert len(identificador({"data_pub": "2026-09-22", "id_ioerj": "1",
                              "tipo": "Resolução " * 40, "numero": "1"})) <= 191

    assert ano_de({"data_ato": "2015-11-18", "data_pub": "2026-09-22"}) == 2015
    assert ano_de({"data_ato": None, "data_pub": "2026-09-22"}) == 2026
    assert ano_de({"data_ato": None, "data_pub": None}) is None

    print("autoteste: tudo certo")
    return 0


def main() -> int:
    p = argparse.ArgumentParser(
        description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter
    )
    p.add_argument("jsonl", nargs="*", type=Path)
    p.add_argument("--pdf", type=Path, default=None,
                   help="pasta dos PDFs, para preencher páginas e impressão digital")
    p.add_argument("--autoteste", action="store_true")
    p.add_argument(
        "--trava-guid-oficial", action="store_true",
        help="recarga histórica: exige GUID oficial igual ao já cadastrado para a mesma sequência e "
             "valida e grava o lote numa única transação; divergência, colisão ou ausência reverte tudo",
    )
    o = p.parse_args()

    if o.autoteste:
        return autoteste()
    if not o.jsonl:
        p.error("informe ao menos um .jsonl, ou --autoteste")

    if o.trava_guid_oficial:
        try:
            resultados = carregar_historico(o.jsonl, o.pdf)
        except Exception as e:
            print(
                f"carga histórica interrompida; transação do lote revertida: {e}",
                file=sys.stderr,
            )
            return 1
        total = 0
        for caminho, (novos, atualizados, pulados) in zip(o.jsonl, resultados):
            total += novos + atualizados
            extra = f", {pulados} sem identificador" if pulados else ""
            print(f"{caminho.name}: {novos} novo(s), {atualizados} atualizado(s){extra}")
        print(f"\n{len(o.jsonl)} de {len(o.jsonl)} arquivo(s), {total} matéria(s)")
        return 0

    falhas = []
    total = 0
    for caminho in o.jsonl:
        try:
            novos, atualizados, pulados = carregar(
                caminho, o.pdf
            )
        except Exception as e:
            print(f"{caminho.name}: FALHOU, {e}", file=sys.stderr)
            falhas.append((caminho.name, str(e)))
            continue
        total += novos + atualizados
        extra = f", {pulados} sem identificador" if pulados else ""
        print(f"{caminho.name}: {novos} novo(s), {atualizados} atualizado(s){extra}")

    # O resumo repete as falhas no fim, e por escrito.
    #
    # Com 214 arquivos, uma linha de erro no meio do log não é vista por
    # ninguém. Foi assim que a edição de 18/05/2026 ficou de fora, com suas 352
    # matérias, e o buraco só apareceu porque as contagens foram comparadas
    # depois. Quem carrega um acervo inteiro precisa ler uma linha, não 214.
    print(f"\n{len(o.jsonl) - len(falhas)} de {len(o.jsonl)} arquivo(s), "
          f"{total} matéria(s)")
    if falhas:
        print(f"\n{len(falhas)} ARQUIVO(S) NÃO ENTRARAM:", file=sys.stderr)
        for nome, erro in falhas:
            print(f"  {nome}: {erro}", file=sys.stderr)
        print("\nCada arquivo é uma transação: o que falhou não entrou pela"
              " metade.", file=sys.stderr)
    return 1 if falhas else 0


if __name__ == "__main__":
    raise SystemExit(main())
