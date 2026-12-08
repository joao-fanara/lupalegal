"""Gera app/dados/malha-rj.php: os 92 municípios do RJ para o mapa do painel (SVG servido pelo próprio site).

    python tools/gerar_malha_rj.py C:/projetos/mapa-cti-rj CAMINHO/municipios_ibge_rj.json

Fontes:
- contornos em SVG e projeção: app/Views/partes/malha-municipios.php do projeto mapa-cti-rj (malha simplificada do IBGE,
  gerada por tools/malha-para-svg.php de lá);
- ponto de rótulo de cada município (longitude, latitude): database/seed/02-municipios.sql do mesmo projeto;
- nome e região imediata: API de localidades do IBGE (servicodados.ibge.gov.br/api/v1/localidades/estados/33/municipios),
  baixada em 26/11/2026.
A região de governo do Estado (CEPERJ) não entra: nenhuma das fontes a traz, e ela não é inventada aqui.
Projeção (a mesma da malha): x = (lon - min_lon) * escala; y = (max_lat - lat) * escala * cos_lat.
"""
from __future__ import annotations

import json
import re
import sys
from pathlib import Path


def ler_malha(arquivo: Path) -> tuple[dict, dict[int, str]]:
    t = arquivo.read_text(encoding='utf-8')
    params = {k: float(re.search(rf"'{k}' => (-?[\d.]+)", t).group(1)) for k in ('largura', 'altura', 'min_lon', 'max_lat', 'escala', 'cos_lat')}
    caminhos = {int(c): p for c, p in re.findall(r"(\d{7}) => '([^']+)'", t)}
    return params, caminhos


def ler_rotulos(seed: Path) -> dict[int, tuple[float, float]]:
    t = seed.read_text(encoding='utf-8')
    return {int(c): (float(lon), float(lat)) for c, lon, lat in re.findall(r"\('(\d{7})', '(?:[^']|'')*', (-?[\d.]+), (-?[\d.]+),", t)}


def php(v) -> str:
    if isinstance(v, dict):
        return '[' + ', '.join(f'{php(k)} => {php(x)}' for k, x in v.items()) + ']'
    if isinstance(v, str):
        return "'" + v.replace('\\', '\\\\').replace("'", "\\'") + "'"
    return repr(v)


def main() -> int:
    projeto, ibge = Path(sys.argv[1]), Path(sys.argv[2])
    params, caminhos = ler_malha(projeto / 'app/Views/partes/malha-municipios.php')
    rotulos = ler_rotulos(projeto / 'database/seed/02-municipios.sql')
    municipios = {int(m['id']): m for m in json.loads(ibge.read_text(encoding='utf-8'))}
    assert len(caminhos) == len(rotulos) == len(municipios) == 92, (len(caminhos), len(rotulos), len(municipios))
    saida = {}
    for cod in sorted(municipios):
        lon, lat = rotulos[cod]
        x = round((lon - params['min_lon']) * params['escala'], 1)
        y = round((params['max_lat'] - lat) * params['escala'] * params['cos_lat'], 1)
        m = municipios[cod]
        saida[cod] = {'nome': m['nome'], 'regiao': m['regiao-imediata']['nome'], 'x': x, 'y': y, 'd': caminhos[cod]}
    destino = Path(__file__).resolve().parent.parent / 'app/dados/malha-rj.php'
    destino.parent.mkdir(exist_ok=True)
    destino.write_text("<?php\n// GERADO por tools/gerar_malha_rj.py (fontes no cabeçalho de lá). Não edite à mão.\nreturn "
                       + php({**params, 'municipios': saida}) + ";\n", encoding='utf-8')
    print(f'{len(saida)} municípios -> {destino}')
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
