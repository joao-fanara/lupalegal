"""Regressão da recarga histórica: caderno auxiliar ausente não apaga dias válidos nem interrompe o intervalo."""
from contextlib import redirect_stderr
import base64
import io
import hashlib
import json
import subprocess
import sys
import tempfile
import time
import unittest
from datetime import date
from pathlib import Path
from unittest.mock import patch

RAIZ = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(RAIZ / "tools"))
import doerj_download  # noqa: E402
import doerj_calendario  # noqa: E402
import doerj_recarga  # noqa: E402


class RecargaTest(unittest.TestCase):
    def configurar(self, trabalho: Path, inicio: date, fim: date):
        recarga = doerj_recarga.Recarga(RAIZ, trabalho, inicio, fim, sys.executable, {})
        recarga.com_trava = lambda trabalho_na_trava: trabalho_na_trava()
        recarga.derivados_do_mes = lambda a, b: None
        return recarga

    def pdf_falso(self, raiz, dia, *, ficha=True, erro_sha=False):
        pdf = Path(raiz) / f"{dia:%Y}" / f"{dia:%m}" / f"{dia:%Y-%m-%d}-parte-i-poder-executivo.pdf"
        pdf.parent.mkdir(parents=True, exist_ok=True)
        corpo = b"%PDF-1.4" + b"x" * doerj_download.TAMANHO_MINIMO
        pdf.write_bytes(corpo)
        guid = "GUID-DA-LISTAGEM-TESTE"
        if ficha:
            pdf.with_suffix(".json").write_text(json.dumps({
                "guid": guid, "data_pub": dia.isoformat(), "bytes": len(corpo),
                "sha256": "incorreto" if erro_sha else hashlib.sha256(corpo).hexdigest(),
                "url_pdf": f"{doerj_download.BASE}/mostra_edicao.php?k={doerj_download.chave(guid)}",
            }), encoding="utf-8")
        return pdf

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
                self.pdf_falso(args[-1], dia)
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

    def test_arquivo_residual_nao_pode_justificar_falha_auxiliar(self):
        dia = date(2016, 2, 11)
        with tempfile.TemporaryDirectory() as tmp:
            recarga = self.configurar(Path(tmp), dia, dia)
            velho = self.pdf_falso(recarga.dados, dia)
            def rodar(ferramenta, *args):
                self.assertNotEqual(Path(args[-1]), recarga.dados)
                raise subprocess.CalledProcessError(2, [ferramenta])
            recarga.rodar = rodar
            with self.assertRaises(subprocess.CalledProcessError):
                recarga.um_dia(dia)
            self.assertTrue(velho.is_file(), "não apagar evidência de tentativa anterior")

    def test_download_fresco_exige_ficha_e_sha(self):
        dia = date(2016, 2, 11)
        for modo in ("sem ficha", "SHA divergente"):
            with self.subTest(modo=modo), tempfile.TemporaryDirectory() as tmp:
                recarga = self.configurar(Path(tmp), dia, dia)
                def rodar(ferramenta, *args):
                    self.assertEqual(ferramenta, "doerj_download.py")
                    self.pdf_falso(args[-1], dia, ficha=modo != "sem ficha", erro_sha=modo == "SHA divergente")
                    raise subprocess.CalledProcessError(2, [ferramenta])
                recarga.rodar = rodar
                with self.assertRaisesRegex(RuntimeError, "sem comprovação"):
                    recarga.um_dia(dia)
                self.assertFalse(recarga.incidentes)

    def test_derivados_interrompidos_no_fim_do_mes_sao_refeitos(self):
        inicio, fim = date(2016, 2, 29), date(2016, 3, 1)
        with tempfile.TemporaryDirectory() as tmp:
            recarga = self.configurar(Path(tmp), inicio, fim)
            recarga.um_dia = lambda dia: 1
            def interromper(*args):
                raise RuntimeError("interrompido")
            recarga.derivados_do_mes = interromper
            recarga.rodar = lambda *args: None
            with self.assertRaisesRegex(RuntimeError, "interrompido"):
                recarga.tudo()
            anterior = json.loads(recarga.estado.read_text())
            self.assertEqual(anterior["ultimo_dia"], inicio.isoformat())
            self.assertNotIn("derivados", anterior)
            retomada = self.configurar(Path(tmp), inicio, fim)
            dias_lidos, meses = [], []
            retomada.um_dia = lambda dia: dias_lidos.append(dia) or 1
            retomada.derivados_do_mes = lambda a, b: meses.append((a, b))
            retomada.rodar = lambda *args: None
            self.assertEqual(retomada.tudo(), 2)
            self.assertEqual(dias_lidos, [fim])
            self.assertEqual(meses, [(inicio, inicio), (fim, fim)])
            self.assertEqual(retomada.tudo(), 2)
            self.assertEqual(dias_lidos, [fim])

    def test_estado_legado_preserva_incidentes_e_proximo_dia(self):
        inicio, fim = date(2015, 1, 1), date(2026, 12, 17)
        with tempfile.TemporaryDirectory() as tmp:
            r = self.configurar(Path(tmp), inicio, fim)
            incidente = {"dia": "2016-02-09", "etapa": "download", "saida": 2}
            r.estado.parent.mkdir(parents=True)
            r.estado.write_text(json.dumps({"ultimo_dia": "2016-02-10", "pdfs": 300, "incidentes": [incidente]}))
            self.assertEqual(r.retomar(), date(2016, 2, 10))
            self.assertEqual(r.pdfs_feitos, 300)
            self.assertEqual(r.incidentes, [incidente])

    def test_estado_invalido_aborta_sem_recomecar(self):
        dia = date(2016, 2, 11)
        for bruto in ("{", "[]", '{"ultimo_dia":"2016-02-10"}'):
            with self.subTest(bruto=bruto), tempfile.TemporaryDirectory() as tmp:
                r = self.configurar(Path(tmp), dia, dia)
                r.estado.parent.mkdir(parents=True)
                r.estado.write_text(bruto)
                r.um_dia = lambda d: self.fail("não deve processar")
                with self.assertRaisesRegex(RuntimeError, "Estado da recarga inválido"):
                    r.tudo()
                self.assertEqual(r.estado.read_text(), bruto)

    def test_falha_na_troca_atomica_preserva_estado(self):
        dia = date(2016, 2, 11)
        with tempfile.TemporaryDirectory() as tmp:
            r = self.configurar(Path(tmp), dia, dia)
            r.marcar(dia, pdfs=1)
            original = r.estado.read_bytes()
            with patch.object(Path, "replace", side_effect=OSError("falha de gravação")):
                with self.assertRaises(OSError):
                    r.marcar(dia, pdfs=2)
            self.assertEqual(r.estado.read_bytes(), original)
            self.assertEqual(list(r.estado.parent.iterdir()), [r.estado])

    def test_recarga_so_autoriza_ausencia_no_dia_conferido(self):
        inicio, fim = date(2016, 2, 13), date(2016, 2, 14)
        with tempfile.TemporaryDirectory() as tmp:
            r = self.configurar(Path(tmp), inicio, fim)
            r.dias_sem_edicao = frozenset([inicio])
            flags = []
            r.rodar = lambda ferramenta, *args: flags.append("--sem-edicao-confirmada" in args)
            self.assertEqual(r.um_dia(inicio), 0)
            self.assertEqual(r.um_dia(fim), 0)
            self.assertEqual(flags, [True, False])

    def test_recarga_entrega_a_trava_de_guid_ao_carregador(self):
        dia = date(2024, 1, 15)
        with tempfile.TemporaryDirectory() as tmp:
            recarga = self.configurar(Path(tmp), dia, dia)
            chamadas = []

            def rodar(ferramenta, *args):
                chamadas.append((ferramenta, args))
                if ferramenta == "doerj_download.py":
                    self.pdf_falso(args[-1], dia)

            recarga.rodar = rodar
            self.assertEqual(recarga.um_dia(dia), 1)
            carga = [args for ferramenta, args in chamadas if ferramenta == "doerj_carregar.py"]
            self.assertEqual(len(carga), 1)
            self.assertIn("--trava-guid-oficial", carga[0])
            dados_usados = Path(carga[0][carga[0].index("--pdf") + 1])
            self.assertNotEqual(dados_usados, recarga.dados)
            self.assertEqual(list(recarga.dados.iterdir()), [])
            self.assertEqual(list(recarga.extraido.iterdir()), [])

    def test_lote_para_no_fim_do_mes_e_continua_dali(self):
        inicio, fim = date(2016, 1, 30), date(2016, 3, 2)
        with tempfile.TemporaryDirectory() as tmp:
            def rodada(parar_em):
                r = doerj_recarga.Recarga(RAIZ, Path(tmp), inicio, fim, sys.executable, {}, None, parar_em)
                chamadas = []
                r.com_trava = lambda f: f()
                r.um_dia = lambda d: chamadas.append(d.isoformat()) or 0
                r.derivados_do_mes = lambda a, b: chamadas.append("derivados")
                r.rodar = lambda ferramenta, *args: chamadas.append(args[0]) if ferramenta == "doerj_lote.py" else None
                r.tudo()
                return chamadas, json.loads(r.estado.read_text(encoding="utf-8"))
            chamadas, estado = rodada(date(2016, 1, 31))
            self.assertEqual(chamadas, ["guardar", "2016-01-30", "2016-01-31", "derivados", "fechar"])
            self.assertEqual(estado["ultimo_dia"], "2016-01-31")
            self.assertFalse(estado.get("concluido"))
            chamadas, estado = rodada(None)
            self.assertEqual(chamadas[:2], ["guardar", "2016-02-01"])
            self.assertEqual(chamadas[-4:], ["2016-03-01", "2016-03-02", "derivados", "fechar"])
            self.assertTrue(estado["concluido"])
        with self.assertRaises(ValueError):
            doerj_recarga.Recarga(RAIZ, Path("."), inicio, fim, sys.executable, {}, None, date(2016, 2, 15))

    def test_data_retida_nao_e_processada_e_fica_como_incidente(self):
        inicio, fim = date(2018, 6, 14), date(2018, 6, 16)
        with tempfile.TemporaryDirectory() as tmp:
            recarga = self.configurar(Path(tmp), inicio, fim)
            recarga.retidas = frozenset([date(2018, 6, 15)])
            recarga.rodar = lambda *args: None
            feitos = []
            recarga.um_dia = lambda d: feitos.append(d.day) or 1
            self.assertEqual(recarga.tudo(), 2)
            self.assertEqual(feitos, [14, 16])
            incidentes = json.loads(recarga.estado.read_text(encoding="utf-8"))["incidentes"]
            self.assertEqual([(i["dia"], i["etapa"]) for i in incidentes], [("2018-06-15", "retida")])
            self.assertEqual(recarga.codigo_de_saida(), 3)

    def test_edicao_sem_materia_vira_incidente_e_nao_sucesso_calado(self):
        """PDF íntegro com zero matérias não é carregado; o dia segue, mas a falta fica no estado e na saída do CLI."""
        dia = date(2024, 1, 15)
        for conteudo, esperados in (("", 1), ('{"id_ioerj": "1000001"}\n', 0)):
            with self.subTest(conteudo=conteudo), tempfile.TemporaryDirectory() as tmp:
                recarga = self.configurar(Path(tmp), dia, dia)

                def rodar(ferramenta, *args):
                    if ferramenta == "doerj_download.py":
                        self.pdf_falso(args[-1], dia)
                    elif ferramenta == "doerj_extrair.py":
                        (Path(args[-1]) / f"{Path(args[0]).stem}.jsonl").write_text(conteudo, encoding="utf-8")

                recarga.rodar = rodar
                recarga.tudo()
                estado = json.loads(recarga.estado.read_text(encoding="utf-8"))
                achados = [i for i in estado.get("incidentes", []) if i["etapa"] == "extracao"]
                self.assertEqual(len(achados), esperados)
                self.assertEqual(recarga.codigo_de_saida(), 3 if esperados else 0)

    def test_trava_da_recarga_e_exclusiva_e_liberada_apos_excecao(self):
        with tempfile.TemporaryDirectory() as tmp:
            caminho = Path(tmp) / "recarga.lock"
            with doerj_recarga.trava_da_recarga(caminho):
                with self.assertRaisesRegex(doerj_recarga.RecargaEmAndamento, "outra recarga histórica"):
                    with doerj_recarga.trava_da_recarga(caminho):
                        self.fail("a segunda trava não deveria entrar")
            with self.assertRaisesRegex(RuntimeError, "falha fictícia"):
                with doerj_recarga.trava_da_recarga(caminho):
                    raise RuntimeError("falha fictícia")
            with doerj_recarga.trava_da_recarga(caminho):
                self.assertTrue(caminho.is_file())

    def test_trava_da_recarga_e_exclusiva_entre_processos(self):
        with tempfile.TemporaryDirectory() as tmp:
            lock = Path(tmp) / "recarga.lock"
            pronto, liberar = Path(tmp) / "pronto", Path(tmp) / "liberar"
            programa = "\n".join([
                "import sys, time",
                "from pathlib import Path",
                "sys.path.insert(0, str(Path(sys.argv[1]) / 'tools'))",
                "from doerj_recarga import trava_da_recarga",
                "with trava_da_recarga(Path(sys.argv[2])):",
                "    Path(sys.argv[3]).write_text('pronto', encoding='utf-8')",
                "    while not Path(sys.argv[4]).exists():",
                "        time.sleep(0.02)",
            ])
            filho = subprocess.Popen(
                [sys.executable, "-c", programa, str(RAIZ), str(lock), str(pronto), str(liberar)],
                cwd=RAIZ, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True,
            )
            try:
                limite = time.monotonic() + 10
                while not pronto.exists() and filho.poll() is None and time.monotonic() < limite:
                    time.sleep(0.02)
                self.assertTrue(pronto.exists(), filho.communicate(timeout=5) if filho.poll() is not None else "filho sem sinal")
                with self.assertRaisesRegex(doerj_recarga.RecargaEmAndamento, "outra recarga histórica"):
                    with doerj_recarga.trava_da_recarga(lock):
                        self.fail("o processo pai não deveria entrar na trava do filho")
            finally:
                liberar.write_text("liberar", encoding="utf-8")
                filho.communicate(timeout=15)
            self.assertEqual(filho.returncode, 0)
            with doerj_recarga.trava_da_recarga(lock):
                self.assertTrue(lock.is_file())


class CalendarioTest(unittest.TestCase):
    def calendario(self, *, falta=None, data_do_link="20160211"):
        token = base64.b64encode(data_do_link.encode()).decode()
        cels = [f'<td class="dia">{n}</td>' if n != 11 else
                f'<td class="dialink"><a href="do_seleciona_edicao.php?data={token}">{n}</a></td>'
                for n in range(1, 30) if n != falta]
        return ('<div class="titulosecao">Ano de 2016</div><table class="calendario">'
                '<td class="mes"><b>Fevereiro</b></td>' + "".join(cels) + "</table>").encode()

    def validar(self, bruto, sha=None):
        with tempfile.TemporaryDirectory() as tmp:
            p = Path(tmp) / "calendario.html"
            p.write_bytes(bruto)
            return doerj_calendario.sem_edicao_confirmada(
                p, sha or hashlib.sha256(bruto).hexdigest(), date(2016, 2, 11), date(2016, 2, 13))

    def test_calendario_conferido_limitado_a_janela(self):
        self.assertEqual(self.validar(self.calendario()), {date(2016, 2, 12), date(2016, 2, 13)})

    def test_calendario_rejeita_sha_ausencia_e_data_do_link_trocada(self):
        for kwargs, regex in (({"sha": "0" * 64}, "SHA-256"), ({}, "mês incompleto"), ({}, "não corresponde")):
            if regex == "mês incompleto":
                bruto = self.calendario(falta=12)
            elif regex == "não corresponde":
                bruto = self.calendario(data_do_link="20160212")
            else:
                bruto = self.calendario()
            with self.subTest(regex=regex), self.assertRaisesRegex(ValueError, regex):
                self.validar(bruto, **kwargs)

class DownloadTest(unittest.TestCase):
    def test_pdf_aceita_cabecalho_minusculo_sem_frouxar_metadados(self):
        ioerj = doerj_download.Ioerj()
        pdf = b"%PDF" + b"x" * doerj_download.TAMANHO_MINIMO
        with patch.object(ioerj, "_buscar", return_value=(pdf, {"content-type": "application/pdf"})):
            self.assertEqual(ioerj.pdf("x"), pdf)
        for body, headers in ((pdf, {}), (pdf, {"content-type": "text/html"}),
                              (b"html", {"content-type": "application/pdf"}),
                              (b"%PDF", {"content-type": "application/pdf"})):
            with self.subTest(headers=headers, size=len(body)):
                with patch.object(ioerj, "_buscar", return_value=(body, headers)):
                    with self.assertRaises(ValueError):
                        ioerj.pdf("x")

    def test_listagem_historica_estrita_nao_aceita_vazio_ou_link_invalido(self):
        dia = date(2016, 2, 13)
        ioerj = doerj_download.Ioerj(listagem_estrita=True)
        for corpo in (b"", b'<div id="xo-content">Data nao encontrada ou sem permissao</div>',
                      b'<a href="mostra_edicao.php?session=malformado">Parte I</a>'):
            with self.subTest(corpo=corpo), patch.object(ioerj, "_buscar", return_value=(corpo, {})):
                with self.assertRaisesRegex(ValueError, "listagem"):
                    ioerj.cadernos(dia)
        normal = doerj_download.Ioerj()
        with patch.object(normal, "_buscar", return_value=(b"legado sem links", {})):
            self.assertEqual(normal.cadernos(dia), [])

    def test_listagem_estrita_aceita_guid_do_ioerj_e_recusa_link_parcial(self):
        dia = date(2016, 2, 11)
        ioerj = doerj_download.Ioerj(listagem_estrita=True)
        guid = "B8EA790C-E3E3-4518-BD90-0E237E54B7CA"
        token = guid.encode("ascii")
        for _ in range(3):
            token = base64.b64encode(token)
        link = b'<a href="mostra_edicao.php?session=' + token + b'">Parte I (Poder Executivo)</a>'
        with patch.object(ioerj, "_buscar", return_value=(link, {})):
            self.assertEqual(ioerj.cadernos(dia), [("Parte I (Poder Executivo)", guid)])
        for corpo in (link + link, link + b"<a href='mostra_edicao.php?session=parcial'>Parte I</a>"):
            with self.subTest(corpo=corpo), patch.object(ioerj, "_buscar", return_value=(corpo, {})):
                with self.assertRaisesRegex(ValueError, "listagem"):
                    ioerj.cadernos(dia)

    def test_ausencia_so_com_calendario_e_pagina_esperada(self):
        dia = date(2016, 2, 13)
        verificado = doerj_download.Ioerj(listagem_estrita=True, sem_edicao_confirmada=True)
        oficial = ('<div id="xo-content">Você não possui permissão para visualizar esta data '
                   'ou a data não foi encontrada.\n</div>').encode()
        with patch.object(verificado, "_buscar", return_value=(oficial, {})):
            self.assertEqual(verificado.cadernos(dia), [])
        for pagina, regex in ((b"404 generico", "inesperada"),
                              (b'<a href="mostra_edicao.php?session=x">Parte I</a>', "diverge")):
            with self.subTest(regex=regex), patch.object(verificado, "_buscar", return_value=(pagina, {})):
                with self.assertRaisesRegex(ValueError, regex):
                    verificado.cadernos(dia)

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
