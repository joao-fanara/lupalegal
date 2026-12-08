"""Rodada 3 do leitor de pessoal: padrões de erro medidos na 1b (2026-10-21), com texto fictício no mesmo layout.

Cada teste reproduz um erro real do sorteio de 300 decisões (nomes e IDs trocados por inventados).
"""

from unittest import TestCase, main

from tools.doerj_pessoal import candidatos


def materia(texto, orgao="Secretaria de Estado de Ciência, Tecnologia e Inovação", id_="1"):
    return {"id_ioerj": id_, "data_pub": "2026-10-13", "pagina": 2, "orgao": orgao, "texto": texto}


class Rodada3Test(TestCase):
    def um(self, texto, **kw):
        c = candidatos(materia(texto, **kw))
        self.assertEqual(len(c), 1, c)
        return c[0]

    # 1. O parser encurtava "Secretaria de Estado da Casa Civil" para "Casa Civil" (13 dos 17 erros de órgão).
    def test_casa_civil_sai_com_o_nome_completo(self):
        c = self.um("NOMEAR ANA TESTE SOUZA para exercer o cargo em comissão de Ajudante I, símbolo DAI-1, "
                    "da Secretaria de Estado da Casa Civil, em vaga resultante da transformação estabelecida pelo "
                    "Decreto nº 50.127, de 28 de janeiro de 2026. Processo nº SEI-150001/001068/2026.")
        self.assertEqual(c["orgao_cargo"], "Secretaria de Estado da Casa Civil")

    def test_casa_civil_com_unidade_de_lotacao_continua_sendo_a_secretaria(self):
        c = self.um("EXONERAR ELAINE TESTE PINTO, ID FUNCIONAL Nº 51536374/1, do cargo em comissão de Ajudante II, "
                    "símbolo DAI-2, do Arquivo Público do Estado do Rio de Janeiro, da Secretaria de Estado da Casa Civil. "
                    "Processo nº SEI-150001/004787/2026.")
        self.assertEqual(c["orgao_cargo"], "Secretaria de Estado da Casa Civil")

    # 2. "livre provimento de" não é parte do cargo (portarias da Fundação Saúde).
    def test_livre_provimento_nao_entra_no_cargo(self):
        n = self.um("PORTARIA FS/DE Nº 2402/2026 - NOMEIA CARLA TESTE GRACHE, para exercer, com validade a contar de 27/01/2026, "
                    "o cargo de livre provimento de Coordenador de Incorporação de Tecnologia, da Diretoria Técnico Assistencial, "
                    "da Fundação Saúde do Estado do Rio de Janeiro. Proc. nº SEI-080002/002200/2026",
                    orgao="Fundação Saúde do Estado do Rio de Janeiro")
        self.assertEqual(n["cargo"], "Coordenador de Incorporação de Tecnologia")
        e = self.um("PORTARIA FS/DE Nº 2415/2026 - EXONERA LUCIO TESTE COUTO, Id. Funcional n° 5143139-4, a contar de 24/02/2026, "
                    "do cargo de livre provimento de Assessor de Planejamento, com lotação no Hospital da Mulher, "
                    "da Fundação Saúde do Estado do Rio de Janeiro. Processo nº SEI-080002/004551/2026.")
        self.assertEqual(e["cargo"], "Assessor de Planejamento")

    # 3. Nome partido pelo layout de duas colunas: o sobrenome vem antes do rótulo, o começo do nome depois.
    def test_nome_partido_com_o_sobrenome_antes_do_rotulo(self):
        a = self.um("EXONERAR, a pedido e com validade a contar de 01 de março de 2026, REIS, ID FUNCIONAL Nº CHARLYE CORREA DOS "
                    "50003399/13, do cargo em comissão de Coordenador, símbolo DAS-8, da Coordenadoria de Licitações, "
                    "da Secretaria de Estado de Esporte e Lazer. Processo nº SEI-300001/001388/2026.")
        self.assertEqual((a["pessoa"], a["id_funcional"]), ("CHARLYE CORREA DOS REIS", "5000339913"))
        b = self.um("EXONERAR, a pedido, SERRANO, ID FUNCIONAL Nº RODRIGO CARVALHO 50077708/2, do cargo em comissão de "
                    "Coordenador, símbolo DAS-8, da Secretaria de Estado de Agricultura, Pecuária, Pesca, Abastecimento e "
                    "Desenvolvimento do Interior. Processo nº SEI-020001/005165/2026.")
        self.assertEqual((b["pessoa"], b["id_funcional"]), ("RODRIGO CARVALHO SERRANO", "500777082"))
        c = self.um("EXONERAR, com validade a contar de 21 de agosto de 2026, DORNELLES, ID FUNCIONAL Nº DANIEL ANTONIO DA SILVA "
                    "51122804/2, do cargo em comissão de Coordenador, símbolo DAS-7, da Secretaria de Estado de Fazenda.")
        self.assertEqual(c["pessoa"], "DANIEL ANTONIO DA SILVA DORNELLES")

    def test_nome_partido_com_o_verbo_no_meio_do_rotulo(self):
        t = ("Processo nº SEI-030002/002582/2026. SILVA, ID FUNCIONAL Nº NOMEAR ANDRE GOMES DA 50232690/1, para exercer o "
             "cargo em comissão de Coordenador de Plantão, símbolo DAI-4, do Departamento Geral de Ações Socioeducativas - DEGASE.")
        a = [x for x in candidatos(materia(t)) if x["tipo"] == "nomeacao"]
        self.assertEqual((a[0]["pessoa"], a[0]["id_funcional"]), ("ANDRE GOMES DA SILVA", "502326901"))
        t = ("Processo nº SEI-260001/000245/2026. SOUZA, ID FUNCIONAL EXONERAR DOUGLAS OLIVEIRA DE Nº 51577020/1, do cargo em "
             "comissão de Assistente, símbolo DAS-6, da Secretaria de Estado de Ciência, Tecnologia e Inovação.")
        e = [x for x in candidatos(materia(t)) if x["tipo"] == "exoneracao"]
        self.assertEqual((e[0]["pessoa"], e[0]["id_funcional"]), ("DOUGLAS OLIVEIRA DE SOUZA", "515770201"))

    def test_nome_inteiro_com_rotulo_normal_nao_e_mexido(self):
        c = self.um("EXONERAR MARIA TESTE SOUZA, ID FUNCIONAL Nº 51577020/1, do cargo em comissão de Assistente, símbolo DAS-6, "
                    "da Secretaria de Estado de Fazenda.")
        self.assertEqual((c["pessoa"], c["id_funcional"]), ("MARIA TESTE SOUZA", "515770201"))

    # 4. Símbolo com S maiúsculo, "D.G." / "D.G", e hifenização do PDF.
    def test_simbolo_nas_grafias_do_diario(self):
        base = ("NOMEIA, com validade a contar de 09 de março de 2026, ANA TESTE ROSA, para exercer o cargo em comissão de %s, "
                "na Gerência X, da Procuradoria Geral do Estado.")
        for grafia, esperado in [("Assistente II, Símbolo DAI-6", "DAI-6"), ("Assessor-Chefe, Símbolo D.G.", "D.G."),
                                 ("Assessor-Chefe, Símbolo D.G", "D.G"), ("Subsecretário de Estado, sím´- bolo SS", "SS"),
                                 ("Assistente, símbolo DAS6", "DAS6")]:
            self.assertEqual(self.um(base % grafia)["simbolo"], esperado, grafia)

    # 5. "Id. 5173305-6" sem a palavra Funcional; mas o Id editorial da matéria, longe do nome, não é ID de pessoa.
    def test_id_sem_funcional_junto_ao_nome(self):
        c = self.um("EXONERA, com validade a contar da data de publicação, RENAN TESTE MENDES, Id. 5173305-6, do cargo em comissão "
                    "de Ajudante I, Símbolo DAI-1, da Assessoria Técnica, da Fundação Departamento de Estradas de Rodagem do "
                    "Estado do Rio de Janeiro - DER/RJ. Processo nº SEI-330002/018653/2026.")
        self.assertEqual((c["id_funcional"], c["simbolo"]), ("51733056", "DAI-1"))

    def test_id_editorial_da_materia_longe_do_nome_nao_vira_id_de_pessoa(self):
        c = self.um("NOMEAR ANA TESTE SOUZA para exercer o cargo de Ajudante, da Secretaria de Estado de Fazenda. "
                    "Processo nº SEI-040006/001/2026, publicado no Diário Oficial do Estado do Rio de Janeiro, N.º 038 - Parte I, "
                    "Pág. 35, ID 2717737.")
        self.assertIsNone(c["id_funcional"])

    # 6. Portaria da UERJ: o cargo é o do próprio servidor, e não o da portaria seguinte.
    def test_portaria_uerj_nao_pega_cargo_da_portaria_seguinte(self):
        t = ("PORTARIA UERJ/SGP SEI Nº 162/2026 - EXONERA, a pedido, ANA TESTE FAUSTO, matr. nº 36667-4, ID funcional 44418442, "
             "vínculo 01, Técnico Universitário II/Técnico Em TI, lotado no IPRJ/IPRJ, do Quadro de Servidores da Fundação "
             "Universidade do Estado do Rio de Janeiro, a contar de 13/02/2026. Processo nº SEI260006/065138/2025. "
             "PORTARIA UERJ/SGP SEI Nº 163/2026 - EXONERA, a pedido, MARIANA TESTE LOPES, matr. nº 36668-5, ID funcional 44418443, "
             "vínculo 01, Docente - Professor Adjunto, lotado na FCE/DAQ, do Quadro de Servidores da Fundação Universidade do "
             "Estado do Rio de Janeiro, a contar de 13/02/2026. PORTARIA UERJ/SGP SEI Nº 164/2026 - DECLARA vago o cargo de "
             "Docente - Professor Adjunto, lotado na FCE/DAQ, da Fundação Universidade do Estado do Rio de Janeiro.")
        a, b = candidatos(materia(t))
        self.assertEqual(a["cargo"], "Técnico Universitário II/Técnico Em TI")
        self.assertEqual(b["cargo"], "Docente - Professor Adjunto")

    # 7. Instituto de Segurança Pública é o ente; o Colégio da PM é unidade da Secretaria.
    def test_orgao_e_o_ente_e_nao_a_unidade(self):
        a = self.um("EXONERA, ANDRE TESTE ANDRADE, ID Funcional nº 5106155-4, com validade a contar de 15 de abril de 2026, do cargo em "
                    "comissão de Assessor-Chefe, símbolo VP-2, do Instituto de Segurança Pública, da Secretaria de Estado de "
                    "Segurança Pública. Processo SEI-090002/000166/2026.")
        self.assertEqual(a["orgao_cargo"], "Instituto de Segurança Pública")
        b = self.um("EXONERA, com validade a contar de 22 de junho de 2026 - TEN CEL PM RG [documento omitido] - NADIA TESTE CONCEICAO - "
                    "Id. Funcional nº 24482374, do cargo em comissão de Comandante, símbolo DAS-6, do Colégio da Polícia Militar de "
                    "Duque de Caxias (III CPM/ERJ), da Diretoria-Geral de Educação e Cultura, da Subsecretaria de Gestão "
                    "Administrativa, da Subsecretaria Geral de Polícia Militar, da Secretaria de Estado de Polícia Militar.")
        self.assertEqual(b["orgao_cargo"], "Secretaria de Estado de Polícia Militar")

    # 8. Hifenização do PDF dentro do nome do órgão.
    def test_hifenizacao_no_nome_do_orgao(self):
        c = self.um("NOMEAR MARCOS TESTE MELLO para exercer o cargo em comissão de Ajudante I, símbolo DAI-1, da Subsecretaria de "
                    "Políticas Habitacionais Especializadas, da Secretaria de Estado de Habitação de Inte-- resse Social, em vaga "
                    "resultante da transformação estabelecida pelo Decreto nº 50.151.")
        self.assertEqual(c["orgao_cargo"], "Secretaria de Estado de Habitação de Interesse Social")


    # 9. "ID nº 51147041" (portarias da UERJ) é o ID da pessoa; o da portaria seguinte não.
    def test_id_com_numero_e_cortado_na_portaria_seguinte(self):
        t = ("PORTARIA Nº 444/2026 - NOMEIA CINTIA TESTE SANTOS, matr. nº 36.971-0, ID nº 51147041, Técnico Universitário II / "
             "Assistente Administrativo, do cargo em comissão de Assessor II, símbolo CC-09, a contar de 30/03/2026. Processo nº "
             "SEI260006/014795/2026. PORTARIA Nº 445/2026 - PROGRIDE, a contar de 20/02/2026, RONALD TESTE GUARDIA, matr. nº "
             "37.000-1, ID nº 43637736, Professor Adjunto.")
        c = candidatos(materia(t))
        self.assertEqual((c[0]["pessoa"], c[0]["id_funcional"], c[0]["simbolo"]), ("CINTIA TESTE SANTOS", "51147041", "CC-09"))

    def test_orgao_nao_leva_nota_de_omissao_do_diario(self):
        c = self.um("NOMEIA ANA TESTE SOUZA, Id. Funcional nº 5106155-4, para exercer o cargo em comissão de Assessor, símbolo DAS-8, "
                    "do Instituto de Segurança Pública *Omitido no D.O. de 01/04/2026. Processo nº SEI-090002/000166/2026.")
        self.assertEqual(c["orgao_cargo"], "Instituto de Segurança Pública")

    # 10. A mesma pessoa (mesmo ID) aparece em outros atos com o nome limpo: a ordem partida pelo layout se corrige por ele.
    def test_ordem_do_nome_se_corrige_pelo_mesmo_id(self):
        from tools.doerj_pessoal import unificar_nomes_por_id
        mk = lambda nome, ident: {"pessoa": nome, "id_funcional": ident}
        lista = [mk("JESUS PINTO RAMON DE SOUSA", "500483414"), mk("RAMON JESUS PINTO DE SOUSA", "500483414"),
                 mk("RAMON JESUS PINTO DE SOUSA", "500483414"), mk("ANA TESTE SOUZA", "111111"), mk(None, None)]
        unificar_nomes_por_id(lista)
        self.assertEqual([x["pessoa"] for x in lista], ["RAMON JESUS PINTO DE SOUSA"] * 3 + ["ANA TESTE SOUZA", None])
        # nomes diferentes (não só a ordem) nunca são trocados
        outra = [mk("MARIA TESTE LIMA", "222"), mk("MARIA OUTRA SOUZA", "222"), mk("MARIA OUTRA SOUZA", "222")]
        unificar_nomes_por_id(outra)
        self.assertEqual(outra[0]["pessoa"], "MARIA TESTE LIMA")


if __name__ == "__main__":
    main()
