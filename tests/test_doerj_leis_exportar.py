"""Prova a exportação versionada para o Lupa Legal."""

import contextlib
import gzip
import io
import hashlib
import json
import os
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

from tools import doerj_leis_exportar as exportar


class ExportarTest(unittest.TestCase):
    def setUp(self):
        self.pasta = tempfile.TemporaryDirectory()
        raiz = Path(self.pasta.name)
        self.catalogo = raiz / "catalogo"
        (self.catalogo / "texto").mkdir(parents=True)
        self.saida = raiz / "outputs"
        self.publico = raiz / "public"
        indice = {
            "meta": {"gerado_em": "2026-12-09", "total": 2},
            "leis": [
                {
                    "id": "ordinaria-1-2020", "tipo": "ordinaria", "numero": 1, "ano": 2020,
                    "titulo": "LEI Nº 1", "ementa": "TESTE", "data_ato": "2020-01-01",
                    "edicao": "2020-01-02", "pagina": 1, "materia": "123",
                    "pdf": "https://exemplo/1#page=1", "alerj": "https://alerj/1",
                    "nota_republicacao": "", "tem_veto": False, "texto_chars": 10,
                    "relacoes": [{
                        "sentido": "altera", "tipo_alvo": "ordinaria", "numero_alvo": 2,
                        "ano_alvo": 2019, "alvo": "Lei nº 2/2019", "artigo": "Art. 1º",
                        "trecho": "Modifique-se...", "dispositivo": "caput",
                    }],
                },
                {
                    "id": "ordinaria-2-2019", "tipo": "ordinaria", "numero": 2, "ano": 2019,
                    "titulo": "LEI Nº 2", "ementa": "OUTRA", "data_ato": None,
                    "edicao": "2019-01-01", "pagina": None, "materia": None,
                    "pdf": None, "alerj": None, "nota_republicacao": "",
                    "fonte": "SEPLAG", "tem_veto": False, "texto_chars": 0,
                },
            ],
        }
        (self.catalogo / "indice.json").write_text(json.dumps(indice), encoding="utf-8")
        (self.catalogo / "texto" / "2020.json").write_text(json.dumps({
            "ordinaria-1-2020": {
                "texto": "O GOVERNADOR DO ESTADO",
                "veto": "",
                "dispositivos": [
                    {"caminho": "art-1", "tipo": "artigo", "rotulo": "Art. 1º", "inicio": 0, "fim": 10},
                ],
            },
        }), encoding="utf-8")
        self.original = exportar.CATALOGO
        exportar.CATALOGO = self.catalogo

    def tearDown(self):
        exportar.CATALOGO = self.original
        self.pasta.cleanup()

    def test_uma_linha_por_lei_com_texto_e_fonte(self):
        manifesto = exportar.exportar(self.saida, self.publico)
        linhas = [json.loads(l) for l in gzip.open(self.saida / "leis.jsonl.gz", "rt", encoding="utf-8")]
        self.assertEqual(len(linhas), 2)
        com_texto = next(l for l in linhas if l["id"] == "ordinaria-1-2020")
        self.assertEqual(com_texto["chave"], {"jurisdicao": "RJ", "tipo": "ordinaria", "numero": 1, "ano": 2020})
        self.assertEqual(com_texto["texto"], "O GOVERNADOR DO ESTADO")
        self.assertEqual(com_texto["fonte"]["tipo"], "DOERJ")
        self.assertEqual(com_texto["relacoes"][0]["alvo"], {"tipo": "ordinaria", "numero": 2, "ano": 2019})
        self.assertEqual(com_texto["datas"], {"lei": "2020-01-01", "publicacao": "2020-01-02"})
        self.assertEqual(len(com_texto["versao"]["hash"]), 64)
        self.assertEqual(com_texto["dispositivos"][0]["caminho"], "art-1")

        sem_texto = next(l for l in linhas if l["id"] == "ordinaria-2-2019")
        self.assertIsNone(sem_texto["texto"])
        self.assertEqual(sem_texto["fonte"], {"tipo": "SEPLAG"})
        self.assertIsNone(sem_texto["versao"]["hash"])

        self.assertEqual(manifesto["total"], 2)
        self.assertEqual(manifesto["com_texto"], 1)
        self.assertEqual(manifesto["com_relacoes"], 1)
        bruto = (self.saida / "leis.jsonl.gz").read_bytes()
        self.assertEqual(manifesto["sha256"], hashlib.sha256(bruto).hexdigest())

    def test_copia_para_o_publico(self):
        exportar.exportar(self.saida, self.publico)
        self.assertTrue((self.publico / "leis.jsonl.gz").is_file())
        self.assertTrue((self.publico / "manifesto.json").is_file())
        self.assertEqual((self.publico / "leis.jsonl.gz").read_bytes(),
                         (self.saida / "leis.jsonl.gz").read_bytes())


    def test_flag_sem_publico_nao_cria_diretorio(self):
        with patch.object(exportar, "PUBLICO", self.publico), patch("sys.argv", [
                "exportar", "--saida", str(self.saida), "--sem-publico"]), contextlib.redirect_stdout(io.StringIO()):
            self.assertEqual(exportar.main(), 0)
        self.assertTrue((self.saida / "manifesto.json").is_file())
        self.assertFalse(self.publico.exists())

    def test_flag_sem_publico_preserva_bytes_publicos(self):
        self.publico.mkdir()
        old = {"manifesto.json": b"MANIFESTO ANTERIOR FICTICIO", "leis.jsonl.gz": b"LOTE ANTERIOR FICTICIO"}
        for k,v in old.items():
            (self.publico / k).write_bytes(v)
        with patch.object(exportar, "PUBLICO", self.publico), patch("sys.argv", [
                "exportar", "--saida", str(self.saida), "--sem-publico"]), contextlib.redirect_stdout(io.StringIO()):
            self.assertEqual(exportar.main(), 0)
        self.assertEqual({p.name:p.read_bytes() for p in self.publico.iterdir()}, old)


    def test_flag_sem_publico_recusa_saida_publica_explicita(self):
        with patch.object(exportar, "PUBLICO", self.publico), patch("sys.argv", [
                "exportar", "--saida", str(self.publico / "subpasta"), "--sem-publico"]), contextlib.redirect_stderr(io.StringIO()), contextlib.redirect_stdout(io.StringIO()):
            with self.assertRaises(SystemExit) as err:
                exportar.main()
        self.assertEqual(err.exception.code, 2)
        self.assertFalse(self.publico.exists())


    def test_flag_sem_publico_recusa_alias_symlink(self):
        self.publico.mkdir()
        sentinel = self.publico / "manifesto.json"
        sentinel.write_bytes(b"FICTICIO")
        alias = self.publico.parent / "alias"
        try:
            alias.symlink_to(self.publico, target_is_directory=True)
        except (OSError, NotImplementedError):
            self.skipTest("symlink indisponível")
        with patch.object(exportar, "PUBLICO", self.publico), patch("sys.argv", [
                "exportar", "--saida", str(alias / "subpasta"), "--sem-publico"]), contextlib.redirect_stderr(io.StringIO()), contextlib.redirect_stdout(io.StringIO()):
            with self.assertRaises(SystemExit) as err:
                exportar.main()
        self.assertEqual(err.exception.code, 2)
        self.assertEqual({p.name:p.read_bytes() for p in self.publico.iterdir()}, {"manifesto.json":b"FICTICIO"})

    def test_flag_sem_publico_recusa_outra_subpasta_public(self):
        raiz=self.publico.parent
        destino=raiz / "public" / "outra"
        with patch.object(exportar, "RAIZ", raiz), patch.object(exportar, "PUBLICO", raiz / "public" / "dados"), patch("sys.argv", [
                "exportar", "--saida", str(destino), "--sem-publico"]), contextlib.redirect_stderr(io.StringIO()), contextlib.redirect_stdout(io.StringIO()):
            with self.assertRaises(SystemExit) as err:
                exportar.main()
        self.assertEqual(err.exception.code, 2)
        self.assertFalse(destino.exists())

    def test_default_continua_copiando(self):
        with patch.object(exportar,"PUBLICO",self.publico):
            exportar.exportar(self.saida)
        self.assertTrue((self.publico / "manifesto.json").is_file())


    def _recusa_privada(self, destino, *, raiz=None, publico=None):
        with patch.object(exportar,"RAIZ",raiz or self.publico.parent), patch.object(exportar,"PUBLICO",publico or self.publico), patch("sys.argv",[
                "exportar","--saida",str(destino),"--sem-publico"]), contextlib.redirect_stderr(io.StringIO()), contextlib.redirect_stdout(io.StringIO()):
            with self.assertRaises(SystemExit) as err:
                exportar.main()
        self.assertEqual(err.exception.code,2)

    def _testa_folha_publica(self, folha, hardlink):
        self.publico.mkdir()
        sentinel = {"manifesto.json": b"MANIFESTO PUBLICO FICTICIO", "leis.jsonl.gz": b"LOTE PUBLICO FICTICIO"}
        for k,v in sentinel.items():
            (self.publico/k).write_bytes(v)
        self.saida.mkdir()
        alias=self.saida/folha
        try:
            if hardlink:os.link(self.publico/folha,alias)
            else:alias.symlink_to(self.publico/folha)
        except (OSError,NotImplementedError):
            self.skipTest("link indisponível")
        self._recusa_privada(self.saida)
        self.assertEqual({p.name:p.read_bytes() for p in self.publico.iterdir()},sentinel)
        self.assertEqual({p.name for p in self.saida.iterdir()},{folha})

    def test_folha_manifesto_symlink_publico(self):
        self._testa_folha_publica("manifesto.json",False)
    def test_folha_gzip_symlink_publico(self):
        self._testa_folha_publica("leis.jsonl.gz",False)
    def test_folha_manifesto_hardlink_publico(self):
        self._testa_folha_publica("manifesto.json",True)
    def test_folha_gzip_hardlink_publico(self):
        self._testa_folha_publica("leis.jsonl.gz",True)

    def test_alias_lexical_publico_resolve_para_fora(self):
        raiz=self.publico.parent;public=raiz/"public"
        public.mkdir();externo=raiz/"privado";externo.mkdir()
        alias=public/"alias"
        try:alias.symlink_to(externo,target_is_directory=True)
        except (OSError,NotImplementedError):self.skipTest("symlink indisponível")
        self._recusa_privada(alias/"novo",raiz=raiz,publico=public/"dados")
        self.assertEqual(list(externo.iterdir()),[])
        self.assertTrue(alias.is_symlink())

    def test_recusa_componente_symlink_mesmo_privado(self):
        externo=self.publico.parent/"privado";externo.mkdir()
        alias=self.publico.parent/"alias-privado"
        try:alias.symlink_to(externo,target_is_directory=True)
        except (OSError,NotImplementedError):self.skipTest("symlink indisponível")
        self._recusa_privada(alias/"novo")
        self.assertEqual(list(externo.iterdir()),[])

    def test_recusa_diretorio_privado_preexistente_vazio(self):
        self.saida.mkdir()
        self._recusa_privada(self.saida)
        self.assertEqual(list(self.saida.iterdir()),[])

    def test_default_ainda_aceita_diretorio_preexistente(self):
        self.saida.mkdir()
        exportar.exportar(self.saida,self.publico)
        self.assertTrue((self.saida/"manifesto.json").is_file())
        self.assertTrue((self.publico/"manifesto.json").is_file())

if __name__ == "__main__":
    unittest.main()
