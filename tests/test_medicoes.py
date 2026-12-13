import io
import sys
import zipfile
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent.parent / 'tools'))
import medicoes  # noqa: E402


def test_capital_tira_profissionais_e_conta_por_fracao():
    r = medicoes.capital([('2062', 5_000, 2_000_000), ('2240', 5_000, 2_000_000), ('2062', 0, 2_000_000),
                          ('2062', 30_000, 2_000_000), ('2062', 5_000, 900_000), ('1015', 1, 9e9)])
    assert r['universo'] == 4 and r['capital_zero_ou_nulo'] == 1
    assert r['abaixo_de'] == {'0,1%': 0, '1,0%': 1, '10,0%': 2}


def test_faixas_de_desconto():
    assert [medicoes.faixa_desconto(100, h) for h in (120, 100, 99.5, 97, 80, 60, 40, 10)] == medicoes.FAIXAS_DESCONTO
    r = medicoes.desconto([(100, 100, 1), (100, 50, 0), (0, 10, 0), (None, 5, 0)])
    assert r['com_estimado_e_homologado'] == 2 and r['zero_em_registro_de_precos'] == 1


def test_participantes_e_ligados(tmp_path):
    z = tmp_path / 'e.zip'
    lic = 'ID Licitação;Modalidade;Data/hora da Publicação\n1;Pregão Eletrônico;01/02/2024 10:00:00\n'
    cab = 'ID_LIC; ID_ITEM; CNPJ; FORNECEDOR_VENCEDOR\n'
    part = cab + '1;10;11.111.111/0001-11;Sim\n1;10;22.222.222/0001-22;Não\n1;11;11.111.111/0001-11;Sim\n1;11;;Não\n'
    with zipfile.ZipFile(z, 'w') as f:
        f.writestr('LICITACOES.CSV', lic.encode('latin-1'))
        f.writestr('PARTICIPANTES.CSV', part.encode('latin-1'))
    r = medicoes.participantes(str(z), {frozenset(('11111111', '22222222')): {'socio'}})
    assert r['itens'] == 2 and r['propostas_sem_cnpj'] == 1
    assert r['concorrentes_ligados'] == {'licitacoes': 1, 'uma_ligada_venceu': 1, 'itens_por_tipo': {'socio': 1}}

def test_retroativo_aponta_o_php_e_o_destino_do_resultado(capsys):
    assert medicoes.main(['retroativo']) == 0
    saida = capsys.readouterr().out
    assert 'tools/teste_retroativo.php' in saida and 'docs/fluxos/medicoes/retroativo-' in saida
