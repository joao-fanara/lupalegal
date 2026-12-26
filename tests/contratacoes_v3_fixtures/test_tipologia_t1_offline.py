"""Somente ficção; o módulo real T1 importa mas não conecta banco."""
import copy
import pathlib
import sys
import unittest
from types import SimpleNamespace

ROOT=pathlib.Path(__file__).resolve().parents[2]
# Permite teste da adição privada contra checkout pinado externo, sem copiá-lo.
if '--repo' in sys.argv:
    i=sys.argv.index('--repo')
    ROOT=pathlib.Path(sys.argv[i+1]);del sys.argv[i:i+2]
sys.path.insert(0,str(ROOT))
from tools import doerj_contratacoes as t
from tipologia_t1 import rotular,selecionar_snapshot,selecionar_antes_do_plano,ORIGINAL,HOLD,I

T="EXTRATO DE INSTRUMENTO CONTRATUAL"
def imagem(ins="Contrato nº 101/2099",cab=T,rot="contratos",prefixo="",corpo=""):
    return {"FICTICIO":{"fonte":{"cabecalho":cab,"rotulo":rot,"texto":prefixo+" INSTRUMENTO: "+ins+". OBJETO: "+corpo},
                         "derivados":{I:[{"ordem":0,"tipo":"contrato","instrumento":ins}]}}}

class Tipos(unittest.TestCase):
    def test_pares_estruturais(self):
        for title,label,ins,expected in [
            (T,"contratos","Contrato 101/2099",ORIGINAL),
            ("extrato de contrato","","Termo de Contrato nº 102/2099/XYZ",ORIGINAL),
            (T,"contratos","Primeiro Termo Aditivo ao Contrato 103/2099","aditivo"),
            ("EXTRATO DE TERMO","","Segundo Termo de Apostilamento ao Contrato 104/2099","apostilamento"),
            ("RETIFICAÇÃO EXTRATO DE TERMO ADITIVO","","Termo Aditivo ao Contrato 105/2099","retificacao"),
            ("EXTRATO DE TERMO","","Primeiro Termo de Rerratificação ao Contrato 106/2099","retificacao"),
            (T,"contratos","Termo de Convênio 107/2099","convenio"),
            (T,"contratos","Contrato de Comodato vinculado ao 108/2099","outro_instrumento"),
            ("EXTRATO DE TERMO","","Contrato 109/2099",HOLD),
            (T,"contratos","Contrato 110/2099 e novo instrumento",HOLD),
            (T,"TERMO ADITIVO","Contrato 111/2099","aditivo"),
            ("REPUBLICAÇÃO "+T,"contratos","Contrato 112/2099","retificacao"),
        ]:
            with self.subTest(expected=expected):self.assertEqual(rotular(title,label,ins), expected)

    def test_corpo_distrator(self):
        s=imagem(corpo="objeto menciona convênio, termo aditivo, apostilamento, retificação e prazo de 60 meses")
        antes=copy.deepcopy(s)
        self.assertEqual(selecionar_snapshot(t,s).categoria,ORIGINAL)
        self.assertEqual(s,antes)
        self.assertEqual(selecionar_snapshot(t,s).motivo,"conferencia_temporal_pendente")

    def test_prefixo_retificacao_precede(self):
        s=imagem(prefixo="RETIFICAÇÃO DO ATO ")
        self.assertEqual(selecionar_snapshot(t,s).categoria,"retificacao")

    def test_prefixo_com_campo_nao_classifica_corpo(self):
        s=imagem(prefixo="OBJETO: menção a aditivo ")
        self.assertEqual(selecionar_snapshot(t,s).categoria,HOLD)

    def test_parser_real_identifica_aditivo_como_contrato(self):
        from datetime import date
        s=imagem(ins="Termo Aditivo ao Contrato 101/2099",corpo="serviço")
        corpo=s["FICTICIO"]["fonte"]["texto"]
        dados=t.instrumentos(corpo,date(2099,1,1),T)
        self.assertEqual(len(dados),1);self.assertEqual(dados[0]["tipo"],"contrato")
        self.assertEqual(selecionar_snapshot(t,s).categoria,"aditivo")

    def test_dois_instrumentos(self):
        s=imagem(corpo="serviços. INSTRUMENTO: Contrato 999/2099.")
        self.assertEqual(selecionar_snapshot(t,s).categoria,HOLD)

    def test_conflito_campo_armazenado(self):
        s=imagem()
        s["FICTICIO"]["derivados"][I][0]["instrumento"]="Contrato 999/2099"
        self.assertEqual(selecionar_snapshot(t,s).motivo,"titulo_divergente")

    def test_sem_prova_temporal_nao_planeja(self):
        p=SimpleNamespace(_pure_plan=lambda *_:self.fail("planner não deve ser chamado"))
        tr,res=selecionar_antes_do_plano(p,t,None,imagem(corpo="prazo de 60 meses"),fonte_humana_tipologia=True,fonte_humana_vigencia=False)
        self.assertEqual(tr.categoria,ORIGINAL);self.assertIsNone(res)

    def test_derivado_com_prazo_explicito_retido(self):
        p=SimpleNamespace(_pure_plan=lambda *_:self.fail("planner não deve ser chamado"))
        s=imagem(ins="Termo Aditivo ao Contrato 101/2099",corpo="prazo de 01/01/2099 a 01/02/2099")
        tr,res=selecionar_antes_do_plano(p,t,None,s,fonte_humana_tipologia=True,fonte_humana_vigencia=True)
        self.assertEqual(tr.categoria,"aditivo");self.assertIsNone(res)

    def test_encaminha_original_atestado_sem_alterar_planner(self):
        resp=object();s=imagem();antes=copy.deepcopy(s)
        p=SimpleNamespace(_pure_plan=lambda cand,r,snap: resp if cand is t and snap is s else self.fail("imagem alterada"))
        tr,res=selecionar_antes_do_plano(p,t,None,s,fonte_humana_tipologia=True,fonte_humana_vigencia=True)
        self.assertEqual(tr.categoria,ORIGINAL);self.assertIs(res,resp);self.assertEqual(s,antes)

if __name__=="__main__":unittest.main()
