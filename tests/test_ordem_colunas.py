"""Prova fictícia: rodapé não comprova rodada editorial."""
import sys
from pathlib import Path
from unittest import TestCase
sys.path.insert(0,str(Path(__file__).resolve().parent.parent/'tools'))
from doerj_extrair import ordenar_por_colunas

class OrdemColunasRegressao(TestCase):
    def test_marcador_atrasado_acima_na_pagina(self):
        blocos = [
            (0,100,180,"Inicio A",False,52,279),
            (1,220,260,"B\nId: 1000002",False,293,520),
            (2,200,250,"C\nId: 1000003",False,534,761),
            (1,90,120,"Fim A\nId: 1000001",False,293,520),
            (0,900,950,"Bloco lateral sem marcador",False,52,279),
        ]
        self.assertEqual([b[3] for b in ordenar_por_colunas(blocos)],
                         ["Inicio A","Bloco lateral sem marcador","Fim A\nId: 1000001",
                          "B\nId: 1000002","C\nId: 1000003"])
