"""Regressões do leitor de pessoal. Só pessoas e IDs fictícios."""

from unittest import TestCase, main

from tools.doerj_pessoal import candidatos


def materia(texto, orgao="Secretaria de Estado de Ciência, Tecnologia e Inovação", id_="1"):
    return {"id_ioerj": id_, "data_pub": "2026-10-13", "pagina": 2, "orgao": orgao, "texto": texto}


class PessoalTest(TestCase):
    def test_materia_mista_nao_atribui_exoneracao_a_outro_orgao(self):
        t = ("RESOLVE: NOMEAR MARIA TESTE SILVA para exercer o cargo em comissão de Assistente, "
             "símbolo DAI-5, da Secretaria de Estado de Ciência e Tecnologia. "
             "EXONERAR JOAO FICTICIO LIMA do cargo em comissão de Chefe, símbolo DAS-6, "
             "da Secretaria de Estado de Fazenda.")
        c = candidatos(materia(t))
        self.assertEqual([x["tipo"] for x in c], ["nomeacao", "exoneracao"])
        self.assertIn("Ciência e Tecnologia", c[0]["orgao_cargo"])
        self.assertIn("Fazenda", c[1]["orgao_cargo"])
        self.assertEqual(c[0]["simbolo"], "DAI-5")

    def test_virgula_e_quebra_de_linha_nao_silenciam(self):
        c = candidatos(materia("NOMEIA,\nMARIA TESTE SILVA, para exercer o cargo de Ajudante, ID FUNCIONAL Nº [ID omitido]."))
        self.assertEqual(len(c), 1)
        self.assertEqual(c[0]["pessoa"], "MARIA TESTE SILVA")

    def test_anteriormente_ocupado_nao_vira_exoneracao(self):
        t = ("NOMEAR RAFAEL FICTICIO PINTO para o cargo em comissão de Assistente III, "
             "da Secretaria de Estado da Casa Civil, anteriormente ocupado por FILIPE TESTE QUINTA.")
        c = candidatos(materia(t))
        self.assertEqual(len(c), 1)
        self.assertEqual(c[0]["pessoa"], "RAFAEL FICTICIO PINTO")

    def test_cargo_vago_e_participio_passado_nao_geram_decisao(self):
        t = "em favor da servidora ANA TESTE SOUZA, exonerada em 30/04/2026, cargo vago, último ocupante BENTO FICTICIO."
        self.assertEqual(candidatos(materia(t)), [])

    def test_formula_coletiva_exige_anexo_e_nao_assume_pessoa(self):
        for t in ("Ficam exonerados os ocupantes dos cargos constantes do Anexo.",
                  "Consideram-se exonerados os servidores listados no anexo."):
            c = candidatos(materia("EXONERAR " + t))
            self.assertEqual(c[0]["pendencia"], "anexo")
            self.assertIsNone(c[0]["pessoa"])

    def test_reimportar_gera_mesma_chave(self):
        m = materia("NOMEAR MARIA TESTE SILVA para o cargo de Ajudante.")
        self.assertEqual(candidatos(m)[0]["chave"], candidatos(dict(m))[0]["chave"])

    def test_transferencia_marcada(self):
        t = "NOMEIA CARLA TESTE ROCHA para o cargo de Ajudante, em vaga resultante da transferência estabelecida pelo Decreto nº 1."
        self.assertTrue(candidatos(materia(t))[0]["transferencia"])

    def test_titulo_com_verbos_nao_vira_decisao_vazia(self):
        c = candidatos(materia("EXONERA E NOMEIA MARIA TESTE SILVA, para o cargo de Ajudante."))
        self.assertEqual([x["tipo"] for x in c], ["nomeacao"])

    def test_orgao_do_cargo_nao_leva_sigla_nem_lista(self):
        t = "NOMEIA OS MEMBROS: Secretaria de Estado de Planejamento e Gestão - SEPLAG: a) membro titular: ANA TESTE SOUZA"
        self.assertEqual(candidatos(materia(t))[0]["orgao_cargo"], "Secretaria de Estado de Planejamento e Gestão")

    def test_imperativo_com_inicial_maiuscula_depois_de_artigo(self):
        c = candidatos(materia("RESOLVE: Art. 1º - Exonerar, a pedido, ALEXANDRE TESTE SILVA, do cargo de Chefe."))
        self.assertEqual([(x["tipo"], x["pessoa"]) for x in c], [("exoneracao", "ALEXANDRE TESTE SILVA")])

    def test_formulas_coletivas_em_qualquer_lugar_viram_pendencia_de_anexo(self):
        for t, tipo in (("Art. 1º - Ficam nomeados como membros da Comissão X: I - fulano.", "nomeacao"),
                        ("Em consequência, consideram-se exonerados os atuais ocupantes do Anexo IV.", "exoneracao"),
                        ("Em consequência, consideramse exonerados os ocupantes do Anexo IV.", "exoneracao"),
                        ("Em consequência, considera-se exonerado o atual ocupante do Anexo Único.", "exoneracao")):
            c = candidatos(materia(t))
            self.assertEqual([(x["tipo"], x["pendencia"], x["pessoa"]) for x in c], [(tipo, "anexo", None)], t)

    def test_nome_com_conector_e_nome_que_comeca_como_conector_saem_inteiros(self):
        for nome in ("DIMAS PEREIRA DOS SANTOS", "GUILHERME DOS SANTOS REGO", "JORGE LUIZ DOS ANJOS",
                     "MARIA EDUARDA SILVA", "ANA DEBORA SOUZA", "JOSE DA SILVA E SOUZA", "LUIZ DE ASSIS DOMINGUES"):
            c = candidatos(materia(f"NOMEAR {nome}, ID FUNCIONAL Nº [ID omitido], para exercer o cargo de Ajudante."))
            self.assertEqual([x["pessoa"] for x in c], [nome], nome)
            c = candidatos(materia(f"EXONERAR, a pedido e com validade a contar de 06 de janeiro de 2026, {nome}, ID FUNCIONAL."))
            self.assertEqual([x["pessoa"] for x in c], [nome], nome)

    def test_nome_partido_pelo_layout_ou_titulo_em_caixa_alta_nao_vira_pessoa(self):
        # Rodada 3: o nome partido COM o número ao lado do rótulo é reconstruído (ver test_pessoal_rodada3); sem número, fica pendente.
        c = candidatos(materia("EXONERAR, com validade a contar de 23 de janeiro de 2026, DE SOUZA COUTINHO, ID FUNCIONAL Nº CASSIA MARIA "
                               "32635354/3, do cargo"))
        self.assertEqual((c[0]["pessoa"], c[0]["id_funcional"]), ("CASSIA MARIA DE SOUZA COUTINHO", "326353543"))
        casos = ("EXONERAR, com validade a contar de 19 de março de 2026, DA COSTA, ID FUNCIONAL Nº [ID omitido], FELIPE MENEZES do cargo",
                 "NOMEIA PARA O CARGO DE OFICIAL DE POLÍCIA CIVIL DE 6ª CLASSE DO QUADRO PERMANENTE DA SECRETARIA DE ESTADO DE POLÍCIA CIVIL, NA FORMA",
                 "EXONERA, o Policial Militar, conforme tabela. OPM NOME GH RG ID GILMAR MARTINS DGS CEL PM RR")
        for t in casos:
            c = candidatos(materia(t))
            self.assertTrue(c, t)
            self.assertEqual([(x["pessoa"], x["pendencia"]) for x in c][0], (None, "pessoa"), t)

    def test_retificacao_de_decreto_com_tabela_de_servidores_exige_leitura_do_anexo(self):
        t = ("RETIFICAÇÃO D.O. DE 16/09/2026 PÁGINAS 02 - 1ª COLUNA DECRETO Nº 50.472 DE 16 DE SETEMBRO DE 2026 "
             "DISPÕE SOBRE A CRIAÇÃO DA SECRETARIA. Onde se lê: (...) ANEXO III ID FUNCIONAL NOME DO SERVIDOR CARGO EM COMISSÃO 1 FULANO TESTE")
        c = candidatos(materia(t))
        self.assertEqual([(x["tipo"], x["pendencia"], x["pessoa"]) for x in c], [("retificacao", "anexo", None)])

    def test_retificacao_de_decreto_so_de_estrutura_nao_gera_candidato(self):
        t = ("RETIFICAÇÃO D.O. DE 21/07/2026 PÁGINA 2 - 1ª COLUNA DECRETO Nº 50.391 DE 21 DE JULHO DE 2026 "
             "DISPÕE SOBRE A REORGANIZAÇÃO ADMINISTRATIVA. Onde se lê: Art. 3º - A estrutura passa a ter duas coordenadorias.")
        self.assertEqual(candidatos(materia(t)), [])

    def test_apostila_que_exclui_ids_do_anexo_de_um_decreto(self):
        t = ("NOMEAR ANA TESTE SOUZA para o cargo de Assessor. Processo nº SEI-1/2. "
             "APOSTILA DO SECRETÁRIO DE 21 DE SETEMBRO DE 2026 DECRETO DE 15/09/2026 - PUBLICADO NO D.O. DE 16/09/2026 - "
             "ficam excluídas as IDs Funcionais nº 1, 2 e 3 do Anexo III do presente Decreto nº 50.472.")
        c = candidatos(materia(t))
        self.assertEqual([(x["tipo"], x["pendencia"], x["pessoa"]) for x in c],
                         [("nomeacao", None, "ANA TESTE SOUZA"), ("retificacao", "anexo", None)])

    def test_apostilamento_de_contrato_nao_e_apostila_de_decreto(self):
        t = "Primeiro Termo de Apostilamento ao Contrato nº 03/2025. Decreto 1, Anexo único."
        self.assertEqual(candidatos(materia(t)), [])

    def test_id_funcional_da_pessoa_e_capturado_e_a_evidencia_continua_mascarada(self):
        t = "NOMEAR ANA TESTE SOUZA, ID FUNCIONAL Nº 51703394/1, para exercer o cargo de Assessor, símbolo DAS-6."
        c = candidatos(materia(t))[0]
        self.assertEqual(c["id_funcional"], "517033941")
        self.assertNotIn("51703394", c["evidencia"])
        self.assertIn("[ID omitido]", c["evidencia"])

    def test_id_do_ocupante_anterior_nao_e_da_pessoa_da_decisao(self):
        t = ("NOMEAR ANA TESTE SOUZA para o cargo de Assistente, da Secretaria de Estado X, "
             "anteriormente ocupado por BENTO TESTE LIMA, ID Funcional nº 99887766.")
        self.assertIsNone(candidatos(materia(t))[0]["id_funcional"])
        t2 = ("NOMEAR ANA TESTE SOUZA, ID Funcional nº 11223344, para o cargo de Assistente, "
              "anteriormente ocupado por BENTO TESTE LIMA, ID Funcional nº 99887766.")
        self.assertEqual(candidatos(materia(t2))[0]["id_funcional"], "11223344")

    def test_formatos_do_id_viram_a_mesma_chave(self):
        for bruto in ("51703394/1", "5.170.339-41", "51703394-1"):
            t = f"EXONERAR ANA TESTE SOUZA, ID Funcional nº {bruto}, do cargo de Assessor."
            self.assertEqual(candidatos(materia(t))[0]["id_funcional"], "517033941", bruto)

    def test_grafias_que_a_mascara_geral_nao_pega_sao_capturadas_e_mascaradas(self):
        for rotulo in ("ID FUNCIO-NAL Nº", "ID FUNCIO_ NAL Nº", "ID FUNCIO NAL Nº", "ID Funcional nº SEI-", "ID FUNCIONAL Nº DA"):
            t = f"NOMEAR ANA TESTE SOUZA, {rotulo} 51198800/1, para exercer o cargo de Assessor."
            c = candidatos(materia(t))[0]
            self.assertEqual(c["id_funcional"], "511988001", rotulo)
            self.assertNotIn("51198800", c["evidencia"], rotulo)

    def test_layout_partido_com_o_nome_entre_o_rotulo_e_o_numero(self):
        for t in ("EXONERAR, a pedido, DE SOUZA COUTINHO, ID FUNCIONAL Nº CASSIA MARIA 32635354/3, do cargo de Assessor.",
                  "EXONERAR, a pedido, SILVA, ID FUNCIONAL MARCOS ALBERTO THOMPSON Nº 32635354/3, do cargo de Assessor."):
            c = candidatos(materia(t))[0]
            self.assertEqual(c["id_funcional"], "326353543", t)
            self.assertNotIn("32635354", c["evidencia"], t)

    def test_id_da_primeira_linha_de_tabela_sai_da_evidencia(self):
        t = "EXONERAR ANA TESTE SOUZA. ID FUNCIONAL NOME DO SERVIDOR CARGO EM COMISSÃO SÍMBOLO 32635354 Maria Outra Assessor DAS-6"
        self.assertNotIn("32635354", candidatos(materia(t))[0]["evidencia"])

    def test_cabecalho_de_tabela_nao_empresta_id_a_ninguem(self):
        t = "EXONERAR ANA TESTE SOUZA. ID FUNCIONAL CARGO EM COMISSÃO SÍMBOLO 32635354 Assessor DAS-6"
        self.assertIsNone(candidatos(materia(t))[0]["id_funcional"])

    def test_sem_id_ou_ja_mascarado_fica_vazio_e_coletiva_nunca_tem_id(self):
        self.assertIsNone(candidatos(materia("NOMEAR ANA TESTE SOUZA, ID FUNCIONAL Nº [ID omitido], para o cargo."))[0]["id_funcional"])
        self.assertIsNone(candidatos(materia("Ficam nomeados os servidores do Anexo I, ID Funcional nº 12345678."))[0]["id_funcional"])

    def test_orgao_do_cargo_reconhece_autarquias_e_fundacoes(self):
        casos = {
            "NOMEAR ANA TESTE SOUZA para o cargo em comissão de Assistente, símbolo DAI-6, do Departamento de Transportes Rodoviários do Estado do Rio de Janeiro - DETRO, a contar de 01/01/2026.":
                "Departamento de Transportes Rodoviários do Estado do Rio de Janeiro",
            "EXONERAR ANA TESTE SOUZA do cargo em comissão de Encarregado, símbolo DAI-4, da Central Técnica, da Diretoria Operacional, da Fundação Teatro Municipal - FTM. Processo nº SEI-1/2.":
                "Fundação Teatro Municipal",
            "NOMEAR ANA TESTE SOUZA para o cargo em comissão de Assessor, símbolo DAS-8, da Junta Comercial do Estado do Rio de Janeiro - JUCERJA, com validade.":
                "Junta Comercial do Estado do Rio de Janeiro",
        }
        for t, esperado in casos.items():
            self.assertEqual(candidatos(materia(t))[0]["orgao_cargo"], esperado, t)

    def test_cargo_em_outras_formas_de_escrever(self):
        casos = {
            "EXONERA a pedido, nos termos do art. 54, inciso I, do Decreto nº 2479/79, o servidor LUCIMARA AZEVEDO CONTILIO GUIMARAES, Assistente Social, Identidade Funcional n° [ID omitido], vínculo 01.": "Assistente Social",
            "Nomear a contar de 12/02/2026, Samuel Lima da Silva, para exercer o cargo comissionado de Assessor III, FC 5, desta CEASA-RJ.": "Assessor III",
            "EXONERAR, com validade a contar de 20 de abril de 2026, MARCELO CANDIDIO DE JESUS, do cargo em comissão Adjunto II, símbolo DAI-2, da Superintendência.": "Adjunto II",
            "NOMEIA FABIANO SALDANHA GOMES DE OLIVEIRA, matr. nº 38.528-6, para exercer a função de Coordenador Geral do Convênio entre a UERJ e o Centro.": "Coordenador Geral do Convênio entre a UERJ e o Centro.",
        }
        for t, esperado in casos.items():
            self.assertEqual(candidatos(materia(t))[0]["cargo"], esperado.rstrip("."), t)

    def test_secretaria_com_virgula_no_nome_nao_e_cortada_nem_confundida(self):
        casos = {
            "Secretaria de Estado de Ciência, Tecnologia e Inovação": "Secretaria de Estado de Ciência, Tecnologia e Inovação",
            "Secretaria de Estado de Desenvolvimento Econômico, Indústria, Comércio, Serviços, Ciência, Tecnologia e Inovação":
                "Secretaria de Estado de Desenvolvimento Econômico, Indústria, Comércio, Serviços, Ciência, Tecnologia e Inovação",
            "Secretaria de Estado de Desenvolvimento Econômico, Indústria, Comércio e Serviços":
                "Secretaria de Estado de Desenvolvimento Econômico, Indústria, Comércio e Serviços",
            "Secretaria de Estado de Ciência,\nTecnologia e Inovação": "Secretaria de Estado de Ciência, Tecnologia e Inovação",
        }
        for escrito, esperado in casos.items():
            t = f"NOMEAR ANA TESTE SOUZA para o cargo em comissão de Assessor, símbolo DAS-8, da {escrito}, com validade."
            self.assertEqual(candidatos(materia(t))[0]["orgao_cargo"].replace("\n", " "), esperado.replace("\n", " "), escrito)

    def test_tabela_ou_lista_de_varias_pessoas_nao_vira_a_decisao_da_primeira_linha(self):
        casos = (
            "EXONERA, o Policial Militar veterano, conforme tabela abaixo. 1º SGT PM RG 12345 ANA TESTE SOUZA ID 51703394 BENTO TESTE LIMA ID 51703395",
            "NOMEAR ANA TESTE SOUZA, ID FUNCIONAL Nº 51703394/1; BENTO TESTE LIMA, ID FUNCIONAL Nº 51703395/1; "
            "CARLA TESTE ROCHA, ID FUNCIONAL Nº 51703396/1, para os cargos relacionados.",
        )
        for t in casos:
            c = candidatos(materia(t))[0]
            self.assertEqual((c["pessoa"], c["id_funcional"], c["pendencia"]), (None, None, "anexo"), t)

    def test_ids_do_ocupante_anterior_e_do_ato_seguinte_nao_fazem_lista(self):
        t = ("NOMEAR ANA TESTE SOUZA, ID FUNCIONAL Nº 51703394/1, para o cargo de Assessor, símbolo DAS-6, da Secretaria de Estado de Teste, "
             "anteriormente ocupado por BENTO TESTE LIMA, ID Funcional nº 51703395/1. Processo nº SEI-1/2. PORTARIA Nº 9 - CARLA TESTE ROCHA, ID nº 51703396/1")
        c = candidatos(materia(t))[0]
        self.assertEqual((c["pessoa"], c["pendencia"]), ("ANA TESTE SOUZA", None))

    def test_decisao_individual_com_um_so_id_continua_individual(self):
        t = "NOMEAR ANA TESTE SOUZA, ID FUNCIONAL Nº 51703394/1, para o cargo de Assessor, símbolo DAS-6."
        c = candidatos(materia(t))[0]
        self.assertEqual((c["pessoa"], c["id_funcional"], c["pendencia"]), ("ANA TESTE SOUZA", "517033941", None))

    def test_nome_em_caixa_mista_e_nao_o_signatario(self):
        t = ("Exonerar a contar de 31/08/2026, Vitor de Souza Soares, ID 2810962-7, do cargo comissionado de Encarregado de "
             "Serviços, desta CASERJ. Art. 2° - Esta Portaria entrará em vigor. Rio de Janeiro, 28 de agosto de 2026 CLAUDIO FICTICIO SOUZA Presidente")
        c = candidatos(materia(t))[0]
        self.assertEqual((c["pessoa"], c["id_funcional"], c["cargo"]), ("Vitor de Souza Soares", "28109627", "Encarregado de Serviços"))

    def test_diario_oficial_e_orgao_em_title_case_nao_viram_nome(self):
        t = "NOMEIA, com validade a contar da publicação no Diário Oficial, MARIA TESTE SILVA, ID FUNCIONAL Nº 51703394/1, para o cargo de Assessor."
        self.assertEqual(candidatos(materia(t))[0]["pessoa"], "MARIA TESTE SILVA")

    def test_posto_militar_nao_e_pessoa(self):
        t = "EXONERA, o Policial Militar veterano, conforme tabela abaixo. 1º SGT PM RG 12345 ANA TESTE SOUZA CEL PM"
        for c in candidatos(materia(t)):
            self.assertNotRegex(c["pessoa"] or "", r"SGT|PM|CEL|SUBTEN")

    def test_errata_onde_se_le_vira_retificacao_sem_cargo(self):
        t = ("NOMEIA. Onde se lê: ... com validade a contar de 30 de junho de 2026 ... Leia-se: ... com validade a contar "
             "de 01 de julho de 2026, para o cargo em comissão de Assessor.")
        c = candidatos(materia(t))[0]
        self.assertEqual((c["tipo"], c["cargo"]), ("retificacao", None))

    def test_id_sem_a_palavra_funcional_e_capturado(self):
        t = "Nomear Aline Teste da Rocha, ID 5101590-0, para o cargo comissionado de Assessor II, desta CEASA-RJ."
        c = candidatos(materia(t))[0]
        self.assertEqual(c["id_funcional"], "51015900")
        self.assertNotIn("5101590", c["evidencia"])

    def test_unidade_de_lotacao_nao_e_o_orgao_a_universidade_e(self):
        t = ("NOMEIA CARLA TESTE SIQUEIRA, matr. nº 1, para exercer o cargo de Professor Adjunto, Nível 1, do Quadro de Pessoal "
             "da Fundação Universidade do Estado do Rio de Janeiro, com carga horária de 40 horas, e lotação no Departamento "
             "de Letras Neolatinas - ILE, na vaga de FULANO.")
        self.assertEqual(candidatos(materia(t))[0]["orgao_cargo"], "Fundação Universidade do Estado do Rio de Janeiro")

    def test_palavra_empresas_no_meio_do_nome_nao_e_o_orgao(self):
        t = ("Nomear Aline Teste da Rocha para o Cargo de Livre Provimento de Consultora Técnica II, "
             "vinculada à Gerência de Micro e Pequenas Empresas - GEMPE. Processo nº SEI-1/2.")
        self.assertIsNone(candidatos(materia(t.replace("Nomear", "NOMEAR")))[0]["orgao_cargo"])

    def test_ente_vinculado_vale_mais_que_a_secretaria_supervisora(self):
        t = ("NOMEAR ANA TESTE SOUZA para o cargo em comissão de Assessor, símbolo DAS-8, do Instituto Estadual do Ambiente "
             "do Rio de Janeiro - INEA, da Secretaria de Estado do Ambiente e Sustentabilidade.")
        self.assertEqual(candidatos(materia(t))[0]["orgao_cargo"], "Instituto Estadual do Ambiente do Rio de Janeiro")

    def test_sem_ente_vale_a_ultima_secretaria(self):
        t = ("NOMEAR ANA TESTE SOUZA para o cargo em comissão de Assessor, símbolo DAS-8, da Coordenadoria X, da Secretaria de "
             "Estado de Saúde, da Secretaria de Estado de Fazenda.")
        self.assertEqual(candidatos(materia(t))[0]["orgao_cargo"], "Secretaria de Estado de Fazenda")

    def test_texto_que_nao_e_cargo_fica_vazio(self):
        # Os 17 erros que o Codex marcou na rodada 2: remissão a anexo, cargo vago, estrutura e cabeçalho de tabela.
        casos = (
            "consideram-se exonerados os atuais ocupantes do cargo em comissão mencionado no Anexo Único ao presente Decreto. NOMEAR ANA TESTE SOUZA.",
            "EXONERAR ANA TESTE SOUZA do cargo em comissão, vago, da Secretaria de Estado de Teste.",
            "EXONERAR ANA TESTE SOUZA, ocupante de cargo em comissão da estrutura da Secretaria de Estado de Teste.",
            "EXONERAR ANA TESTE SOUZA. CARGO EM COMISSÃO SÍMBOLO 51605210 LUCAS GARCIA ASSISTENTE II DAI-6",
        )
        for t in casos:
            for c in candidatos(materia(t)):
                self.assertIsNone(c["cargo"], t)

    def test_cargo_com_grafia_errada_de_em_de(self):
        t = "EXONERAR BÁRBARA DE MELO CID BARRIL, ID FUNCIONAL Nº [ID omitido], do cargo em de Vice-Presidente, símbolo VP-2, da Fundação X."
        self.assertEqual(candidatos(materia(t))[0]["cargo"], "Vice-Presidente")

    def test_cargo_sem_de_so_vale_com_maiuscula(self):
        t = "EXONERAR ANA TESTE SOUZA do cargo em comissão Adjunto II, símbolo DAI-2, da Superintendência."
        self.assertEqual(candidatos(materia(t))[0]["cargo"], "Adjunto II")

    def test_simbolo_sem_algarismo_ou_pontuado(self):
        for escrito, esperado in (("DG", "DG"), ("SS", "SS"), ("SE", "SE"), ("D.G.", "D.G."), ("DAS-6", "DAS-6"), ("DAI 1", "DAI 1")):
            t = f"NOMEAR ANA TESTE SOUZA para exercer o cargo em comissão de Chefe, símbolo {escrito}, da Secretaria de Estado de Teste."
            self.assertEqual(candidatos(materia(t))[0]["simbolo"], esperado, escrito)

    def test_titulo_sem_pessoa_nao_vira_candidato_e_o_artigo_vira(self):
        t = ("NOMEIA OS MEMBROS DO CONSELHO X E DÁ OUTRAS PROVIDÊNCIAS. O GOVERNADOR DECRETA: "
             "Art. 1º - Fica nomeado FULANO para o cargo de Assessor, símbolo DAS-6, da Secretaria de Estado de Teste.")
        c = candidatos(materia(t))
        self.assertFalse(any(x["evidencia"].startswith("NOMEIA OS MEMBROS") for x in c))

    def test_equipe_de_apoio_comissao_e_fiscal_nao_sao_provimento(self):
        for t in ("NOMEAR ANA TESTE SOUZA para integrar a equipe de apoio do pregão eletrônico nº 1/2026.",
                  "NOMEAR ANA TESTE SOUZA como fiscal de contrato do Processo SEI-1/2.",
                  "NOMEAR ANA TESTE SOUZA para a Comissão Permanente de Licitação."):
            self.assertEqual(candidatos(materia(t)), [], t)

    def test_cargo_em_comissao_de_x_nao_e_confundido_com_comissao(self):
        t = "NOMEAR ANA TESTE SOUZA para exercer o cargo em comissão de Assistente, símbolo DAS-6, da Secretaria de Estado de Teste."
        self.assertEqual(len(candidatos(materia(t))), 1)

    def test_orgao_que_engoliu_um_trecho_longo_fica_vazio(self):
        t = "NOMEAR ANA TESTE SOUZA para o cargo de Assistente, da Secretaria de Estado " + "de Coisas " * 30 + "e mais coisas."
        self.assertIsNone(candidatos(materia(t))[0]["orgao_cargo"])

    def test_subunidade_sem_sigla_nao_e_tomada_por_orgao(self):
        for t in ("NOMEAR ANA TESTE SOUZA para o cargo em comissão de Assistente, símbolo DAS-6, do Departamento de Pessoal.",
                  "NOMEAR ANA TESTE SOUZA para o cargo em comissão de Assistente, símbolo DAS-6, da Coordenadoria de Compras, da Superintendência Geral."):
            self.assertIsNone(candidatos(materia(t))[0]["orgao_cargo"], t)

    def test_nome_longo_verdadeiro_continua(self):
        n = "ANNA CAROLINA MAGALHAES DA CRUZ DE SOUZA CAMPOS"
        self.assertEqual(candidatos(materia(f"NOMEAR {n} para exercer o cargo de Assistente."))[0]["pessoa"], n)

    def test_verbo_colado_a_numero_de_nota_nao_e_perdido(self):
        c = candidatos(materia("Processo nº SEI-040077/000160/2023. ap 1EXONERAR, a pedido, DIMAS PEREIRA DOS SANTOS, ID FUNCIONAL."))
        self.assertEqual([(x["tipo"], x["pessoa"]) for x in c], [("exoneracao", "DIMAS PEREIRA DOS SANTOS")])

    def test_fica_m_ficarao_e_errata_leia_se(self):
        for t, esperado in (
                ("RESOLVE: Art. 1º- fica(m) nomeado(s) como conselheiros(as) do Conselho X.", ("nomeacao", "anexo", None)),
                ("RESOLVE: Art. 1º- fica(m) nomeados(as) como conselheiros(as) do Conselho X.", ("nomeacao", "anexo", None)),
                ("Em consequência, ficarão nomeados os servidores transferidos, nos cargos em comissão.", ("nomeacao", "anexo", None)),
                ("onde se lê A, leia-se: “nomear LUIZ TESTE SANTOS, matr. 1, para exercer a função”",
                 ("retificacao", None, "LUIZ TESTE SANTOS"))):
            c = candidatos(materia(t))
            self.assertEqual([(x["tipo"], x["pendencia"], x["pessoa"]) for x in c], [esperado], t)

    def test_retificacao_do_ato_que_exonerou(self):
        t = "FICA RETIFICADA para 27/09/2023 a validade do ato que exonerou o servidor MARCIO TESTE CAIRO, Professor Docente I."
        c = candidatos(materia(t))
        self.assertEqual([(x["tipo"], x["pessoa"]) for x in c], [("retificacao", "MARCIO TESTE CAIRO")])

    def test_negacao_competencia_e_referencia_nao_sao_decisao(self):
        for t in ("Deixa-se de nomear o Psicólogo por não contar com vaga.",
                  "V- nomear e exonerar, bem como autorizar nomeações de servidores.",
                  "servidor nomeado pela Portaria nº 1601/2025 publicada no DOERJ em 16/12/2025.",
                  "em favor do ex-servidor ANA TESTE SOUZA, exonerado a pedido em 11/11/2025."):
            self.assertEqual(candidatos(materia(t)), [], t)

    def test_cargo_que_engoliu_uma_tabela_fica_vazio(self):
        t = "EXONERAR ANA TESTE SOUZA do cargo de Soldado " + "Bombeiro QBMP/03 INSC CANDIDATO CPF 96631 " * 12
        c = candidatos(materia(t))
        self.assertIsNone(c[0]["cargo"])
        self.assertEqual(c[0]["pessoa"], "ANA TESTE SOUZA")


if __name__ == "__main__":
    main()
