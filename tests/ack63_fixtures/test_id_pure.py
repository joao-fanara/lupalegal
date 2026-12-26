import unittest
from id_contrato import *

class Cursor:
    def __init__(self, rows, warnings=0):self.rows=rows;self.warnings=warnings
    def execute(self,s,p=()):
        if s.startswith("SHOW"):self.result=[(self.warnings,)]
        else:
            self.result=self.rows
            assert "COLLATE utf8mb4_unicode_ci" in s and "GROUP BY k" in s
    def fetchall(self):return self.result
    def fetchone(self):return self.result[0]
class Pure(unittest.TestCase):
    def test_width_and_charset(self):
        self.assertEqual(normalizar_id("é"*16),"é"*16)
        self.assertEqual(normalizar_id("😀"*16),"😀"*16)
        self.assertEqual(normalizar_id(0),"0")
        self.assertEqual(normalizar_id("00 1"),"00 1")
        for v in ("x"*17,"\ud800",True,b"XYZ",1.2):
            with self.assertRaises(IdentidadeInvalida):normalizar_id(v)
    def test_exact_duplicate(self):
        with self.assertRaises(IdentidadeInvalida):normalizar_registros([{"id_ioerj":1},{"id_ioerj":"1"}])
    def test_same_exact_across_contexts_ok(self):
        raw=[{"id_ioerj":"XYZ"}]
        a,b=recusar_aliases(Cursor([(1,"0")]),raw,raw,["XYZ"],["XYZ"])
        self.assertEqual(a,b)
    def test_alias_current_existing_refused(self):
        raw=[{"id_ioerj":"XYZ"}]
        with self.assertRaises(IdentidadeInvalida):recusar_aliases(Cursor([(2,"0,1")]),raw,raw,["xyz"],[])
    def test_alias_old_only_refused(self):
        raw=[{"id_ioerj":"XYZ"}]
        with self.assertRaises(IdentidadeInvalida):recusar_aliases(Cursor([(2,"0,1")]),raw,raw,[],["XYZ "])
    def test_incomplete_group_and_warnings(self):
        for q in (Cursor([(2,"0")]),Cursor([(1,"0"),(1,"0")]),Cursor([(1,"0"),(1,"1")],1)):
            with self.assertRaises(IdentidadeInvalida):classes_sql(q,["XYZ","xyz"])
if __name__=="__main__":unittest.main(verbosity=2)
