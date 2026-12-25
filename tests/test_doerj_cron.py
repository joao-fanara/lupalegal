from contextlib import nullcontext, redirect_stderr, redirect_stdout
from datetime import date, datetime, timedelta
import gzip
import hashlib
import io
import json
import os
import shutil
import subprocess
import sys
import unittest
from pathlib import Path
from tempfile import TemporaryDirectory
from unittest import TestCase, skipIf
from unittest.mock import patch
from zoneinfo import ZoneInfo

from tools.doerj_cron import (
    Banco,
    Contexto,
    ExecucaoEmAndamento,
    Resultado,
    argumentos,
    arquivo_cnf,
    checar_ambiente,
    consultar_contagens,
    fazer_backup,
    gravar_estado,
    janela_padrao,
    passos_da_leitura,
    jsonls_dos_pdfs,
    ler_banco,
    limpar_antigos,
    main,
    pdfs_da_janela,
    rodar_pipeline,
    trava_exclusiva,
)


def contexto_de_teste(raiz: Path) -> Contexto:
    return Contexto(
        raiz=raiz,
        trabalho=raiz / "trabalho",
        inicio=date(2026, 9, 24),
        fim=date(2026, 9, 24),
        python="python",
        ambiente={},
    )


class JanelaTest(TestCase):
    def test_usa_data_do_rio_e_inclui_tres_dias_anteriores(self):
        agora = datetime(2026, 9, 24, 2, 0, tzinfo=ZoneInfo("UTC"))

        self.assertEqual(
            janela_padrao(agora),
            (date(2026, 9, 20), date(2026, 9, 23)),
        )

    def test_seleciona_so_pdfs_do_executivo_dentro_da_janela(self):
        with TemporaryDirectory() as tmp:
            dados = Path(tmp)
            mes = dados / "2026" / "09"
            mes.mkdir(parents=True)
            esperados = [
                "2026-09-21-parte-i-poder-executivo.pdf",
                "2026-09-22-parte-i-poder-executivo.pdf",
                "2026-09-22-parte-i-poder-executivo-2.pdf",
            ]
            ignorados = [
                "2026-09-22-parte-ii-poder-legislativo.pdf",
                "2026-09-18-parte-i-poder-executivo.pdf",
            ]
            for nome in esperados + ignorados:
                (mes / nome).write_bytes(b"%PDF-1.7")

            encontrados = pdfs_da_janela(
                dados, date(2026, 9, 20), date(2026, 9, 23)
            )

            self.assertEqual([p.name for p in encontrados], esperados)
            self.assertEqual(
                [p.name for p in jsonls_dos_pdfs(encontrados, dados / "extraido")],
                [Path(nome).stem + ".jsonl" for nome in esperados],
            )


class PipelineTest(TestCase):
    def test_ordena_etapas_e_faz_backup_antes_da_carga(self):
        chamadas = []
        comandos = {}

        def executar(comando, **_):
            nome = Path(comando[1]).name
            chamadas.append(nome)
            comandos[nome] = [str(x) for x in comando[2:]]
            if nome == "doerj_siga.py":
                zp = contexto.trabalho / "siga" / "CONTRATOS.zip"
                zp.parent.mkdir(parents=True, exist_ok=True)
                zp.write_bytes(b"fixture")
                Path(comando[-1]).write_text(hashlib.sha256(b"fixture").hexdigest()+"\n", encoding="ascii")
            if nome == "doerj_download.py":
                pdf = (
                    contexto.dados
                    / "2026"
                    / "09"
                    / "2026-09-24-parte-i-poder-executivo.pdf"
                )
                pdf.parent.mkdir(parents=True, exist_ok=True)
                pdf.write_bytes(b"%PDF-1.7" + b"x" * 11000)
            if nome == "doerj_extrair.py":
                contexto.extraido.mkdir(parents=True, exist_ok=True)
                (
                    contexto.extraido
                    / "2026-09-24-parte-i-poder-executivo.jsonl"
                ).write_text('{"id_ioerj":"1"}\n', encoding="utf-8")

        def backup(_):
            chamadas.append("backup")

        with TemporaryDirectory() as tmp:
            contexto = contexto_de_teste(Path(tmp))
            resultado = rodar_pipeline(
                contexto,
                executar=executar,
                backup=backup,
                contagens=lambda _: {"atos": 1, "edicoes": 1},
            )

        self.assertEqual(
            chamadas,
            [
                "doerj_download.py",
                "doerj_extrair.py",
                "doerj_temas.py",
                "backup",
                "doerj_carregar.py",
                "doerj_titulares.py",
                "doerj_relacoes.py",
                "doerj_prazos.py",
                "doerj_contratacoes.py",
                "doerj_siga.py",
                "doerj_siga_itens.py",
                "doerj_siga_licitacoes.py",
                "doerj_confirmar_cnpj.py",
                "doerj_cgu.py",
                "doerj_alerj_emendas.py",
                "doerj_alerj_cadim.py",
                "doerj_alerj_contratos.py",
                "doerj_alerj_licitacoes.py",
                "doerj_tcerj.py",
                "doerj_tcerj_dispositivo.py",
                "doerj_pncp.py",
                "doerj_pncp_contratos.py",
                "doerj_acordos.py",
                "doerj_entidade_cargo.py",
                "doerj_creditos.py",
                "doerj_credito_decretos.py",
                "doerj_creditos.py",
                "doerj_credito_nomes.py",
                "doerj_pessoal.py",
                "doerj_conferir_auto.py",
                "aquecer_interno.php",
                "aquecer_alertas.php",
                "aquecer_alertas.php",
                "aquecer_alertas.php",
                "aquecer_alertas.php",
                "aquecer_alertas.php",
                "aquecer_alertas.php",
                "leitura_casos.php",
                "boletim_siga.php",
            ],
        )
        # Pessoal: um PDF por processo, gravando no banco; a conferência automática vem depois.
        self.assertEqual(comandos["doerj_pessoal.py"][-1], "--gravar")
        self.assertEqual(comandos["doerj_conferir_auto.py"], ["--gravar"])
        # O decreto de crédito relê só o ano da janela, pelo mesmo limite de CPU.
        self.assertEqual(comandos["doerj_credito_decretos.py"],
                         ["--carregar", "--desde", str(contexto.inicio.year)])
        self.assertEqual(resultado.contagens["atos"], 1)
        # As relações olham só a janela: recalcular o acervo inteiro (883 mil
        # atos) passa dos 120 s de CPU que a HostGator dá a um processo, e ele
        # morria com SIGKILL todo dia desde 29/09/2026.
        self.assertEqual(comandos["doerj_relacoes.py"],
                         ["--desde", contexto.inicio.isoformat()])
        self.assertEqual(comandos["doerj_contratacoes.py"],
                         ["--carregar", "--desde", contexto.inicio.isoformat()])
        # SIGA: baixa as extrações do dia na pasta de trabalho; se o site falhar, mantém os dados anteriores.
        self.assertEqual(comandos["doerj_siga.py"][:-1], ["--carregar", "--trabalho", str(contexto.trabalho / "siga"), "--recibo-contratos"])
        self.assertEqual(Path(comandos["doerj_siga.py"][-1]).name, "contratos.sha256")
        self.assertFalse(Path(comandos["doerj_siga.py"][-1]).exists())
        # Licitações e participantes do SIGA: carga em fatias, que só roda se a última tem 6 dias ou mais.
        self.assertEqual(comandos["doerj_siga_itens.py"], ["--carregar", "--zip", str(contexto.trabalho / "siga" / "CONTRATOS.zip")])
        self.assertEqual(comandos["doerj_siga_licitacoes.py"], ["--carregar", "--trabalho", str(contexto.trabalho / "siga-licitacoes")])
        # A produção retirou estes dois passos; a reconciliação não os reintroduz.
        self.assertNotIn("doerj_siga_lances.py", chamadas)
        self.assertNotIn("doerj_responsabilizacao.py", chamadas)
        self.assertEqual(comandos["doerj_cgu.py"], ["--carregar", "--trabalho", str(contexto.trabalho / "cgu")])
        self.assertEqual(comandos["doerj_alerj_emendas.py"], ["--carregar"])
        self.assertEqual(comandos["doerj_alerj_cadim.py"], ["--carregar"])
        self.assertEqual(comandos["doerj_alerj_contratos.py"], ["--carregar"])
        self.assertEqual(comandos["doerj_alerj_licitacoes.py"], ["--carregar"])
        # TCE-RJ: lote de 600 raízes e no máximo 25 minutos por rodada, para caber no tempo do cron.
        self.assertEqual(comandos["doerj_tcerj.py"], ["--carregar", "--lote", "600", "--minutos", "25"])
        # Leitura do dispositivo: teto de 50 chamadas ao modelo por execução; chave em arquivo fora do git, na pasta de trabalho.
        self.assertEqual(comandos["doerj_tcerj_dispositivo.py"], ["--ler", "--lote", "80", "--max-chamadas", "50", "--minutos", "20",
                                                                  "--chave-arquivo", str(contexto.trabalho / "anthropic.env")])
        # Listas pesadas do painel e base do método de leitura, cada uma num processo; 24/09/2026 é quinta-feira: só o diário.
        self.assertEqual(comandos["aquecer_alertas.php"], ["eventos"])  # o último dos seis: a leitura por evento (RF-EVT), depois da por órgão (RF-ORG)
        self.assertEqual(comandos["leitura_casos.php"], ["--diario"])
        # Boletim diário do SIGA (RF-CGE-5): sem argumento (usa o dia da última carga) e por último, para uma falha dele não cortar nenhum passo.
        self.assertEqual(comandos["boletim_siga.php"], [])
        self.assertEqual(comandos["doerj_pncp.py"], ["--carregar"])
        self.assertEqual(comandos["doerj_pncp_contratos.py"], ["--carregar"])
        # A confirmação de CNPJ grava (--aplicar) e vem logo depois do SIGA, que ela consulta.
        self.assertEqual(comandos["doerj_confirmar_cnpj.py"], ["--aplicar"])
        # Benefícios fiscais: baixa e carga das duas fontes, depois da confirmação de CNPJ.
        # A capa de cada PDF da janela, gravando quem comandava cada pasta.
        self.assertEqual(comandos["doerj_titulares.py"][-1], "--gravar")
        # A entidade dos cargos (filtro "SECTI" da busca) também só da janela.
        self.assertEqual(comandos["doerj_entidade_cargo.py"],
                         ["--carregar", "--desde", contexto.inicio.isoformat()])

    def _executar_com_marcador(self, contexto, vistos, falhar_em=None):
        marcador = contexto.trabalho / "cache" / "aquecendo"

        def executar(comando, **_):
            nome = Path(comando[1]).name
            vistos.append((nome, marcador.exists()))
            if nome == "doerj_download.py":
                pdf = contexto.dados / "2026" / "09" / "2026-09-24-parte-i-poder-executivo.pdf"
                pdf.parent.mkdir(parents=True, exist_ok=True)
                pdf.write_bytes(b"%PDF-1.7" + b"x" * 11000)
            if nome == "doerj_extrair.py":
                contexto.extraido.mkdir(parents=True, exist_ok=True)
                (contexto.extraido / "2026-09-24-parte-i-poder-executivo.jsonl").write_text('{"id_ioerj":"1"}\n', encoding="utf-8")
            if nome == falhar_em:
                raise RuntimeError("falha de teste")

        return marcador, executar

    def test_marcador_de_aquecimento_cobre_da_carga_ao_ultimo_aquecimento(self):
        vistos = []
        with TemporaryDirectory() as tmp:
            contexto = contexto_de_teste(Path(tmp))
            marcador, executar = self._executar_com_marcador(contexto, vistos)
            rodar_pipeline(contexto, executar=executar, backup=lambda _: None, contagens=lambda _: {"atos": 1})
            por_nome = {}
            for nome, existe in vistos:
                por_nome.setdefault(nome, []).append(existe)
            self.assertEqual(por_nome["doerj_extrair.py"], [False])
            self.assertEqual(por_nome["doerj_carregar.py"], [True])
            self.assertTrue(all(por_nome["aquecer_alertas.php"]))
            self.assertTrue(all(por_nome["aquecer_interno.php"]))
            self.assertEqual(por_nome["boletim_siga.php"], [False])
            self.assertFalse(marcador.exists())

    def test_marcador_some_se_o_cron_falha(self):
        vistos = []
        with TemporaryDirectory() as tmp:
            contexto = contexto_de_teste(Path(tmp))
            marcador, executar = self._executar_com_marcador(contexto, vistos, falhar_em="doerj_relacoes.py")
            with self.assertRaises(RuntimeError):
                rodar_pipeline(contexto, executar=executar, backup=lambda _: None, contagens=lambda _: {})
            self.assertIn(("doerj_relacoes.py", True), vistos)
            self.assertFalse(marcador.exists())

    def test_segunda_feira_roda_a_ia_depois_do_diario_e_antes_do_semanal(self):
        chamadas, comandos = [], {}

        def executar(comando, **_):
            nome = Path(comando[1]).name
            chamadas.append((nome, [str(x) for x in comando[2:]]))
            comandos[nome] = [str(x) for x in comando[2:]]
            if nome == "doerj_download.py":
                pdf = contexto.dados / "2026" / "12" / "2026-12-14-parte-i-poder-executivo.pdf"
                pdf.parent.mkdir(parents=True, exist_ok=True)
                pdf.write_bytes(b"%PDF-1.7" + b"x" * 11000)
            if nome == "doerj_extrair.py":
                contexto.extraido.mkdir(parents=True, exist_ok=True)
                (contexto.extraido / "2026-12-14-parte-i-poder-executivo.jsonl").write_text('{"id_ioerj":"1"}\n', encoding="utf-8")

        with TemporaryDirectory() as tmp:
            contexto = Contexto(raiz=Path(tmp), trabalho=Path(tmp) / "trabalho", inicio=date(2026, 12, 14), fim=date(2026, 12, 14), python="python", ambiente={})
            rodar_pipeline(contexto, executar=executar, backup=lambda _: None, contagens=lambda _: {"atos": 1, "edicoes": 1})

        self.assertIn(("aquecer_alertas.php", ["eventos-candidatos"]), chamadas)   # candidatos a evento só na segunda-feira, antes do semanal
        leitura = [(n, a) for n, a in chamadas if n in ("leitura_casos.php", "leitura_ia.py")]
        self.assertEqual(leitura, [
            ("leitura_casos.php", ["--diario"]),
            ("leitura_ia.py", ["--lote", "30", "--max-chamadas", "60", "--chave-arquivo", str(contexto.trabalho / "anthropic.env")]),
            ("leitura_casos.php", ["--semanal", "2026-W50"]),
        ])

    def test_passos_da_leitura_por_data(self):
        self.assertEqual(passos_da_leitura(date(2026, 9, 24)), [["--diario"]])
        # Segunda-feira 14/12/2026: semana ISO anterior (07 a 13/12) é a 2026-W50.
        self.assertEqual(passos_da_leitura(date(2026, 12, 14)), [["--diario"], ["--semanal", "2026-W50"]])
        # Dia 1 (quarta, 01/12/2026): mensal de novembro.
        self.assertEqual(passos_da_leitura(date(2026, 12, 1)), [["--diario"], ["--mensal", "2026-11"]])
        # Segunda-feira e dia 1 ao mesmo tempo (01/02/2027) e virada de ano (04/01/2027, segunda: semana 2026-W53).
        self.assertEqual(passos_da_leitura(date(2027, 2, 1)), [["--diario"], ["--semanal", "2027-W04"], ["--mensal", "2027-01"]])
        self.assertEqual(passos_da_leitura(date(2027, 1, 4)), [["--diario"], ["--semanal", "2026-W53"]])

    def test_sem_edicao_termina_sem_backup_ou_escrita_no_banco(self):
        chamadas = []
        with TemporaryDirectory() as tmp:
            contexto = contexto_de_teste(Path(tmp))
            resultado = rodar_pipeline(
                contexto,
                executar=lambda comando, **_: chamadas.append(Path(comando[1]).name),
                backup=lambda _: self.fail("backup não deve rodar"),
                contagens=lambda _: self.fail("contagem não deve rodar"),
            )

        self.assertEqual(chamadas, ["doerj_download.py"])
        self.assertEqual(resultado.pdfs, 0)
    def test_falha_auxiliar_do_download_continua_obrigatoria_no_cron(self):
        chamadas = []

        def falhar(comando, **_):
            chamadas.append(Path(comando[1]).name)
            raise subprocess.CalledProcessError(2, comando)

        with TemporaryDirectory() as tmp:
            contexto = contexto_de_teste(Path(tmp))
            with self.assertRaises(subprocess.CalledProcessError) as erro:
                rodar_pipeline(
                    contexto,
                    executar=falhar,
                    backup=lambda _: self.fail("backup não deve rodar"),
                    contagens=lambda _: self.fail("contagem não deve rodar"),
                )

        self.assertEqual(erro.exception.returncode, 2)
        self.assertEqual(chamadas, ["doerj_download.py"])


class OperacaoSeguraTest(TestCase):
    def test_arquivo_mysql_cita_hash_barra_e_aspas(self):
        banco = Banco("localhost", 3306, "doerj", "usuario", 'a#b\\c"d')

        with arquivo_cnf(banco) as caminho:
            if os.name != "nt":
                self.assertEqual(caminho.stat().st_mode & 0o777, 0o600)
            texto = caminho.read_text(encoding="utf-8")
            self.assertIn('password="a#b\\\\c\\"d"', texto)
            self.assertNotIn("password=a#", texto)

        self.assertFalse(caminho.exists())

    def test_estado_atomico_preserva_sucesso_se_serializacao_falhar(self):
        with TemporaryDirectory() as tmp:
            destino = Path(tmp) / "ultimo-sucesso.json"
            gravar_estado(destino, {"estado": "sucesso", "atos": 10})
            self.assertEqual(json.loads(destino.read_text())["atos"], 10)

            with self.assertRaises(TypeError):
                gravar_estado(destino, {"invalido": object()})

            self.assertEqual(json.loads(destino.read_text())["atos"], 10)

    @patch("tools.doerj_cron.subprocess.run")
    def test_le_config_php_por_json_sem_senha_na_linha_de_comando(self, rodar):
        rodar.return_value.stdout = (
            '{"host":"localhost","porta":3306,"nome":"doerj",'
            '"usuario":"portal","senha":"segredo#1"}'
        )

        banco = ler_banco(Path("config.php"), php="php")

        self.assertEqual(banco.senha, "segredo#1")
        comando = rodar.call_args.args[0]
        self.assertNotIn("segredo#1", comando)
        self.assertEqual(comando[-1], "config.php")

    # O backup roda com processos de verdade: um `mysqldump` falso (este Python)
    # alimentando o `gzip` do sistema. É o `gzip` externo que importa: a HostGator
    # mata com SIGKILL o processo que passa de 120 s de CPU, e compactar o banco
    # dentro do cron, com o acervo desde 2008, passou disso e matou a carga de
    # 06/10 a 09/10 sem deixar erro.
    def _mysqldump_falso(self, pasta: Path, conteudo: str) -> list[str]:
        script = pasta / "mysqldump_falso.py"
        script.write_text(
            "import sys, pathlib\n"
            f"pathlib.Path({str(pasta / 'argv.txt')!r}).write_text(' '.join(sys.argv[1:]))\n"
            # Bytes crus, como o mysqldump: no Windows o modo texto trocaria \n por \r\n.
            f"sys.stdout.buffer.write({conteudo.encode()!r})\n",
            encoding="utf-8",
        )
        return [sys.executable, str(script)]

    @unittest.skipUnless(shutil.which("gzip"), "precisa do gzip do sistema")
    @patch("tools.doerj_cron.ler_banco")
    def test_backup_usa_cnf_temporario_sem_senha_no_comando(self, ler):
        ler.return_value = Banco("localhost", 3306, "doerj", "portal", "segredo#1")
        with TemporaryDirectory() as tmp:
            contexto = contexto_de_teste(Path(tmp))
            falso = self._mysqldump_falso(Path(tmp), "-- backup SQL\n")

            destino = fazer_backup(contexto, mysqldump=falso)

            self.assertTrue(destino.exists())
            self.assertEqual(gzip.decompress(destino.read_bytes()), b"-- backup SQL\n")
            argv = (Path(tmp) / "argv.txt").read_text()
            self.assertNotIn("segredo#1", argv)
            self.assertIn("--defaults-extra-file=", argv)

    @unittest.skipUnless(shutil.which("gzip"), "precisa do gzip do sistema")
    @patch("tools.doerj_cron.ler_banco")
    def test_backup_vazio_eh_recusado_e_removido(self, ler):
        ler.return_value = Banco("localhost", 3306, "doerj", "portal", "segredo#1")
        with TemporaryDirectory() as tmp:
            contexto = contexto_de_teste(Path(tmp))
            falso = self._mysqldump_falso(Path(tmp), "")

            with self.assertRaisesRegex(RuntimeError, "backup vazio"):
                fazer_backup(contexto, mysqldump=falso)

            self.assertEqual(list((contexto.trabalho / "backups").glob("*")), [])

    @patch("tools.doerj_cron.ler_banco")
    @patch("tools.doerj_cron.subprocess.run")
    def test_converte_contagens_mysql_em_campos_nomeados(self, rodar, ler):
        ler.return_value = Banco("localhost", 3306, "doerj", "portal", "segredo#1")
        rodar.return_value.stdout = "12\t3\t4\t5\n"
        with TemporaryDirectory() as tmp:
            contexto = contexto_de_teste(Path(tmp))

            contagens = consultar_contagens(contexto)

        self.assertEqual(
            contagens,
            {"atos": 12, "edicoes": 3, "relacoes": 4, "prazos": 5},
        )

    def test_remove_so_arquivos_antigos_em_subpastas(self):
        agora = datetime(2026, 9, 24, 12, tzinfo=ZoneInfo("UTC"))
        with TemporaryDirectory() as tmp:
            pasta = Path(tmp)
            antiga = pasta / "2026" / "08" / "antiga.pdf"
            nova = pasta / "2026" / "09" / "nova.pdf"
            antiga.parent.mkdir(parents=True)
            nova.parent.mkdir(parents=True)
            antiga.write_bytes(b"antiga")
            nova.write_bytes(b"nova")
            instante_antigo = (agora - timedelta(days=20)).timestamp()
            os.utime(antiga, (instante_antigo, instante_antigo))

            ib = pasta / "2026" / "08" / "2026-08-21-parte-ib-tribunal-de-contas.pdf"
            ib.write_bytes(b"ib")
            os.utime(ib, (instante_antigo, instante_antigo))

            limpar_antigos(pasta, 14, agora, manter="*-parte-ib-tribunal-de-contas*.pdf")

            self.assertFalse(antiga.exists())
            self.assertTrue(nova.exists())
            self.assertTrue(ib.exists())

    @skipIf(os.name == "nt", "fcntl é validado no runner Linux")
    def test_trava_recusa_segunda_execucao(self):
        with TemporaryDirectory() as tmp:
            caminho = Path(tmp) / "cron.lock"
            with trava_exclusiva(caminho):
                with self.assertRaises(ExecucaoEmAndamento):
                    with trava_exclusiva(caminho):
                        pass


class CliTest(TestCase):
    def test_saida_de_temas_e_compativel_com_python_39(self):
        fonte = (
            Path(__file__).resolve().parents[1] / "tools" / "doerj_temas.py"
        ).read_text(encoding="utf-8")
        self.assertNotIn('print(f"       {re.sub(', fonte)

    def test_entrypoint_so_executa_depois_de_definir_pipeline(self):
        fonte = (
            Path(__file__).resolve().parents[1] / "tools" / "doerj_cron.py"
        ).read_text(encoding="utf-8")
        self.assertLess(
            fonte.index("def rodar_pipeline("),
            fonte.index('if __name__ == "__main__":'),
        )

    def test_recusa_fim_anterior_ao_inicio(self):
        with self.assertRaises(SystemExit) as erro:
            argumentos(["--inicio", "2026-09-24", "--fim", "2026-09-23"])

        self.assertEqual(erro.exception.code, 2)

    def test_checa_todos_os_programas_e_modulos_obrigatorios(self):
        resultado = checar_ambiente(
            localizar=lambda nome: "/bin/" + nome,
            importar=lambda nome: None,
        )

        self.assertEqual(
            resultado,
            {
                "php": "/bin/php",
                "mysql": "/bin/mysql",
                "mysqldump": "/bin/mysqldump",
                "fitz": "ok",
                "pymysql": "ok",
            },
        )

    @patch("tools.doerj_cron.checar_ambiente")
    def test_checar_ambiente_pelo_main_nao_le_configuracao(self, checar):
        checar.return_value = {"php": "/bin/php", "mysql": "/bin/mysql"}
        saida = io.StringIO()

        with redirect_stdout(saida):
            codigo = main(["--checar-ambiente"])

        self.assertEqual(codigo, 0)
        self.assertIn('"php": "/bin/php"', saida.getvalue())

    @patch("tools.doerj_cron.trava_exclusiva")
    @patch("tools.doerj_cron.ler_banco")
    @patch("tools.doerj_cron.checar_ambiente")
    def test_segunda_execucao_retorna_75(self, checar, ler, trava):
        checar.return_value = {
            "php": "php",
            "mysql": "mysql",
            "mysqldump": "mysqldump",
            "fitz": "ok",
            "pymysql": "ok",
        }
        ler.return_value = Banco("localhost", 3306, "doerj", "portal", "segredo")
        trava.side_effect = ExecucaoEmAndamento("outra importação já está rodando")
        with TemporaryDirectory() as tmp, redirect_stderr(io.StringIO()):
            codigo = main(
                [
                    "--raiz",
                    tmp,
                    "--trabalho",
                    str(Path(tmp) / "var"),
                    "--inicio",
                    "2026-09-24",
                ]
            )

        self.assertEqual(codigo, 75)

    @patch("tools.doerj_cron.rodar_pipeline")
    @patch("tools.doerj_cron.trava_exclusiva", return_value=nullcontext())
    @patch("tools.doerj_cron.ler_banco")
    @patch("tools.doerj_cron.checar_ambiente")
    def test_falha_grava_estado_sem_senha(
        self, checar, ler, _trava, pipeline
    ):
        checar.return_value = {
            "php": "php",
            "mysql": "mysql",
            "mysqldump": "mysqldump",
            "fitz": "ok",
            "pymysql": "ok",
        }
        ler.return_value = Banco(
            "localhost", 3306, "doerj", "portal", "segredo-que-nao-vaza"
        )
        pipeline.side_effect = RuntimeError("a etapa falhou")
        with TemporaryDirectory() as tmp, redirect_stderr(io.StringIO()):
            trabalho = Path(tmp) / "var"

            codigo = main(
                [
                    "--raiz",
                    tmp,
                    "--trabalho",
                    str(trabalho),
                    "--inicio",
                    "2026-09-24",
                ]
            )

            falha = (trabalho / "estado" / "ultima-falha.json").read_text(
                encoding="utf-8"
            )
        self.assertEqual(codigo, 1)
        self.assertNotIn("segredo-que-nao-vaza", falha)
        self.assertIn("a etapa falhou", falha)

    @patch("tools.doerj_cron.rodar_pipeline")
    @patch("tools.doerj_cron.trava_exclusiva", return_value=nullcontext())
    @patch("tools.doerj_cron.ler_banco")
    @patch("tools.doerj_cron.checar_ambiente")
    def test_sucesso_grava_contagens_e_retorna_zero(
        self, checar, ler, _trava, pipeline
    ):
        checar.return_value = {
            "php": "php",
            "mysql": "mysql",
            "mysqldump": "mysqldump",
            "fitz": "ok",
            "pymysql": "ok",
        }
        ler.return_value = Banco("localhost", 3306, "doerj", "portal", "segredo")
        pipeline.return_value = Resultado(
            "2026-09-24",
            "2026-09-24",
            1,
            1,
            {"atos": 12, "edicoes": 3, "relacoes": 4, "prazos": 5},
        )
        with TemporaryDirectory() as tmp, redirect_stdout(io.StringIO()):
            trabalho = Path(tmp) / "var"

            codigo = main(
                [
                    "--raiz",
                    tmp,
                    "--trabalho",
                    str(trabalho),
                    "--inicio",
                    "2026-09-24",
                ]
            )

            sucesso = json.loads(
                (trabalho / "estado" / "ultimo-sucesso.json").read_text(
                    encoding="utf-8"
                )
            )
        self.assertEqual(codigo, 0)
        self.assertEqual(sucesso["contagens"]["atos"], 12)


class AquecimentoTest(TestCase):
    def test_pncp_carregado_antes_dos_prazos(self):
        """Prazos usa PncpPublicacao e engole a falta da classe: sem o require, a seção do PNCP era gravada zerada."""
        fonte = (Path(__file__).parents[1] / "tools" / "aquecer_interno.php").read_text(encoding="utf-8")
        self.assertIn("/app/PncpPublicacao.php", fonte)
        self.assertLess(fonte.index("/app/PncpPublicacao.php"), fonte.index("Prazos::dados("))
