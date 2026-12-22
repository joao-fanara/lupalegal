#!/usr/bin/env python3
"""Fotos datadas dos contratos do SIGA, para saber o que a fonte mostrava num dia (docs/indicios/siga-foto-datada.md).

    python3 tools/siga_foto.py guardar CONTRATOS.zip PASTA            # guarda a foto de um zip acabado de baixar
    python3 tools/siga_foto.py conferir PASTA AAAA-MM-DD              # qual foto vale naquele dia, com o hash conferido
    python3 tools/siga_foto.py comparar PASTA AAAA-MM-DD AAAA-MM-DD   # o que mudou entre duas fotos (só contagens)

EXPERIMENTO ISOLADO: não baixa nada, não usa banco e não está no cron. O SIGA reescreve o CONTRATOS.zip no lugar; sem foto, o passado não é
reproduzível. A foto não guarda nome do fornecedor nem objeto (texto livre pode trazer CPF); pessoa física já fica fora em `contratos()`.
"""
from __future__ import annotations

import csv
import gzip
import hashlib
import io
import json
import sys
from datetime import date, datetime, timezone
from pathlib import Path

try:
    from .doerj_siga import abrir, contratos, data
except ImportError:
    from doerj_siga import abrir, contratos, data

# Posição de cada coluna na tupla de doerj_siga.contratos().
COLUNAS = {'codigo': 0, 'processo_digitos': 3, 'unidade': 4, 'cnpj': 7, 'status': 8, 'data_contratacao': 9, 'vigencia_inicio': 10, 'vigencia_fim': 11,
           'valor_total': 12, 'valor_pago': 13, 'data_publicacao': 14, 'tipo_aquisicao': 15, 'emergencial': 16, 'regime': 17}
INDICE = 'indice.jsonl'


def _sha(b: bytes) -> str:
    return hashlib.sha256(b).hexdigest()


def indice(pasta: Path) -> list[dict]:
    arq = pasta / INDICE
    return [json.loads(l) for l in arq.read_text(encoding='utf-8').splitlines()] if arq.exists() else []


def guardar(zp: Path, pasta: Path, agora: datetime | None = None) -> dict:
    """Guarda a foto e acrescenta uma linha ao índice. Vale a hora da captura, não a `data_extracao` do arquivo, que é a fonte falando de si.
    Zip idêntico ao anterior não vira arquivo novo, mas ganha linha: prova que a fonte ainda mostrava aquilo."""
    agora = (agora or datetime.now(timezone.utc)).astimezone(timezone.utc)
    fotos = indice(pasta)
    if fotos and agora <= datetime.fromisoformat(fotos[-1]['capturado_em']):
        raise ValueError('captura não é posterior à última do índice: foto retroativa não prova nada')
    sha_zip = _sha(zp.read_bytes())
    if fotos and fotos[-1]['sha256_zip'] == sha_zip:
        foto = dict(fotos[-1], capturado_em=agora.isoformat())
    else:
        brutas = abrir(zp, 'CONTRATOS')                  # 200 não é sucesso: confere zip, cabeçalho e mínimo de linhas
        linhas = sorted(contratos(brutas))
        texto = io.StringIO()
        w = csv.writer(texto, lineterminator='\n')
        w.writerow(COLUNAS)
        w.writerows([l[i] for i in COLUNAS.values()] for l in linhas)
        corpo = gzip.compress(texto.getvalue().encode(), mtime=0)
        nome = f'contratos-{agora:%Y%m%dT%H%M%SZ}.csv.gz'
        pasta.mkdir(parents=True, exist_ok=True)
        with open(pasta / nome, 'xb') as f:              # 'x': nunca sobrescreve
            f.write(corpo)
        foto = {'capturado_em': agora.isoformat(), 'data_extracao': data(brutas[0].get('data_extracao')), 'sha256_zip': sha_zip,
                'arquivo': nome, 'sha256_foto': _sha(corpo), 'linhas': len(linhas)}
    with open(pasta / INDICE, 'a', encoding='utf-8') as f:
        f.write(json.dumps(foto, ensure_ascii=False) + '\n')
    return foto


def vigente(pasta: Path, corte: str) -> dict | None:
    """A última foto capturada até o fim do dia do corte (UTC). None = não se sabe o que a fonte mostrava: inconclusivo, nunca "sem sinal"."""
    date.fromisoformat(corte)
    antes = [f for f in indice(pasta) if f['capturado_em'][:10] <= corte]
    return antes[-1] if antes else None


def ler(pasta: Path, foto: dict) -> dict[str, dict]:
    corpo = (pasta / foto['arquivo']).read_bytes()
    if _sha(corpo) != foto['sha256_foto']:
        raise ValueError('foto alterada depois da captura: o hash não confere')
    return {l['codigo']: l for l in csv.DictReader(io.StringIO(gzip.decompress(corpo).decode()))}


def comparar(antes: dict[str, dict], depois: dict[str, dict], corte: str) -> dict:
    """O que o arquivo novo conta de diferente sobre contratos com data até o corte. Só contagens."""
    def ate(foto):
        return {k: l for k, l in foto.items() if l['data_contratacao'] and l['data_contratacao'] <= corte}
    a, d = ate(antes), ate(depois)
    comuns = a.keys() & d.keys()
    return {'antes': len(a), 'depois': len(d), 'entraram': len(d.keys() - a.keys()), 'sairam': len(a.keys() - d.keys()),
            'mudou': {c: sum(a[k][c] != d[k][c] for k in comuns) for c in COLUNAS if c != 'codigo'}}


def main(args: list[str]) -> int:
    if len(args) == 3 and args[0] == 'guardar':
        print(json.dumps(guardar(Path(args[1]), Path(args[2])), ensure_ascii=False, indent=2))
    elif (len(args), args[:1]) in ((3, ['conferir']), (4, ['comparar'])):
        pasta = Path(args[1])
        fotos = [vigente(pasta, c) for c in args[2:]]
        if None in fotos:
            sys.exit('sem foto até essa data: inconclusivo')
        lidas = [ler(pasta, f) for f in fotos]
        print(json.dumps(fotos[0] if len(lidas) == 1 else comparar(*lidas, args[2]), ensure_ascii=False, indent=2))
    else:
        sys.exit(__doc__)
    return 0


if __name__ == '__main__':
    raise SystemExit(main(sys.argv[1:]))
