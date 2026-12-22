"""Regressão da recarga histórica: caderno auxiliar ausente não apaga dias válidos nem interrompe o intervalo."""
from contextlib import redirect_stderr
import io
import json
import subprocess
import sys
import tempfile
import unittest
from datetime import date
from pathlib import Path
from unittest.mock import patch

RAIZ = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(RAIZ / "tools"))
import doerj_download  # noqa: E402
import doerj_recarga  # noqa: E402


class RecargaTest(unittest.TestCase):
    def configurar(self, trabalho: Path, inicio: date, fim: date):
        recarga = doerj_recarga.Recarga(RAIZ, trabalho, inicio, fim, sys.executable, {})
        recarga.com_trava = lambda trabalho_na_trava: trabalho_na_trava()
        recarga.derivados_do_mes = lambda a, b: None
        return recarga

    def test_falha_auxiliar_registra_e_segue_o_intervalo(self):
        """Reproduz 11/02/2016: a Parte I veio, a auxiliar falhou e o dia seguinte deve ser processado."""
        inicio, fim = date(2016, 2, 11), date(2016, 2, 12)
        with tempfile.TemporaryDirectory() as tmp:
            recarga = self.configurar(Path(tmp), inicio, fim)
            downloads = []

            def rodar(ferramenta, *args):
                if ferramenta != "doerj_download.py":
                    return None
                dia = date.fromisoformat(str(args[1]))
                downloads.append(dia)
                pdf = recarga.dados / f"{dia:%Y}" / f"{dia:%m}" / f"{dia:%Y-%m-%d}-parte-i-poder-executivo.pdf"
                pdf.parent.mkdir(parents=True, exist_ok=True)
                pdf.write_bytes(b"%PDF-1.4\nconteudo ficticio")
                if dia == inicio:
                    raise subprocess.CalledProcessError(2, ["doerj_download.py"])
                return None

            recarga.rodar = rodar
            self.assertEqual(recarga.tudo(), 2)
            self.assertEqual(downloads, [inicio, fim])
            estado = json.loads(recarga.estado.read_text(encoding="utf-8"))
            self.assertEqual(estado["ultimo_dia"], fim.isoformat())
            self.assertTrue(estado["concluido"])
            self.assertEqual(len(estado["incidentes"]), 1)
            incidente = estado["incidentes"][0]
            self.assertEqual(incidente["dia"], inicio.isoformat())
            self.assertEqual(incidente["etapa"], "download")
            self.assertEqual(incidente["saida"], 2)
            retomada = self.configurar(Path(tmp), inicio, fim)
            self.assertEqual(retomada.retomar(), fim)
            self.assertEqual(retomada.incidentes, estado["incidentes"])

    def test_falha_sem_parte_principal_continua_abortando(self):
        dia = date(2016, 2, 11)
        with tempfile.TemporaryDirectory() as tmp:
            recarga = self.configurar(Path(tmp), dia, dia)

            def rodar(ferramenta, *args):
                raise subprocess.CalledProcessError(1, [ferramenta])

            recarga.rodar = rodar
            with self.assertRaises(subprocess.CalledProcessError):
                recarga.um_dia(dia)
            self.assertFalse(recarga.estado.exists())

    def test_falha_principal_aborta_mesmo_com_outra_parte_principal(self):
        """Uma Parte I válida não mascara a falha de outra Parte I do mesmo dia."""
        dia = date(2024, 1, 15)
        with tempfile.TemporaryDirectory() as tmp:
            recarga = self.configurar(Path(tmp), dia, dia)
            pdf = recarga.dados / f"{dia:%Y}" / f"{dia:%m}" / f"{dia:%Y-%m-%d}-parte-i-poder-executivo.pdf"
            pdf.parent.mkdir(parents=True, exist_ok=True)
            pdf.write_bytes(b"%PDF-1.4\nconteudo ficticio")

            def rodar(ferramenta, *args):
                raise subprocess.CalledProcessError(1, [ferramenta])

            recarga.rodar = rodar
            with self.assertRaises(subprocess.CalledProcessError) as erro:
                recarga.um_dia(dia)
            self.assertEqual(erro.exception.returncode, 1)
            self.assertEqual(recarga.incidentes, [])
            self.assertFalse(recarga.estado.exists())

    def test_dia_sem_edicao_nao_gera_incidente(self):
        dia = date(2016, 2, 13)
        with tempfile.TemporaryDirectory() as tmp:
            recarga = self.configurar(Path(tmp), dia, dia)
            recarga.rodar = lambda ferramenta, *args: None
            self.assertEqual(recarga.um_dia(dia), 0)
            self.assertEqual(recarga.incidentes, [])


class DownloadTest(unittest.TestCase):
    def executar(self, cadernos, guid_invalido):
        dia = date(2016, 2, 11)

        class IoerjFalso:
            def cadernos(self, quando):
                return cadernos

            def pdf(self, guid):
                if guid == guid_invalido:
                    raise ValueError("veio text/html em vez de PDF, 57 bytes")
                return b"%PDF" + b"0" * doerj_download.TAMANHO_MINIMO

        detalhes = {}
        with tempfile.TemporaryDirectory() as tmp:
            with patch("doerj_download.Ioerj", return_value=IoerjFalso()):
                with redirect_stderr(io.StringIO()):
                    contagens = doerj_download.baixar(
                        dia, dia, Path(tmp), False, 0, detalhes=detalhes
                    )
        return contagens, detalhes

    def test_so_falha_auxiliar_gera_saida_dois(self):
        cadernos = [
            ("Parte I (Poder Executivo)", "principal-ok"),
            ("Parte IB (Tribunal de Contas)", "auxiliar-invalida"),
        ]
        contagens, detalhes = self.executar(cadernos, "auxiliar-invalida")
        self.assertEqual(contagens, (1, 0, 1))
        self.assertEqual(detalhes, {"principais": 0})
        self.assertEqual(
            doerj_download.codigo_saida(contagens[2], detalhes["principais"]),
            doerj_download.SAIDA_FALHA_AUXILIAR,
        )

    def test_uma_de_duas_partes_principais_invalida_gera_saida_um(self):
        cadernos = [
            ("Parte I (Poder Executivo)", "principal-ok"),
            ("Parte I (Poder Executivo)", "principal-invalida"),
        ]
        contagens, detalhes = self.executar(cadernos, "principal-invalida")
        self.assertEqual(contagens, (1, 0, 1))
        self.assertEqual(detalhes, {"principais": 1})
        self.assertEqual(
            doerj_download.codigo_saida(contagens[2], detalhes["principais"]),
            doerj_download.SAIDA_FALHA_PRINCIPAL,
        )
    def test_cli_em_subprocesso_distingue_sucesso_auxiliar_principal_e_listagem(self):
        """O entrypoint real devolve 0/1/2; só a rede é substituída por respostas fictícias."""
        programa = r'''
import sys
from unittest.mock import patch
import doerj_download as d

modo, destino = sys.argv[1:3]

class IoerjFalso:
    def cadernos(self, quando):
        if modo == "listagem":
            raise RuntimeError("falha fictícia de listagem")
        cadernos = [("Parte I (Poder Executivo)", "principal-ok")]
        if modo == "auxiliar":
            cadernos.append(("Parte IB (Tribunal de Contas)", "invalida"))
        elif modo == "principal":
            cadernos.append(("Parte I (Poder Executivo)", "invalida"))
        return cadernos

    def pdf(self, guid):
        if guid == "invalida":
            raise ValueError("veio text/html em vez de PDF, 57 bytes")
        return b"%PDF" + b"0" * d.TAMANHO_MINIMO

with patch.object(d, "Ioerj", return_value=IoerjFalso()):
    sys.argv = ["doerj_download.py", "--inicio", "2016-02-11", "--destino", destino]
    raise SystemExit(d.main())
'''
        with tempfile.TemporaryDirectory() as tmp:
            for modo, esperado in (("sucesso", 0), ("auxiliar", 2), ("principal", 1), ("listagem", 1)):
                with self.subTest(modo=modo):
                    resultado = subprocess.run(
                        [sys.executable, "-c", programa, modo, str(Path(tmp) / modo)],
                        cwd=RAIZ / "tools", capture_output=True, text=True, encoding="utf-8",
                    )
                    self.assertEqual(resultado.returncode, esperado, resultado.stdout + resultado.stderr)


if __name__ == "__main__":
    unittest.main()
