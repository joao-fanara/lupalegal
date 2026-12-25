"""CEIS e CNEP (CGU) — cadastros federais de empresas punidas, para cruzar com o resto do portal.

    python tools/doerj_ceis.py --cnpj 90.000.009/0001-95 90.000.012/0001-09
    python tools/doerj_ceis.py --arquivo dados/cnpjs-do-processo.txt --saida dados/ceis

Fonte: API do Portal da Transparência (CGU), verificada em 30/11/2026.
    GET https://api.portaldatransparencia.gov.br/api-de-dados/ceis?codigoSancionado=<CNPJ>&pagina=N
    GET https://api.portaldatransparencia.gov.br/api-de-dados/cnep?codigoSancionado=<CNPJ>&pagina=N
Exige o cabeçalho `chave-api-dados`. A chave NÃO mora neste arquivo nem no repositório:
vem de CEIS_API_KEY no ambiente ou de um `.env` na raiz (que está no .gitignore).

200 NÃO É SUCESSO: só vale resposta JSON que seja lista. Chave inválida (401) e limite
de requisições (429, espera e tenta de novo) são tratados como falha, não como "sem sanção".
Ausência só é informada para CNPJ e bases integralmente consultados, nesta data.
Falha parcial retém o par anterior; não interpretar como resultado novo.
"""
from __future__ import annotations

import argparse
import hashlib
import json
import math
import os
import re
import sys
import tempfile
import time
import urllib.error
import urllib.request
from pathlib import Path
from datetime import datetime, timezone

API = "https://api.portaldatransparencia.gov.br/api-de-dados"
RAIZ = Path(__file__).resolve().parent.parent

class CeisErro(RuntimeError):
    """Falha de acesso ou de formato. Nunca deve ser lida como 'sem sanção'."""


# ------------------------------------------------------------------ utilidades
def so_digitos(doc: str) -> str:
    return re.sub(r"\D", "", doc or "")


def formata_cnpj(doc: str) -> str:
    d = so_digitos(doc)
    if len(d) != 14:
        return doc
    return f"{d[:2]}.{d[2:5]}.{d[5:8]}/{d[8:12]}-{d[12:]}"


def cnpj_valido(doc: str) -> bool:
    """Aceita só 14 algarismos ASCII ou máscara canônica, com DVs válidos."""
    if not isinstance(doc, str) or not re.fullmatch(
            r"(?:[0-9]{14}|[0-9]{2}\.[0-9]{3}\.[0-9]{3}/[0-9]{4}-[0-9]{2})", doc):
        return False
    d = so_digitos(doc)
    if len(d) != 14 or len(set(d)) == 1:
        return False
    for tam, pesos in ((12, [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]),
                       (13, [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2])):
        soma = sum(int(d[i]) * pesos[i] for i in range(tam))
        dv = 0 if soma % 11 < 2 else 11 - soma % 11
        if dv != int(d[tam]):
            return False
    return True


def _causa_leitura(erro):
    # Informa a causa sem reproduzir conteúdo do arquivo ou bytes da chave.
    if isinstance(erro, UnicodeError):
        return f"{type(erro).__name__}: codificação UTF-8 inválida"
    if isinstance(erro, OSError):
        return f"{type(erro).__name__}: {erro.strerror or 'falha de acesso'}"
    return f"{type(erro).__name__}: caminho inválido"


def ler_chave(ambiente: dict | None = None, raiz: Path | None = None) -> str:
    """Chave do CEIS: variável de ambiente tem precedência sobre o .env da raiz."""
    amb = os.environ if ambiente is None else ambiente
    chave = (amb.get("CEIS_API_KEY") or "").strip()
    if chave:
        return chave
    env = (raiz or RAIZ) / ".env"
    try:
        linhas = env.read_text(encoding="utf-8").splitlines()
    except FileNotFoundError as e:
        raise CeisErro("CEIS_API_KEY ausente e arquivo .env não encontrado") from e
    except (OSError, ValueError) as e:
        raise CeisErro("não foi possível ler .env: " + _causa_leitura(e)) from e
    for linha in linhas:
        linha = linha.strip()
        if not linha or linha.startswith("#") or "=" not in linha:
            continue
        nome, valor = linha.split("=", 1)
        if nome.strip() == "CEIS_API_KEY":
            chave = valor.strip().strip('"').strip("'").strip()
            if chave:
                return chave
            raise CeisErro("CEIS_API_KEY vazia no arquivo .env")
    raise CeisErro("CEIS_API_KEY ausente: defina no ambiente ou no .env da raiz "
                   "(o .env está no .gitignore).")


def normaliza(registro: dict, base: str, cnpj: str) -> dict:
    """Achata um registro da API em algo estável para cruzar com outras bases."""
    sanc = registro.get("sancionado") or {}
    tipo = registro.get("tipoSancao") or {}
    orgao = registro.get("orgaoSancionador") or {}
    return {
        "base": base,
        "cnpj_consultado": formata_cnpj(cnpj),
        "nome_sancionado": sanc.get("nome") if isinstance(sanc, dict) else None,
        "cnpj_sancionado": (sanc.get("codigoFormatado") if isinstance(sanc, dict) else None),
        "tipo": tipo.get("descricaoResumida") if isinstance(tipo, dict) else tipo,
        "orgao": orgao.get("nome") if isinstance(orgao, dict) else orgao,
        "processo": registro.get("numeroProcesso"),
        "inicio": registro.get("dataInicioSancao"),
        "fim": registro.get("dataFimSancao"),
        "publicacao": registro.get("dataPublicacaoSancao"),
        "transito_julgado": registro.get("dataTransitouEmJulgado"),
        "fundamento": registro.get("descricaoFundamentacaoLegal"),
        "motivo": registro.get("motivo"),
    }


# ------------------------------------------------------------------ consulta
def _objeto_sem_chaves_duplicadas(pares):
    objeto = {}
    for chave, valor in pares:
        if chave in objeto:
            raise ValueError("chave JSON duplicada")
        objeto[chave] = valor
    return objeto


def _get(url: str, chave: str, tentativas: int = 3, espera_429: int = 20):
    req = urllib.request.Request(url, headers={
        "chave-api-dados": chave, "Accept": "application/json",
        "User-Agent": "doerj-ceis/1.0 (+portal-normas-doerj)"})
    for t in range(tentativas):
        try:
            with urllib.request.urlopen(req, timeout=45) as r:
                try:
                    dados = json.loads(r.read().decode("utf-8", errors="strict"),
                                       object_pairs_hook=_objeto_sem_chaves_duplicadas)
                    # Unicode inválido pode chegar como escape JSON, mesmo com UTF-8 válido.
                    json.dumps(dados, ensure_ascii=False, allow_nan=False).encode("utf-8")
                except (ValueError, UnicodeError, RecursionError) as e:
                    raise CeisErro("resposta inválida ou malformada") from e
            if not isinstance(dados, list):
                raise CeisErro(f"resposta não é lista: {type(dados).__name__}")
            if len(dados) > 15 or not all(isinstance(i, dict) for i in dados):
                raise CeisErro("página com registros inválidos")
            return dados
        except urllib.error.HTTPError as e:
            if e.code == 429:
                time.sleep(espera_429 * (t + 1))
                continue
            if e.code in (401, 403):
                raise CeisErro(f"chave recusada (HTTP {e.code})") from e
            raise CeisErro(f"HTTP {e.code} em {url}") from e
        except urllib.error.URLError as e:
            if t == tentativas - 1:
                raise CeisErro(f"falha de rede: {e.reason}") from e
            time.sleep(3)
    raise CeisErro(f"429 persistente em {url}")


def bases_validas(bases):
    return bool(bases) and len(bases) == len(set(bases)) and all(b in ("ceis", "cnep") for b in bases)


def consultar(cnpj: str, bases=("ceis", "cnep"), chave: str | None = None,
              pausa: float = 0.8) -> list[dict]:
    """Devolve os registros normalizados de um CNPJ nas bases pedidas."""
    if not cnpj_valido(cnpj):
        raise CeisErro(f"CNPJ inválido: {cnpj}")
    if not bases_validas(bases):
        raise CeisErro("bases ausentes, repetidas ou desconhecidas")
    if not math.isfinite(pausa) or pausa < 0:
        raise CeisErro("pausa deve ser finita e não negativa")
    chave = chave or ler_chave()
    alvo = formata_cnpj(cnpj)
    saida = []
    for base in bases:
        pagina = 1
        while True:
            itens = _get(f"{API}/{base}?codigoSancionado={alvo}&pagina={pagina}", chave)
            for i in itens:
                sanc = i.get("sancionado") if isinstance(i, dict) else None
                encontrado = sanc.get("codigoFormatado") if isinstance(sanc, dict) else None
                if (not isinstance(encontrado, str) or not cnpj_valido(encontrado)
                        or so_digitos(encontrado) != so_digitos(alvo)):
                    raise CeisErro("identidade de registro ausente ou divergente")
                saida.append(normaliza(i, base, alvo))
            if len(itens) < 15:
                break
            if pagina >= 40:
                raise CeisErro(f"consulta incompleta: limite de páginas atingido em {base}")
            pagina += 1
            time.sleep(pausa)
        time.sleep(pausa)
    return saida


def main(argv=None) -> int:
    p = argparse.ArgumentParser(description="CEIS/CNEP (CGU): sanções federais por CNPJ.")
    p.add_argument("--cnpj", nargs="*", default=[], help="CNPJs a consultar")
    p.add_argument("--arquivo", help="arquivo com um CNPJ por linha")
    p.add_argument("--bases", default="ceis,cnep", help="ceis, cnep ou ambos (padrão)")
    p.add_argument("--saida", default="dados/ceis", help="pasta de saída (padrão dados/ceis)")
    p.add_argument("--pausa", type=float, default=0.8, help="segundos entre requisições")
    args = p.parse_args(argv)

    bases = tuple(b.strip() for b in args.bases.split(","))
    if not bases_validas(bases):
        p.error("informe bases únicas: ceis, cnep ou ambas")
    if not math.isfinite(args.pausa) or args.pausa < 0:
        print("Pausa deve ser finita e não negativa; saída anterior mantida.", file=sys.stderr)
        return 2
    entradas = list(args.cnpj)
    if args.arquivo:
        try:
            entradas.extend(linha for linha in Path(args.arquivo).read_text(encoding="utf-8").splitlines()
                            if linha.strip())
        except (OSError, ValueError) as e:
            print("Não foi possível ler arquivo de CNPJs: " + _causa_leitura(e)
                  + "; saída anterior mantida.", file=sys.stderr)
            return 2
    if not entradas:
        p.error("informe --cnpj ou --arquivo")
    if any(not cnpj_valido(c) for c in entradas):
        print("CNPJ inválido; lote não consultado, saída anterior mantida.", file=sys.stderr)
        return 2
    alvos = sorted({formata_cnpj(c) for c in entradas})
    try:
        chave = ler_chave()
    except CeisErro as e:
        print(str(e) + "; saída anterior mantida.", file=sys.stderr)
        return 2
    except (OSError, ValueError) as e:
        print("Não foi possível ler credencial: " + _causa_leitura(e)
              + "; saída anterior mantida.", file=sys.stderr)
        return 2
    registros, sem_registro, completos = [], [], []
    erros = 0
    for i, cnpj in enumerate(alvos, 1):
        try:
            achados = consultar(cnpj, bases=bases, chave=chave, pausa=args.pausa)
        except CeisErro as e:
            print(f"[{i}/{len(alvos)}] {cnpj} INCONCLUSIVO: {e}", file=sys.stderr)
            erros += 1
            continue
        if not achados:
            sem_registro.append(cnpj)
        completos.append((cnpj, achados))
        registros.extend(achados)
    if erros:
        print("LOTE INCONCLUSIVO: saída anterior mantida, não é resultado desta rodada.",
              file=sys.stderr)
        return 2 if erros == len(alvos) else 1

    destino = RAIZ / args.saida
    arq, resumo = destino / "sancionados.jsonl", destino / "resumo.json"
    payload = "".join(json.dumps(r, ensure_ascii=False) + "\n" for r in registros).encode("utf-8")
    meta = {
        "data": time.strftime("%Y-%m-%d"),
        "consulta_em": datetime.now(timezone.utc).isoformat(),
        "consultados": len(alvos), "bases": list(bases), "alvos": alvos,
        "completo": True, "sem_registro_nas_bases_consultadas": sorted(sem_registro),
        "com_sancao": sorted({r["cnpj_consultado"] for r in registros}),
        "registros": len(registros), "erros": 0,
        "sancionados_sha256": hashlib.sha256(payload).hexdigest(),
    }
    try:
        destino.mkdir(parents=True, exist_ok=True)
        # Escreve cada arquivo em temporário do mesmo filesystem; resumo é o
        # marcador final. Leitor futuro deve validar SHA e recorte; não usar
        # duas gerações misturadas se o processo cair entre as substituições.
        # Exclui dois escritores cooperativos. Lock órfão após interrupção
        # exige inspeção humana; jamais o removemos automaticamente.
        trava = destino / ".publicando-ceis"
        trava.mkdir()
        try:
            with tempfile.TemporaryDirectory(prefix=".ceis-", dir=destino) as tmp:
                t = Path(tmp)
                novo, novo_resumo, anterior = t / "novo", t / "resumo", t / "anterior"
                novo.write_bytes(payload)
                novo_resumo.write_text(json.dumps(meta, ensure_ascii=False, indent=1), encoding="utf-8")
                tinha_arq = arq.exists()
                if tinha_arq:
                    anterior.write_bytes(arq.read_bytes())
                os.replace(novo, arq)
                try:
                    os.replace(novo_resumo, resumo)
                except OSError:
                    if tinha_arq:
                        os.replace(anterior, arq)
                    else:
                        arq.unlink()
                    raise
        finally:
            trava.rmdir()

    except OSError:
        print("Falha de saída: não usar o par sem validar resumo e SHA-256; lote não confirmado.",
              file=sys.stderr)
        return 2
    for i, (cnpj, achados) in enumerate(completos, 1):
        marca = "com registro" if achados else "sem registro nas bases consultadas nesta data"
        print(f"[{i}/{len(alvos)}] {cnpj} {marca}")
        for r in achados:
            print(f"      {r['base'].upper()} {r['inicio']} a {r['fim']} | {r['tipo']} | {r['orgao']} | {r['processo']}")
    print(f"\n{len(alvos)} CNPJs · {len(registros)} registros · lote completo")
    print(f"gravado em {arq}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
