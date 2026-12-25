"""Provas sintéticas: nenhuma conexão ou fonte real."""
import hashlib
import sys
from pathlib import Path
from tempfile import TemporaryDirectory
from unittest import TestCase
from unittest.mock import MagicMock, patch
from tools import doerj_siga as sg
from tools.doerj_cron import carregar_siga_e_itens, rodar_pipeline
from tests import test_doerj_cron as cron_tests


class GateTest(TestCase):
    def test_recibo_validado_uma_vez_por_rodada(self):
        for caso in ("valido", "sem_recibo", "malformado", "zip_alterado", "zip_ausente"):
            with self.subTest(caso=caso), TemporaryDirectory() as tmp:
                contexto = cron_tests.contexto_de_teste(Path(tmp))
                contexto.trabalho.mkdir()
                chamadas = []
                zp = contexto.trabalho / "siga" / "CONTRATOS.zip"
                zp.parent.mkdir()
                # Mesmo quando download/validação falha, pode sobrar ZIP antigo.
                zp.write_bytes(b"velho")
                def executar(comando, **_):
                    chamadas.append(Path(comando[1]).name)
                    if chamadas[-1] == "doerj_siga.py":
                        recibo = Path(comando[-1])
                        self.assertFalse(recibo.exists())
                        if caso == "malformado":
                            recibo.write_text("ok")
                        elif caso in ("valido", "zip_alterado", "zip_ausente"):
                            zp.write_bytes(b"novo")
                            recibo.write_text(hashlib.sha256(b"novo").hexdigest())
                            if caso == "zip_alterado":
                                zp.write_bytes(b"outro")
                            if caso == "zip_ausente":
                                zp.unlink()
                carregar_siga_e_itens(contexto, executar, {})
                self.assertEqual(chamadas, ["doerj_siga.py"] + (["doerj_siga_itens.py"] if caso == "valido" else []))
                self.assertFalse(any(contexto.trabalho.glob("siga-recibo-*")))

    def test_cli_recebo_somente_depois_commit_contratos(self):
        for resultado in ({"sancoes":1}, {"contratos":1}, {"contratos":1,"sancoes":1}):
            with self.subTest(resultado=resultado), TemporaryDirectory() as tmp:
                p = Path(tmp)
                zp = p / "CONTRATOS.zip"
                zp.write_bytes(b"fixture")
                recibo = p / "recibo"
                con = MagicMock()
                def carregar(*_):
                    self.assertFalse(recibo.exists())
                    return resultado
                with patch.object(sg,"ligar",return_value=con), patch.object(sg,"carregar",side_effect=carregar), patch.object(sys,"argv",["siga","--carregar","--zips",tmp,"--recibo-contratos",str(recibo)]):
                    self.assertEqual(sg.main(),0)
                self.assertEqual(recibo.exists(),"contratos" in resultado)
                if recibo.exists():
                    self.assertEqual(recibo.read_text().strip(),hashlib.sha256(b"fixture").hexdigest())

    def test_carga_real_de_codigo_v4_controla_recibo_por_fonte(self):
        # Mock somente entrada/SQL/rede, recorrer ao carregar V4 real.
        for invalido in ("CONTRATOS", "SANCOES", "formato"):
            with self.subTest(invalido=invalido), TemporaryDirectory() as tmp:
                p=Path(tmp); zp=p/"CONTRATOS.zip"; zp.write_bytes(b"fixture")
                recibo=p/"recibo"; con=MagicMock()
                con.cursor.return_value.__enter__.return_value.fetchone.return_value=None
                rows_c=[{"CPF/CNPJ":"21681325000157","Código do Contrato":"1",
                         "Data Contratação":"31/04/2026" if invalido=="CONTRATOS" else "30/04/2026",
                         "data_extracao":"30/04/2026"}]
                rows_s=[{"CPF/CNPJ":"21681325000157",
                         "Data Final":"31/04/2026" if invalido=="SANCOES" else "30/04/2026",
                         "data_extracao":"30/04/2026"}]
                def abrir(_, chave):
                    if chave == "CONTRATOS" and invalido == "formato":
                        raise ValueError("formato inválido")
                    return rows_c if chave=="CONTRATOS" else rows_s
                with patch.object(sg,"ligar",return_value=con), patch.object(sg,"abrir",side_effect=abrir), patch.object(sg,"ligar_cnpj",return_value=0), patch.object(sg,"conferir_cnpj_texto",return_value=0), patch.object(sg,"registrar_visto",return_value={}), patch.object(sys,"argv",["siga","--carregar","--zips",tmp,"--recibo-contratos",str(recibo)]):
                    self.assertEqual(sg.main(),0)
                self.assertEqual(recibo.exists(),invalido=="SANCOES")
                con.commit.assert_called_once()
                cur=con.cursor.return_value.__enter__.return_value
                cmds=[x.args[0] for x in cur.execute.call_args_list]
                self.assertEqual("DELETE FROM siga_contrato" in cmds,invalido=="SANCOES")
                self.assertEqual("DELETE FROM siga_sancao" in cmds,invalido!="SANCOES")

    def test_cli_falha_de_rede_sem_recibo_mesmo_com_zip_velho(self):
        with TemporaryDirectory() as tmp:
            p=Path(tmp); (p/"CONTRATOS.zip").write_bytes(b"velho")
            recibo=p/"recibo"
            with patch.object(sg,"baixar",side_effect=OSError("rede")), patch.object(sg,"reconferir_sem_siga",return_value=0), patch.object(sys,"argv",["siga","--carregar","--trabalho",tmp,"--recibo-contratos",str(recibo)]):
                self.assertEqual(sg.main(),0)
            self.assertFalse(recibo.exists())

    def test_cron_independentes_continuam_sem_recibo(self):
        with TemporaryDirectory() as tmp:
            contexto=cron_tests.contexto_de_teste(Path(tmp))
            vistos=[]
            _, executar=cron_tests.PipelineTest()._executar_com_marcador(contexto,vistos)
            rodar_pipeline(contexto,executar=executar,backup=lambda _:None,contagens=lambda _:{"atos":1})
            nomes=[nome for nome,_ in vistos]
            self.assertIn("doerj_siga.py",nomes)
            self.assertNotIn("doerj_siga_itens.py",nomes)
            self.assertIn("doerj_siga_licitacoes.py",nomes)
            self.assertIn("doerj_pncp.py",nomes)
