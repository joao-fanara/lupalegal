import hashlib,json
from pathlib import Path
raiz=Path(__file__).resolve().parents[2]
m=json.loads((raiz/'tests/contratacoes_v3_fixtures/MANIFESTO-T1-GATE.json').read_text())
assert __debug__
assert m['sha_candidato']=='2da2e8d9de1c6d2bc49856ddae168c8049c73d244f4133f40860dacf276c13b7'
assert len({x['path'] for x in m['files']})==len(m['files'])
for x in m['files']:
    p=(raiz/x['path']).resolve()
    assert p.is_relative_to(raiz)
    b=p.read_bytes()
    assert len(b)==x['bytes'] and hashlib.sha256(b).hexdigest()==x['sha256'],x['path']
print('Manifesto confirmado:',len(m['files']),'arquivos')
