"""Provas sintéticas novas, sem acesso a banco, rede, gabarito congelado ou produção."""
import csv
import io
import sys
import tempfile
import unittest
import zipfile
from pathlib import Path
sys.path.insert(0,str(Path(__file__).resolve().parents[1] / "tools"))
import dispensa_ug_sombra as d

URL="https://www.ioerj.com.br/exemplo-ficticio"
def rec(**kw):
    x={"ug_id":"UG-XYZ","ano":2026,"inicio":"2026-01-01","fim":"2026-12-23",
       "historico_completo":True,"classificacao_confirmada":True,"limite_confirmado":True,
       "base_valor":"contratado_documentado","limites_centavos":{"I":13098420,"II":6549211},
       "fonte_limite":d.FONTE_LIMITE_2026,"fonte_cobertura":URL}
    x.update(kw);return x
def row(id,val,**kw):
    x={"id":id,"ug_id":"UG-XYZ","data":"2026-03-01","ramo_id":"ramo-A","inciso":"II",
       "valor_centavos":val,"base_valor":"contratado_documentado","excluida":False,
       "fundamento_confirmado":True,"valor_confirmado":True,"fonte":URL}
    x.update(kw);return x
def siga(id,val,**kw):
    x={"Código do Contrato":id,"Processo":"SEI-000001/"+str(int(id)).zfill(6)+"/2026","ID Processo":str(int(id)),"ID Licitação":str(int(id)), "IDUG":"100","CodUG":"100200","DATA_ASSINATURA":"01/03/2026","URL PNCP":"","Unidade":"UG FICTICIA","Data Contratação":"01/03/2026","Objeto":"Material XYZ",
       "Tipo de Aquisição":"Dispensa de Licitação","EMERGENCIAL":"N","regimejuridico":"Lei 14.133/2021",
       "Status Contratação":"Ativo","Valor Total Contrato/Valor Estimado para Contratação (R$)":val,
       "CPF/CNPJ":"00000000000","Fornecedor":"DADO QUE NÃO PODE APARECER"}
    x.update(kw);return x
class Verificado(unittest.TestCase):
    def run_case(self,rows,**kw):
        kw.setdefault("quantidade_documentos_esperada",len({r["id"] for r in rows}))
        return d.avaliar_verificado({"recorte":rec(**kw),"linhas":rows})
    def test_tres_compras(self):
        r=self.run_case([row("A",2500000),row("B",2500000),row("C",2500000)])
        self.assertEqual(r["classe"],"REVISAR");self.assertEqual(r["grupos"][0]["total_centavos"],7500000);self.assertTrue(r["fora_do_score"])
    def test_duas_compras(self):self.assertEqual(self.run_case([row("A",4000000),row("B",4000000)])["classe"],"REVISAR")
    def test_limite_igual(self):self.assertEqual(self.run_case([row("A",6549211)])["classe"],"REVISAR")
    def test_abaixo(self):self.assertEqual(self.run_case([row("A",6549210)])["classe"],"SEM_INDICIO_NO_RECORTE")
    def test_ramos_distintos(self):self.assertEqual(self.run_case([row("A",4000000),row("B",4000000,ramo_id="B")])["classe"],"SEM_INDICIO_NO_RECORTE")
    def test_inciso_distinto(self):self.assertEqual(self.run_case([row("A",4000000),row("B",4000000,inciso="I")])["classe"],"SEM_INDICIO_NO_RECORTE")
    def test_duplicata(self):self.assertEqual(self.run_case([row("A",4000000),row("A",4000000)])["classe"],"SEM_INDICIO_NO_RECORTE")
    def test_conflito(self):self.assertEqual(self.run_case([row("A",4000000),row("A",4100000)])["classe"],"EVIDENCIA_INSUFICIENTE")
    def test_cobertura(self):self.assertEqual(self.run_case([row("A",8000000)],historico_completo=False)["classe"],"EVIDENCIA_INSUFICIENTE")
    def test_limite_nao_confirmado(self):self.assertEqual(self.run_case([row("A",8000000)],limite_confirmado=False)["classe"],"EVIDENCIA_INSUFICIENTE")
    def test_limite_duplo(self):self.assertEqual(self.run_case([row("A",8000000)],limites_centavos={"II":13098422})["classe"],"SEM_INDICIO_NO_RECORTE")
    def test_excecao(self):
        v=row("A",14000000,excluida=True,fonte_excecao=URL)
        self.assertEqual(self.run_case([v])["classe"],"SEM_INDICIO_NO_RECORTE")
        v.pop("fonte_excecao");self.assertEqual(self.run_case([v])["classe"],"EVIDENCIA_INSUFICIENTE")
    def test_invalido(self):
        for kw in ({"valor_centavos":True},{"valor_centavos":-1},{"data":"2026-02-30"},{"ug_id":"OUTRA"},{"ramo_id":""},{"valor_confirmado":False},{"fonte":"http://exemplo"},{"base_valor":"pago_na_foto"}):
            x=row("A",8000000);x.update(kw)
            with self.subTest(kw=kw):self.assertEqual(self.run_case([x])["classe"],"EVIDENCIA_INSUFICIENTE")
    def test_quantidade_incompleta(self):self.assertEqual(self.run_case([row("A",8000000)],quantidade_documentos_esperada=2)["classe"],"EVIDENCIA_INSUFICIENTE")
    def test_janela(self):
        self.assertEqual(self.run_case([row("A",8000000,data="2026-12-24")])["classe"],"EVIDENCIA_INSUFICIENTE")
        self.assertEqual(self.run_case([],inicio="2026-03-01")["classe"],"EVIDENCIA_INSUFICIENTE")
class Triagem(unittest.TestCase):
    def test_somente_pista(self):
        r=d.triagem_siga([siga("1","40.000,00"),siga("2","40.000,00")],2026)
        self.assertFalse(r["cobertura_confirmada"]);self.assertEqual(r["pistas"][0]["classe"],"PISTA_DOCUMENTAL")
        self.assertEqual(r["pistas"][0]["cenarios"][0]["soma_maximos_por_processo_centavos"],8000000)
        self.assertNotIn("DADO QUE NÃO PODE APARECER",str(r));self.assertNotIn("00000000000",str(r))
    def test_mesmo_processo_nao_soma_lotes(self):
        r=d.triagem_siga([siga("1","40.000,00"),siga("2","40.000,00",Processo="SEI-000001/000001/2026")],2026)
        self.assertEqual(r["pistas_total"],0)
    def test_individual_acima_nao_epista_acumulada(self):
        r=d.triagem_siga([siga("1","90.000,00"),siga("2","1.000,00")],2026)
        self.assertEqual(r["pistas_total"],0)
    def test_textos_distintos(self):self.assertEqual(d.triagem_siga([siga("1","40.000,00"),siga("2","40.000,00",Objeto="OUTRO")],2026)["pistas_total"],0)
    def test_unidades_distintas(self):self.assertEqual(d.triagem_siga([siga("1","40.000,00"),siga("2","40.000,00",Unidade="OUTRA",IDUG="101",CodUG="100201")],2026)["pistas_total"],0)
    def test_duplicatas(self):
        x=siga("1","40.000,00");r=d.triagem_siga([x,x],2026);self.assertEqual(r["pistas_total"],0);self.assertEqual(r["diagnostico"]["duplicatas_identicas"],1)
    def test_conflito(self):
        r=d.triagem_siga([siga("1","40.000,00"),siga("1","41.000,00"),siga("2","40.000,00")],2026)
        self.assertEqual(r["pistas_total"],0);self.assertEqual(r["diagnostico"]["codigos_conflitantes"],1)
    def test_confirma_cancelamento_em_outra_versao(self):
        r=d.triagem_siga([siga("001","70.000,00"),siga("1","70.000,00",**{"Status Contratação":"Cancelado"})],2026)
        self.assertEqual(r["pistas_total"],0);self.assertEqual(r["diagnostico"]["codigos_conflitantes"],1)
        r=d.triagem_siga([siga("1","70.000,00",**{"Status Contratação":"Cancelado"}),siga("001","70.000,00")],2026)
        self.assertEqual(r["pistas_total"],0);self.assertEqual(r["diagnostico"]["codigos_conflitantes"],1)
    def test_enquadramento_textual_alternativo(self):
        for objeto in ("Credenciamento de pareceristas","Compra direta emergencial de medicamentos"):
            with self.subTest(objeto=objeto):
                r=d.triagem_siga([siga("1","40.000,00",Objeto=objeto),siga("2","40.000,00",Objeto=objeto)],2026)
                self.assertEqual(r["pistas_total"],0);self.assertEqual(r["diagnostico"]["enquadramento_alternativo_ou_conflitante"],2)
    def test_status_provisorio_e_sem_fonte(self):
        r=d.triagem_siga([siga("1","40.000,00",**{"Status Contratação":"Em Aberto"}),siga("2","40.000,00",DATA_ASSINATURA="")],2026)
        self.assertEqual(r["pistas_total"],0);self.assertEqual(r["diagnostico"]["status_provisorio_ou_nao_reconhecido"],1);self.assertEqual(r["diagnostico"]["sem_assinatura_ou_link_pncp"],1)
    def test_ug_distinta_nome_igual(self):
        self.assertEqual(d.triagem_siga([siga("1","40.000,00"),siga("2","40.000,00",IDUG="101",CodUG="100201")],2026)["pistas_total"],0)
    def test_ug_conflitante(self):
        r=d.triagem_siga([siga("1","40.000,00"),siga("2","40.000,00",CodUG="100201")],2026)
        self.assertEqual(r["pistas_total"],0);self.assertEqual(r["diagnostico"]["ug_codigos_conflitantes"],2)
    def test_licitacao_compartilhada(self):
        r=d.triagem_siga([siga("1","40.000,00"),siga("2","40.000,00",**{"ID Licitação":"1"})],2026)
        self.assertEqual(r["pistas_total"],0);self.assertEqual(r["diagnostico"]["processo_ou_licitacao_conflitante"],2)
    def test_exclusoes(self):
        rows=[siga("1","70.000,00",EMERGENCIAL="S"),siga("2","70.000,00",regimejuridico=""),siga("3","70.000,00",**{"Status Contratação":"Cancelado"}),siga("4","70.000,00",**{"Data Contratação":"30/02/2026"})]
        self.assertEqual(d.triagem_siga(rows,2026)["pistas_total"],0)
    def test_ano_nao_confirmado(self):
        with self.assertRaises(ValueError):d.triagem_siga([],2027)
    def test_centavos(self):
        for s,v in [("65.492,11",6549211),("65492.11",6549211),("0,00",None),("1,234",None),("NaN",None),("-2,00",None)]:
            with self.subTest(s=s):self.assertEqual(d.centavos_siga(s),v)
    def test_zip(self):
        with tempfile.TemporaryDirectory() as tmp:
            p=Path(tmp)/"valid.zip";b=io.StringIO();w=csv.DictWriter(b,fieldnames=sorted(d.CAMPOS_SIGA),delimiter=";",extrasaction="ignore");w.writeheader();w.writerow(siga("1","70.000,00"))
            with zipfile.ZipFile(p,"w") as z:z.writestr("CONTRATOS.CSV",b.getvalue().encode("latin-1"))
            self.assertEqual(d.triagem_siga(d.ler_zip(p),2026)["pistas_total"],0)
            with zipfile.ZipFile(p,"w") as z:z.writestr("CONTRATOS.CSV","foo;bar\nx;y\n")
            with self.assertRaises(ValueError):list(d.ler_zip(p))
if __name__=="__main__":unittest.main()
