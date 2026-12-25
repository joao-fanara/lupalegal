"""Regressões fictícias de extração contratual (sem banco, rede ou dados reais)."""
from datetime import date
from unittest import TestCase
from tools.doerj_contratacoes import instrumentos

cases=[
 ('sigla', 'INSTRUMENTO: Contrato ABC/XYZ Nº 026/2042. PARTES: Secretaria e Empresa Modelo. OBJETO: consultoria.', lambda r: len(r)==1 and r[0]['numero']=='26/2042'),
 ('legado abreviado', 'INSTRUMENTO: Contrato nº 026/2042. PROCESSO Nº SEI E-97/001.123/42.',lambda r:len(r)==1 and r[0]['processo']=='SEI E-97/001.123/42'),
 ('legado completo', 'INSTRUMENTO: Contrato nº 026/2042. PROCESSO Nº E-97/001.123/2042.',lambda r:len(r)==1 and r[0]['processo']=='E-97/001.123/2042'),
 ('retificacao','RETIFICAÇÃO D.O. 02/02/2043 Onde se lê: INSTRUMENTO: II Termo Aditivo ao Contrato nº 026/2042 Leia-se: INSTRUMENTO: 9º Termo Aditivo ao Contrato nº 026/2042',lambda r:r==[]),
 ('ordem de servico', 'INSTRUMENTO: Contrato nº 026/2042. PRAZO: 60 meses contados a partir da ordem de serviço. DATA DE ASSINATURA: 01/02/2042.',lambda r:len(r)==1 and r[0]['inicio'] is None and r[0]['fim'] is None),
 ('fim expresso','INSTRUMENTO: 10º Termo Aditivo ao Contrato ABC/XYZ Nº 026/2042. PRAZO: Prorrogação por 6 meses, com término previsto para 30/06/2047. DATA DA ASSINATURA: 10/12/2046.',lambda r:len(r)==1 and r[0]['fim']==date(2047,6,30) and r[0]['inicio'] is None),
 ('ordem de servico com data citada', 'INSTRUMENTO: Contrato nº 026/2042. PRAZO: 12 meses a contar de 01/02/2042, data da ordem de serviço. DATA DA ASSINATURA: 10/01/2042.',lambda r:len(r)==1 and r[0]['inicio']==date(2042,2,1) and r[0]['fim']==date(2043,2,1)),
 ('fim inválido', 'INSTRUMENTO: Contrato nº 26/2042. PRAZO: 6 meses, com término previsto para 31/06/2047. DATA DA ASSINATURA: 10/12/2046.',lambda r:len(r)==1 and r[0]['fim'] is None and r[0]['inicio'] is None),
 ('intervalo explícito','INSTRUMENTO: Contrato nº 55/2042. PRAZO: de 01/02/2042 a 31/01/2043.',lambda r:len(r)==1 and r[0]['inicio']==date(2042,2,1) and r[0]['fim']==date(2043,1,31)),
 ('sem valor','INSTRUMENTO: 14º Termo de Apostilamento ao Contrato ABC/XYZ nº 026/2042. OBJETO: atualização de reajuste. VALOR: Sem Valor.',lambda r:len(r)==1 and r[0]['numero']=='26/2042' and r[0]['valor']=='Sem Valor' and r[0]['fim'] is None)
]

class RegressoesInstrumentosTest(TestCase):
    def test_documentos(self):
        for nome,texto,esperado in cases:
            with self.subTest(caso=nome):
                self.assertTrue(esperado(instrumentos(texto,date(2046,12,14))))
