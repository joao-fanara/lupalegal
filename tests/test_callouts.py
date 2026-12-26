"""Callouts editoriais: provas puras e view real do radar sem banco."""
from pathlib import Path
import subprocess
import unittest

ROOT=Path(__file__).resolve().parents[1]
class CalloutTests(unittest.TestCase):
    def php(self, fixture, mode):
        p=subprocess.run(["php",str(ROOT/"tests"/fixture),mode],capture_output=True,check=True)
        self.assertFalse(p.stderr,p.stderr.decode("utf-8","replace"))
        return p.stdout.decode("utf-8")

    def test_catalogo_e_contraprovas(self):
        self.assertEqual(self.php("provar_callouts.php","checks").strip(),"16 checks")

    def test_callout_radar(self):
        html=self.php("provar_dashboard_motion.php","orgao")
        self.assertEqual(html.count('class="callout-investigar"'),1)
        self.assertIn('data-callout="radar_direta"',html)
        self.assertIn('class="radar-pasta" pathLength="1"',html)
        self.assertIn('Os cinco eixos, em texto',html)

    def test_reter_fora_do_radar(self):
        for mode in ("geral","pequena","vazia","triagem"):
            with self.subTest(mode=mode):
                self.assertNotIn('class="callout-investigar"',self.php("provar_dashboard_motion.php",mode))

    def test_contexto_e_ancoras(self):
        html=self.php("provar_callouts.php","visual")
        self.assertEqual(html.count('class="callout-investigar"'),3)
        for k in ('sancao','vigencia','grafo'):
            self.assertIn('data-callout="'+k+'"',html)
        self.assertIn('href="#c-san"',html)
        self.assertIn('id="c-san"',html)
        self.assertIn('href="#etapa-06"',html)
        self.assertIn('id="etapa-06"',html)
        self.assertNotIn('style="',html)

if __name__=="__main__": unittest.main()
