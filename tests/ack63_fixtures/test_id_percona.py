"""CI-only fixture: no driver/DSN/connection; subclass after exact guard."""
from id_contrato import contrato, classes_sql, recusar_aliases, IdentidadeInvalida, normalizar_id
class IdCases:
    table="fixture_id_collation"
    def setUp(self):
        self.c=self.connect()
        self.addCleanup(self._cleanup)
        with self.c.cursor() as q:
            q.execute("CREATE TABLE fixture_id_collation(edicao_id INT NOT NULL,id_ioerj VARCHAR(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL, UNIQUE KEY edicao_ioerj(edicao_id,id_ioerj)) ENGINE=InnoDB")
            contrato(q,self.table)
        self.c.commit()
    def _cleanup(self):
        try:
            self.c.rollback()
            with self.c.cursor() as q:q.execute("DROP TABLE IF EXISTS fixture_id_collation")
            self.c.commit()
        finally:self.c.close()
    def test_group_equivalence_matches_unique_index(self):
        pairs=[("XYZ","xyz"),("XYZ","XYZ "),("á","a"),("é","e\u0301"),("ß","ss"),("00","0"),("😀","😁"),("漢","字"),("abc","abd"),("æ","ae"),("A\u200d","A"),("X","X\u0000")]
        with self.c.cursor() as q:
            for i,(a,b) in enumerate(pairs,1):
                with self.subTest(index=i):
                    classes=classes_sql(q,[a,b]);observed=classes[a]==classes[b]
                    self.c.rollback()
                    q.execute("INSERT INTO fixture_id_collation VALUES(%s,%s)",(i,a))
                    try:
                        q.execute("INSERT INTO fixture_id_collation VALUES(%s,%s)",(i,b))
                        conflict=False
                    except Exception as e:
                        self.assertEqual(e.args[0],1062,"expected exact UNIQUE conflict")
                        conflict=True
                    self.assertEqual(observed,conflict)
                    self.c.rollback()
            q.execute("INSERT INTO fixture_id_collation VALUES(1,'XYZ'),(2,'XYZ')")
            self.assertEqual(q.rowcount,2)
            self.c.rollback()
    def test_width_multibyte_and_invalid_codepoint(self):
        with self.c.cursor() as q:
            for i,value in enumerate(("é"*16,"😀"*16,"漢字",-123),1):
                v=normalizar_id(value)
                q.execute("INSERT INTO fixture_id_collation VALUES(%s,%s)",(i,v))
                q.execute("SELECT id_ioerj FROM fixture_id_collation WHERE edicao_id=%s",(i,))
                self.assertEqual(q.fetchone()[0],v)
            self.c.rollback()
        for v in ("a"*17,"😀"*17,"\ud800"):
            with self.assertRaises(IdentidadeInvalida):normalizar_id(v)
    def test_alias_against_old_and_existing_no_business_dml(self):
        with self.c.cursor() as q:
            rs=[{"id_ioerj":"XYZ"}]
            with self.assertRaises(IdentidadeInvalida):recusar_aliases(q,rs,rs,["xyz"],[])
            with self.assertRaises(IdentidadeInvalida):recusar_aliases(q,rs,rs,[],["XYZ "])
            a,b=recusar_aliases(q,rs,rs,["XYZ"],["XYZ"])
            self.assertEqual(a,b)
            q.execute("SELECT COUNT(*) FROM fixture_id_collation")
            self.assertEqual(q.fetchone()[0],0)
