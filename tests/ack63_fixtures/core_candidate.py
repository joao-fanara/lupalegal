"""Frozen code-only excerpt; non-operational fixture, injected dependencies only."""
from __future__ import annotations
import json, os, re
from pathlib import Path
from datetime import datetime, timezone
from contextlib import contextmanager

class FilaDeRetencao(ValueError):
    """Há ato retido e nenhum lugar seguro para anotá-lo: nada é gravado."""


def edicao_incompleta(registros: list[dict]) -> bool:
    """Id impresso sem texto também conta: liberar os vizinhos não traz de volta o ato que faltou."""
    return any(r.get("fronteira_incerta") or r.get("paginas_incertas_sem_ato") or r.get("ids_sem_texto")
               for r in registros)


def _exigir_fila(registros: list[dict], fila: Path | None) -> None:
    if fila is None and edicao_incompleta(registros):
        raise FilaDeRetencao("há ato retido ou página incerta; informe --fila para anotá-los")


def _exigir_fila_sem_pendencia(fila: Path | None) -> None:
    """Uma intenção pendente pode corresponder a todo o lote: não a sobrescrever."""
    if fila is None:
        return
    try:
        pendente = any(p.suffix == ".novo" for p in fila.iterdir())
    except FileNotFoundError:
        return  # primeira execução; outras falhas de acesso não liberam carga
    if pendente:
        raise FilaDeRetencao("há intenção .novo pendente; suspender cargas e reconciliar manualmente")


def _anotar_na_fila(fila: Path, registros: list[dict], anteriores: list[bool],
                    anotacoes: list[Path] | None = None) -> Path | None:
    """Escreve a situação da edição em `.novo`; quem confirma a transação a torna definitiva.

    Um arquivo por edição, sem texto, nome ou órgão. Só uma carga sem retenção
    fecha a fila, e o que estava retido continua escrito nela.
    """
    r = registros[0]
    nome = nome_da_edicao(r)
    destino = fila / f"{nome}.json"
    novo = destino.with_suffix(".novo")
    if os.path.lexists(novo):
        raise FilaDeRetencao("há intenção .novo pendente; reconciliar manualmente")
    em = datetime.now(timezone.utc).isoformat(timespec="seconds")
    if edicao_incompleta(registros):
        if not re.fullmatch(r"\d{4}-\d\d-\d\d-[a-z0-9-]+-\d+", nome):
            raise FilaDeRetencao(f"identidade de edição inválida para a fila: {nome!r}")
        retidos = [x for x in registros if x.get("fronteira_incerta")]
        conteudo = {
            "situacao": "aberta", "em": em, "data_pub": r["data_pub"], "caderno": r["caderno"],
            "sequencia": r.get("sequencia") or 1,
            "extrator": next((x["extrator"] for x in registros if x.get("extrator")), None),
            "retidos": [{
                "id_ioerj": x.get("id_ioerj"), "pagina": x.get("pagina"),
                "motivos": (x.get("retencao") or {}).get("motivos", []),
                "paginas_incertas": (x.get("retencao") or {}).get("paginas", []),
                "impressao": (x.get("retencao") or {}).get("impressao"), "decisao": x.get("decisao"),
                "versao_anterior_no_banco": anterior,
            } for x, anterior in zip(retidos, anteriores)],
            "paginas_sem_ato": sorted({p for x in registros for p in x.get("paginas_incertas_sem_ato", ())}),
            "ids_sem_texto": [i for x in registros for i in x.get("ids_sem_texto", ())],
        }
    else:
        # Uma intenção anterior nunca é tratada como estado definitivo.
        velho = destino if destino.is_file() else None
        if velho is None:
            return None
        conteudo = {**json.loads(velho.read_text(encoding="utf-8")), "situacao": "fechada", "em": em}
    fila.mkdir(mode=0o700, parents=True, exist_ok=True)
    # Nunca truncar a intenção de outra carga, mesmo se surgir após a checagem.
    fd = os.open(novo, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
    if anotacoes is not None:
        anotacoes.append(novo)  # só arquivos criados por esta transação
    with os.fdopen(fd, "w", encoding="utf-8") as f:
        json.dump(conteudo, f, ensure_ascii=False, indent=1)
        f.flush()
        os.fsync(f.fileno())
    return novo


@contextmanager
def _transacao():
    """Confirma banco antes de promover a fila; ACK incerto requer reconciliação.

    Rollback após tentativa de commit não prova que o commit não ocorreu.
    Sem ledger transacional, não há resolução automática de uma intenção incerta.
    """
    ligacao = ligar()
    anotacoes: list[Path] = []
    commit_tentado = False
    try:
        with ligacao.cursor() as c:
            yield c, anotacoes
        commit_tentado = True
        ligacao.commit()
    except BaseException:
        rollback_confirmado = False
        try:
            ligacao.rollback()
            rollback_confirmado = True
        except Exception:
            pass  # estado ainda incerto; preservar a intenção
        if not commit_tentado and rollback_confirmado:
            for novo in anotacoes:
                novo.unlink(missing_ok=True)
        raise
    finally:
        ligacao.close()
    for novo in anotacoes:
        os.replace(novo, novo.with_suffix(".json"))


def _gravar_registros(
    cursor, registros: list[dict], pdf: Path | None, *, trava_guid_oficial: bool,
    fila: Path | None = None, anotacoes: list[Path] | None = None,
) -> tuple[int, int, int, int]:
    """Grava uma edição na transação corrente; quem chama decide quando confirmar.

    Devolve (novos, atualizados, sem identificador, retidos).
    """
    novos = atualizados = pulados = retidos = 0
    marcados = sum(bool(r.get("fronteira_incerta")) for r in registros)
    registros = aplicar(registros, fila)
    edicao_id = gravar_edicao(
        cursor, registros[0], pdf, trava_guid_oficial=trava_guid_oficial
    )

    anteriores = []
    for r in registros:
        if r.get("fronteira_incerta"):
            # Fica como está no banco, ou fora dele, até alguém ler a página.
            retidos += 1
            cursor.execute(
                "SELECT id FROM atos WHERE edicao_id=%s AND id_ioerj=%s",
                (edicao_id, r.get("id_ioerj")),
            )
            anteriores.append(cursor.fetchone() is not None)
            continue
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
        # Com algo retido a edição volta a pendente, mesmo que uma carga anterior a tenha fechado.
        quando = "NULL" if edicao_incompleta(registros) else "NOW()"
        cursor.execute(
            f"UPDATE edicoes SET extraido_em = {quando} WHERE id = %s", (edicao_id,)
        )
    if marcados > retidos:
        print(f"  {marcados - retidos} ato(s) liberado(s) por revisão")
    if fila is not None:
        _anotar_na_fila(fila, registros, anteriores, anotacoes)
    return novos, atualizados, pulados, retidos


def carregar(
    caminho: Path, pasta_pdf: Path | None, *, trava_guid_oficial: bool = False, fila: Path | None = None
) -> tuple[int, int, int, int]:
    registros = _ler_registros(caminho)
    if not registros:
        return 0, 0, 0, 0
    _exigir_fila(registros, fila)
    _exigir_fila_sem_pendencia(fila)

    pdf = _localizar_pdf(caminho, pasta_pdf)
    if trava_guid_oficial:
        _coletar_entradas_historicas([caminho], pasta_pdf)

    with _transacao() as (c, anotacoes):
        return _gravar_registros(
            c, registros, pdf, trava_guid_oficial=trava_guid_oficial, fila=fila, anotacoes=anotacoes
        )


def carregar_historico(
    caminhos, pasta_pdf: Path | None, *, fila: Path | None = None
) -> list[tuple[int, int, int, int]]:
    """Valida e grava todos os JSONLs do dia na mesma transação, com um só commit."""
    caminhos = [Path(caminho) for caminho in caminhos]
    _exigir_fila_sem_pendencia(fila)
    entradas = _coletar_entradas_historicas(caminhos, pasta_pdf)
    for entrada in entradas:
        _exigir_fila(entrada["registros"], fila)
    resultados: dict[Path, tuple[int, int, int, int]] = {}
    with _transacao() as (c, anotacoes):
        _conferir_contra_banco(c, entradas, trancar=True)
        for entrada in entradas:
            resultados[entrada["caminho"]] = _gravar_registros(
                c, entrada["registros"], entrada["pdf"], trava_guid_oficial=True, fila=fila, anotacoes=anotacoes
            )
    return [resultados.get(caminho, (0, 0, 0, 0)) for caminho in caminhos]
