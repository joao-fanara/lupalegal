"""CEIS e CNEP (CGU) — cadastros federais de empresas punidas, para cruzar com o resto do portal.

    python tools/doerj_ceis.py --cnpj 33.049.503/0001-00 19.024.253/0001-23
    python tools/doerj_ceis.py --arquivo dados/cnpjs-do-processo.txt --saida dados/ceis
    python tools/doerj_ceis.py --empresas-do-dossie          # lista embutida das 17 do SEI-260001/000580/2026

Fonte: API do Portal da Transparência (CGU), verificada em 30/11/2026.
    GET https://api.portaldatransparencia.gov.br/api-de-dados/ceis?codigoSancionado=<CNPJ>&pagina=N
    GET https://api.portaldatransparencia.gov.br/api-de-dados/cnep?codigoSancionado=<CNPJ>&pagina=N
Exige o cabeçalho `chave-api-dados`. A chave NÃO mora neste arquivo nem no repositório:
vem de CEIS_API_KEY no ambiente ou de um `.env` na raiz (que está no .gitignore).

200 NÃO É SUCESSO: só vale resposta JSON que seja lista. Chave inválida (401) e limite
de requisições (429, espera e tenta de novo) são tratados como falha, não como "sem sanção".
Ausência de registro aqui significa "não consta no CEIS/CNEP nesta data" — e só isso.
"""
from __future__ import annotations

import argparse
import json
import os
import re
import sys
import time
import urllib.error
import urllib.request
from pathlib import Path

API = "https://api.portaldatransparencia.gov.br/api-de-dados"
RAIZ = Path(__file__).resolve().parent.parent

# as 17 do processo SEI-260001/000580/2026 (14 do ofício + 3 de segundo nível com contrato)
EMPRESAS_DOSSIE = {
    "54.908.610/0001-17": "PACIFICO EMPREENDIMENTOS E PARTICIPACOES LTDA",
    "23.382.072/0001-46": "CAPRI EMPREENDIMENTOS E PARTICIPACOES LTDA",
    "49.412.575/0001-00": "DUAS MARIAS HOLDING PATRIMONIAL LTDA",
    "04.211.341/0001-67": "MEDSYSTEM MANUTENCAO E SERVICOS LTDA",
    "05.229.272/0001-81": "MEDLAGOS DISTRIBUIDORA DE MEDICAMENTOS E EQUIPAMENTOS LTDA",
    "51.099.199/0001-98": "BAL HARBOUR HOLDING PATRIMONIAL S.A.",
    "51.598.697/0001-85": "MEDPRO SERVICES S.A.",
    "55.747.793/0001-07": "GOLF ASSESSORIA E INVESTIMENTOS LTDA",
    "33.049.503/0001-00": "CONSTRUTORA METROPOLITANA S.A.",
    "55.077.020/0001-52": "J S HOLDING PATRIMONIAL LTDA",
    "30.090.605/0001-81": "ECO MUNDI SOLUCOES AMBIENTAIS LTDA",
    "19.024.253/0001-23": "SCALLE CONSTRUCOES REFORMAS E INSTALACOES LTDA",
    "03.638.457/0001-14": "ONIX SERVICOS LTDA",
    "18.776.916/0001-01": "LAND SERVICOS E ENGENHARIA LTDA",
    "28.890.663/0001-48": "PEDREIRA PRONTA ENTREGA LTDA",
    "44.735.855/0001-36": "MG BRASIL COMERCIO E SERVICOS LTDA",
    "34.999.378/0001-62": "ASPEN PARTICIPACOES LTDA",
}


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
    """Valida os dois dígitos verificadores do CNPJ."""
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


def ler_chave(ambiente: dict | None = None, raiz: Path | None = None) -> str:
    """Chave do CEIS: variável de ambiente tem precedência sobre o .env da raiz."""
    amb = os.environ if ambiente is None else ambiente
    chave = (amb.get("CEIS_API_KEY") or "").strip()
    if chave:
        return chave
    env = (raiz or RAIZ) / ".env"
    if env.is_file():
        for linha in env.read_text(encoding="utf-8").splitlines():
            linha = linha.strip()
            if not linha or linha.startswith("#") or "=" not in linha:
                continue
            nome, valor = linha.split("=", 1)
            if nome.strip() == "CEIS_API_KEY":
                return valor.strip().strip('"').strip("'")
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
def _get(url: str, chave: str, tentativas: int = 3, espera_429: int = 20):
    req = urllib.request.Request(url, headers={
        "chave-api-dados": chave, "Accept": "application/json",
        "User-Agent": "doerj-ceis/1.0 (+portal-normas-doerj)"})
    for t in range(tentativas):
        try:
            with urllib.request.urlopen(req, timeout=45) as r:
                dados = json.loads(r.read().decode("utf-8", errors="replace"))
            if not isinstance(dados, list):
                raise CeisErro(f"resposta não é lista: {type(dados).__name__}")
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


def consultar(cnpj: str, bases=("ceis", "cnep"), chave: str | None = None,
              pausa: float = 0.8) -> list[dict]:
    """Devolve os registros normalizados de um CNPJ nas bases pedidas."""
    if not cnpj_valido(cnpj):
        raise CeisErro(f"CNPJ inválido: {cnpj}")
    chave = chave or ler_chave()
    alvo = formata_cnpj(cnpj)
    saida = []
    for base in bases:
        pagina = 1
        while True:
            itens = _get(f"{API}/{base}?codigoSancionado={alvo}&pagina={pagina}", chave)
            saida.extend(normaliza(i, base, alvo) for i in itens)
            if len(itens) < 15 or pagina >= 40:
                break
            pagina += 1
            time.sleep(pausa)
        time.sleep(pausa)
    return saida


def main(argv=None) -> int:
    p = argparse.ArgumentParser(description="CEIS/CNEP (CGU): sanções federais por CNPJ.")
    p.add_argument("--cnpj", nargs="*", default=[], help="CNPJs a consultar")
    p.add_argument("--arquivo", help="arquivo com um CNPJ por linha")
    p.add_argument("--empresas-do-dossie", action="store_true", help="as 17 do SEI-260001/000580/2026")
    p.add_argument("--bases", default="ceis,cnep", help="ceis, cnep ou ambos (padrão)")
    p.add_argument("--saida", default="dados/ceis", help="pasta de saída (padrão dados/ceis)")
    p.add_argument("--pausa", type=float, default=0.8, help="segundos entre requisições")
    args = p.parse_args(argv)

    alvos: dict[str, str] = {}
    if args.empresas_do_dossie:
        alvos.update(EMPRESAS_DOSSIE)
    for c in args.cnpj:
        alvos[formata_cnpj(c)] = ""
    if args.arquivo:
        for linha in Path(args.arquivo).read_text(encoding="utf-8").splitlines():
            d = so_digitos(linha)
            if len(d) == 14:
                alvos[formata_cnpj(d)] = ""
    if not alvos:
        p.error("informe --cnpj, --arquivo ou --empresas-do-dossie")

    invalidos = [c for c in alvos if not cnpj_valido(c)]
    if invalidos:
        print("CNPJ inválido, fora da consulta: " + ", ".join(invalidos), file=sys.stderr)
        for c in invalidos:
            alvos.pop(c)

    bases = tuple(b.strip() for b in args.bases.split(",") if b.strip())
    chave = ler_chave()

    destino = RAIZ / args.saida
    destino.mkdir(parents=True, exist_ok=True)
    registros: list[dict] = []
    erros = 0
    for i, cnpj in enumerate(sorted(alvos), 1):
        try:
            achados = consultar(cnpj, bases=bases, chave=chave, pausa=args.pausa)
        except CeisErro as e:
            print(f"[{i}/{len(alvos)}] {cnpj} ERRO: {e}", file=sys.stderr)
            erros += 1
            continue
        marca = "com sanção" if achados else "nada consta"
        print(f"[{i}/{len(alvos)}] {cnpj} {marca}")
        for r in achados:
            print(f"      {r['base'].upper()} {r['inicio']} a {r['fim']} | {r['tipo']} | {r['orgao']} | {r['processo']}")
        registros.extend(achados)

    if erros == len(alvos):
        print("nenhuma consulta concluída: não trate como ausência de sanção", file=sys.stderr)
        return 2

    arq = destino / "sancionados.jsonl"
    with arq.open("w", encoding="utf-8") as fh:
        for r in registros:
            fh.write(json.dumps(r, ensure_ascii=False) + "\n")
    resumo = destino / "resumo.json"
    resumo.write_text(json.dumps({
        "data": time.strftime("%Y-%m-%d"),
        "consultados": len(alvos), "bases": list(bases),
        "com_sancao": sorted({r["cnpj_consultado"] for r in registros}),
        "registros": len(registros), "erros": erros,
    }, ensure_ascii=False, indent=1), encoding="utf-8")
    print(f"\n{len(alvos)} CNPJs · {len(registros)} sanções · {erros} erro(s)")
    print(f"gravado em {arq.relative_to(RAIZ)}")
    return 0 if erros == 0 else 1


if __name__ == "__main__":
    sys.exit(main())
