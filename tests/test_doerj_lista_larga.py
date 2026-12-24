"""Lista de concurso: o nome fica inteiro e as notas ficam com a pessoa certa. Nomes e números fictícios."""
import contextlib
import io
import sys
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "tools"))
import doerj_extrair as X  # noqa: E402


def linhas(*pedacos):
    """Cada pedaço é (y, x0, x1, texto)."""
    return X.juntar_pela_linha([(y, x0, t, x1) for y, x0, x1, t in pedacos])


def notas(y, situacao="APROVADO"):
    return [(y, 254, 258, "7"), (y, 295, 299, "10"), (y, 326, 330, "8"), (y, 560, 600, situacao)]


class Pagina:
    """Página com fios desenhados: (x0, y0, x1, y1)."""
    def __init__(self, *fios):
        self.fios = fios

    def get_drawings(self):
        return [{"items": [("re", f)]} for f in self.fios]


TABELA = [(98, 60, 100, "GESTOR"), (98, 150, 180, "10"), (98, 230, 300, "R$ 9"), (98, 330, 340, "7"),
          (106, 62, 98, "TITULAR")]


def com_fios(pedacos, *fios):
    return X.juntar_pela_linha([(y, x0, t, x1) for y, x0, x1, t in pedacos], X.Fios(Pagina(*fios)))


def bloco(coluna, x0, y0, x1, y1, *pedacos):
    p = [(y, a, t, b) for y, a, b, t in pedacos]
    return (coluna, y0, y1, "\n".join(X.juntar_pela_linha(p)), False, x0, x1, p)


class ListaLargaTest(unittest.TestCase):
    def test_nome_em_duas_linhas_fica_inteiro_com_as_notas(self):
        assert linhas((98, 54, 89, "100000001"), (98, 97, 147, "ALFA BETA"), (106, 102, 140, "GAMA DELTA"),
                      *notas(98)) == ["100000001 ALFA BETA GAMA DELTA 7 10 8 APROVADO"]

    def test_nome_em_tres_linhas_e_hifen_de_quebra(self):
        assert linhas((98, 54, 150, "100000001 ALFA BE-"), (106, 95, 148, "TA GAMA DEL-"), (114, 110, 130, "TA"),
                      *notas(98)) == ["100000001 ALFA BETA GAMA DELTA 7 10 8 APROVADO"]

    def test_duas_pessoas_no_mesmo_bloco(self):
        assert linhas((98, 54, 150, "100000001 ALFA BETA"), (106, 102, 140, "GAMA"), *notas(98),
                      (115, 54, 150, "100000002 OMEGA PSI"), (123, 102, 140, "SIGMA"), *notas(115, "AUSENTE")) == [
            "100000001 ALFA BETA GAMA 7 10 8 APROVADO", "100000002 OMEGA PSI SIGMA 7 10 8 AUSENTE"]

    def test_pessoa_seguinte_sem_notas_no_bloco_nunca_e_continuacao(self):
        # As notas da segunda vieram em outro bloco. Colar a linha dela na de cima
        # daria à primeira o nome da segunda.
        assert linhas((98, 54, 150, "100000001 ALFA BETA"), *notas(98), (106.6, 54, 150, "100000002 OMEGA PSI")) == [
            "100000001 ALFA BETA 7 10 8 APROVADO", "100000002 OMEGA PSI"]

    def test_comeco_do_nome_de_baixo_nao_vai_para_a_pessoa_de_cima(self):
        # Células centradas na altura: "OMEGA" é o começo do nome da linha seguinte, que ainda não tem célula de nome.
        r = linhas((98, 54, 89, "100000001"), (98, 97, 147, "ALFA BETA"), *notas(98),
                   (106, 97, 147, "OMEGA"), (110, 54, 89, "100000002"), *notas(110), (114, 97, 147, "PSI"))
        assert r[0] == "100000001 ALFA BETA 7 10 8 APROVADO"

    def test_vao_dentro_do_nome(self):
        # A justificação partiu o nome em duas metades; a que tem hífen é a que continua.
        assert linhas((98, 430, 465, "100000001"), (98, 473, 509, "ALFA DA"), (98, 515, 558, "BETA GA-"),
                      (106, 473, 484, "MA"), (98, 571, 578, "70"), (98, 611, 613, "-")) == [
            "100000001 ALFA DA BETA GAMA 70 -"]

    def test_resto_do_nome_debaixo_das_duas_metades(self):
        for fim, junto in (("BETA GA-", "BETA GAMA DELTA"), ("BETA GAMA", "BETA GAMA MA DELTA")):
            assert linhas((182, 61, 96, "100000001"), (182, 105, 148, "ALFA DA"), (182, 155, 190, fim),
                          (182, 202, 210, "70"), (182, 243, 245, "-"), (190, 105, 180, "MA DELTA")) == [
                f"100000001 ALFA DA {junto} 70 -"]

    def test_resto_vai_depois_do_ultimo_pedaco_da_celula(self):
        # Lista com fios: o nome veio em dois pedaços, com vão largo, e o resto fica embaixo do primeiro.
        # Colado no que ele toca, o texto virava "ALFA MA BETA GA-", um nome que não existe.
        pedacos = [(98, 56, 91, "100000001"), (98, 101, 140, "ALFA"), (98, 153, 190, "BETA GA-"), (98, 202, 210, "70"),
                   (98, 240, 300, "APROVADO"), (106, 101, 112, "MA")]
        fios = [(x, 90, x + .5, 130) for x in (96, 196, 225)]
        assert com_fios(pedacos, *fios) == ["100000001 ALFA BETA GAMA 70 APROVADO"]

    def test_sem_fio_e_com_hifen_na_celula_ao_lado_nao_une(self):
        assert linhas((98, 56, 91, "100000001"), (98, 101, 140, "ALFA"), (98, 153, 190, "BETA GA-"), (98, 202, 210, "70"),
                      (98, 240, 300, "9"), (106, 101, 112, "MA"))[0] == "100000001 ALFA BETA GA- 70 9"

    def test_fio_faltando_entre_nome_e_cargo_nao_une(self):
        pedacos = [(98, 56, 91, "100000001"), (98, 101, 190, "ALFA BE-"), (98, 200, 260, "CARGO"), (98, 300, 310, "7"),
                   (106, 101, 112, "TA")]
        assert com_fios(pedacos, (96, 90, 96.5, 130), (280, 90, 280.5, 130)) == ["100000001 ALFA BE- CARGO 7", "TA"]

    def test_fios_ilegiveis_deixam_o_texto_como_hoje_e_nao_param_a_coleta(self):
        class Quebrada:
            def get_drawings(self):
                raise RuntimeError("desenho malformado")
        pedacos = [(98, 54, 150, "100000001 ALFA BETA"), *notas(98), (106, 102, 140, "GAMA")]
        with contextlib.redirect_stderr(io.StringIO()) as aviso:
            r = X.juntar_pela_linha([(y, a, t, b) for y, a, b, t in pedacos], X.Fios(Quebrada()))
        assert r == ["100000001 ALFA BETA 7 10 8 APROVADO", "GAMA"]
        assert "fios ilegíveis" in aviso.getvalue()

    def test_colunas_afastadas_sem_fio_entre_elas_nao_trocam_de_rotulo(self):
        # Quadro de valores de 2015: há fio na tabela, mas não entre estas três colunas. O resto do primeiro
        # rótulo ia parar no segundo.
        pedacos = [(214, 100, 180, "SALDO"), (214, 207, 273, "100,00"), (214, 298, 360, "TOTAL DO"), (214, 520, 540, "7"),
                   (220, 100, 170, "ANTERIOR:"), (220, 298, 367, "EXERCÍCIO:")]
        assert com_fios(pedacos, (400, 200, 400.5, 240)) == ["SALDO 100,00 TOTAL DO 7", "ANTERIOR: EXERCÍCIO:"]

    def test_nome_encostado_na_coluna_seguinte(self):
        assert linhas((98, 56, 91, "100000001"), (98, 101, 203, "ALFA DE BE-"), (98, 209, 279, "CARGO DE 1ª CLASSE"),
                      (106, 142, 162, "TA")) == ["100000001 ALFA DE BETA CARGO DE 1ª CLASSE"]

    def test_nome_e_lotacao_continuam_na_mesma_altura(self):
        assert linhas((476, 430, 461, "10000001"), (476, 470, 533, "ALFA BE-"), (476, 538, 629, "ESCOLA DE"),
                      (476, 651, 661, "9,5"), (484, 470, 479, "TA"), (484, 538, 610, "NITERÓI")) == [
            "10000001 ALFA BETA ESCOLA DE NITERÓI 9,5"]

    def test_paragrafo_justificado_nao_muda(self):
        # Vãos iguais: texto corrido, mesmo com números e última linha curta.
        p = [(10, 50, 60, "12"), (10, 70, 90, "de"), (10, 100, 120, "2026"), (10, 130, 150, "foi"), (17, 50, 66, "pago.")]
        assert linhas(*p) == ["12 de 2026 foi", "pago."]

    def test_id_da_materia_nunca_entra_na_celula(self):
        assert linhas((98, 54, 150, "100000001 ALFA"), *notas(98), (106, 100, 140, "Id: 1234567"))[-1] == "Id: 1234567"

    def test_processo_partido_guarda_o_hifen_entre_algarismos(self):
        assert X._colar("E-12/001-", "234/2026") == "E-12/001-234/2026"
        assert X._colar("11.222.333/0001-", "81") == "11.222.333/0001-81"

    def test_tabela_comum_so_une_com_fio_de_pe_e_sem_fio_deitado(self):
        de_pe, deitado = (120, 90, 121, 130), (50, 104.5, 340, 105)
        assert com_fios(TABELA, de_pe) == ["GESTOR TITULAR 10 R$ 9 7"]
        assert com_fios(TABELA, de_pe, deitado) == ["GESTOR 10 R$ 9 7", "TITULAR"]
        assert com_fios(TABELA) == ["GESTOR 10 R$ 9 7", "TITULAR"]

    def test_fio_deitado_tambem_vale_na_lista_de_inscricao(self):
        lista = [(98, 54, 150, "100000001 ALFA"), *[(y, a, b, t) for y, a, b, t in notas(98)], (106, 102, 140, "OMEGA")]
        assert com_fios(lista) == ["100000001 ALFA OMEGA 7 10 8 APROVADO"]
        assert com_fios(lista, (50, 104.5, 617, 105))[1] == "OMEGA"

    def blocos(self):
        nomes = bloco(0, 54, 98, 150, 131, (98, 54, 150, "100000001 ALFA"), *notas(98),
                      (107, 54, 150, "100000002 OMEGA PSI"), (115, 95, 148, "SIGMA"), (123, 100, 130, "TAU"))
        return nomes, bloco(1, 153, 107, 617, 114, *notas(107, "AUSENTE"))

    def test_notas_em_outro_bloco_voltam_para_a_pessoa(self):
        r = X.unir_vizinhos(list(self.blocos()), None)
        assert [b[2] for b in r] == ["100000001 ALFA 7 10 8 APROVADO\n100000002 OMEGA PSI SIGMA TAU 7 10 8 AUSENTE"]

    def test_so_une_bloco_vizinho_na_leitura(self):
        # Com outro bloco no meio, unir levaria texto de um ato para outro.
        nomes, dela = self.blocos()
        meio = bloco(0, 54, 140, 250, 147, (140, 54, 250, "Id: 1234567"))
        r = X.unir_vizinhos([nomes, meio, dela], None)
        assert [b[2] for b in r] == [nomes[3], meio[3], dela[3]]

    def test_notas_que_avancam_sobre_a_pessoa_seguinte_ficam_de_fora(self):
        nomes = bloco(0, 54, 98, 150, 122, (98, 54, 150, "100000001 ALFA"), (107, 54, 150, "100000002 OMEGA"))
        varias = bloco(1, 153, 98, 617, 122, *notas(98), *notas(107))
        assert len(X.unir_vizinhos([nomes, varias], None)) == 2



if __name__ == "__main__":
    unittest.main()
