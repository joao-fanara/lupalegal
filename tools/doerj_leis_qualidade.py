"""Relatório de qualidade estrutural do acervo de leis.

Ideia aproveitada do projeto Lean Brazilian Civil Code: em vez de confiar que o
texto e as relações estão coerentes, medir. Aqui as perguntas são de dados, não
de mérito da lei: o texto tem dispositivos reconhecidos? a relação aponta um
artigo que existe na própria lei? a lei está só por identificação?

    python tools/doerj_leis_qualidade.py
    python tools/doerj_leis_qualidade.py --saida app/dados/leis/qualidade.json

Não afirma vigência nem "defeito" da lei; aponta o que o portal não consegue
sustentar com o texto que tem.
"""

from __future__ import annotations

import argparse
import json
import re
from datetime import date
from pathlib import Path

RAIZ = Path(__file__).resolve().parents[1]
CATALOGO = RAIZ / "app" / "dados" / "leis"


def _artigo_do_rotulo(rotulo: str) -> str | None:
    m = re.match(r"Art\.?\s*(\d+)", rotulo.strip(), re.IGNORECASE)
    return m.group(1) if m else None


def analisar(raiz: Path | None = None) -> dict:
    raiz = raiz or CATALOGO
    dados = json.loads((raiz / "indice.json").read_text(encoding="utf-8"))
    meta = dados.get("meta", {})
    cache: dict[int, dict] = {}
    total_dispositivos = 0
    leis_com_texto = 0
    leis_com_dispositivo = 0
    texto_sem_dispositivo: list[dict] = []
    relacao_artigo_ausente: list[dict] = []
    relacao_fora_do_catalogo = 0
    for lei in dados["leis"]:
        ano = int(lei["ano"])
        if lei.get("texto_chars", 0) <= 0:
            continue
        leis_com_texto += 1
        if ano not in cache:
            arquivo = raiz / "texto" / f"{ano}.json"
            cache[ano] = json.loads(arquivo.read_text(encoding="utf-8")) if arquivo.is_file() else {}
        entrada = cache[ano].get(lei["id"]) or {}
        unidades = entrada.get("dispositivos") or []
        total_dispositivos += len(unidades)
        if unidades:
            leis_com_dispositivo += 1
        else:
            texto_sem_dispositivo.append({"id": lei["id"]})
        artigos = {
            _artigo_do_rotulo(u.get("rotulo", ""))
            for u in unidades if u.get("tipo") == "artigo"
        }
        for relacao in lei.get("relacoes") or []:
            origem = relacao.get("origem")
            if not origem or origem.get("artigo") in (None, "", "Ementa"):
                continue
            numero = _artigo_do_rotulo(origem["artigo"])
            if numero and numero not in artigos:
                relacao_artigo_ausente.append({
                    "id": lei["id"], "artigo": origem["artigo"],
                    "alvo": relacao.get("alvo"), "trecho": relacao.get("trecho"),
                })
            if (relacao.get("alvo") or {}).get("id") is None:
                relacao_fora_do_catalogo += 1
    return {
        "gerado_em": date.today().isoformat(),
        "observado_em": meta.get("gerado_em"),
        "total": meta.get("total"),
        "com_texto": meta.get("com_texto"),
        "leis_com_texto": leis_com_texto,
        "leis_com_dispositivo": leis_com_dispositivo,
        "total_dispositivos": total_dispositivos,
        "texto_sem_dispositivo": texto_sem_dispositivo,
        "relacoes_sem_artigo": relacao_artigo_ausente,
        "relacoes_fora_do_catalogo": relacao_fora_do_catalogo,
        "numero_repetido": meta.get("numero_repetido"),
    }


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__,
                                formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--saida", type=Path, default=CATALOGO / "qualidade.json")
    o = p.parse_args()
    r = analisar()
    o.saida.write_text(json.dumps(r, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(json.dumps({k: (len(v) if isinstance(v, list) else v) for k, v in r.items()},
                     ensure_ascii=False, indent=2))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
