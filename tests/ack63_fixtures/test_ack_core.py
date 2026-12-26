"""Execute exact function AST from source, with no driver import or network."""
import ast
import hashlib
import json
import os
import re
import tempfile
from contextlib import contextmanager
from datetime import datetime, timezone
from pathlib import Path
import unittest
from unittest.mock import patch

PINNED = {'core_original.py': '3728ab7db1676395c74cfd9ead54dfdfb967802fd3a564e90f16b6659281c866', 'core_candidate.py': '3935f8da474226bb76ed4f9ea386a4df352535a96cfb6f54c99902153900f7cc'}

NAMES = {'FilaDeRetencao', 'edicao_incompleta', '_exigir_fila',
         '_exigir_fila_sem_pendencia', '_anotar_na_fila', '_transacao',
         'carregar', 'carregar_historico'}

def load(path):
    data = Path(path).read_bytes()
    expected = PINNED[str(path)]
    assert hashlib.sha256(data).hexdigest() == expected, "source hash mismatch"
    tree = ast.parse(data, feature_version=(3, 9))
    tree.body = [node for node in tree.body if
                 (isinstance(node, (ast.FunctionDef, ast.ClassDef)) and node.name in NAMES)
                 or (isinstance(node, ast.ImportFrom) and node.module == '__future__')]
    env = dict(os=os, json=json, re=re, Path=Path, datetime=datetime, timezone=timezone,
               contextmanager=contextmanager, nome_da_edicao=lambda r: r['data_pub']+'-ficticio-1')
    exec(compile(tree, str(path), 'exec'), env)
    return env

class Fake:
    def __init__(self, mode='ok', rollback_fail=False):
        self.mode=mode
        self.rollback_fail=rollback_fail
        self.committed=False
        self.rollbacks=0
        self.closed=False
        self.attempts=0
    @contextmanager
    def cursor(self):
        yield object()
    def commit(self):
        self.attempts+=1
        if self.mode=='before_ack':
            raise RuntimeError('unknown before server commit')
        self.committed=True
        if self.mode=='lost_ack':
            raise RuntimeError('lost ACK on usable connection')
    def rollback(self):
        self.rollbacks+=1
        if self.rollback_fail:
            raise OSError('connection unavailable')
    def close(self):
        self.closed=True

class TestRuntime(unittest.TestCase):
    def setUp(self):
        self.tmp=tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.fila=Path(self.tmp.name)
        self.env=load('core_candidate.py')
        self.reg=[dict(data_pub='2099-01-01', caderno='ficticio', fronteira_incerta=True)]
        self.novo=self.fila/'2099-01-01-ficticio-1.novo'
        self.final=self.novo.with_suffix('.json')
    def run_tx(self, conn, fail=None):
        self.env['ligar']=lambda: conn
        with self.env['_transacao']() as (_, paths):
            self.env['_anotar_na_fila'](self.fila,self.reg,[],paths)
            if fail:
                raise fail
    def test_normal(self):
        c=Fake()
        self.run_tx(c)
        self.assertTrue(c.committed and c.closed)
        self.assertFalse(self.novo.exists())
        self.assertEqual(json.loads(self.final.read_text())['situacao'],'aberta')
    def test_precommit_retry(self):
        c=Fake()
        with self.assertRaises(ValueError):
            self.run_tx(c,ValueError('before'))
        self.assertFalse(c.committed)
        self.assertEqual(c.attempts,0)
        self.assertEqual(c.rollbacks,1)
        self.assertFalse(self.novo.exists())
        self.run_tx(Fake())
        self.assertTrue(self.final.exists())
    def test_precommit_failed_rollback(self):
        with self.assertRaises(ValueError):
            self.run_tx(Fake(rollback_fail=True),ValueError('before'))
        self.assertTrue(self.novo.exists())
    def test_commit_ack_lost(self):
        c=Fake('lost_ack')
        with self.assertRaises(RuntimeError):
            self.run_tx(c)
        self.assertTrue(c.committed)
        self.assertEqual(c.rollbacks,1)
        self.assertTrue(self.novo.exists())
        self.assertFalse(self.final.exists())
    def test_commit_unknown_before_apply(self):
        c=Fake('before_ack')
        with self.assertRaises(RuntimeError):
            self.run_tx(c)
        self.assertFalse(c.committed)
        self.assertTrue(self.novo.exists())
    def test_commit_and_rollback_fail(self):
        with self.assertRaises(RuntimeError):
            self.run_tx(Fake('lost_ack',True))
        self.assertTrue(self.novo.exists())
    def test_rename_failure(self):
        c=Fake()
        with patch.object(os,'replace',side_effect=OSError('rename')):
            with self.assertRaises(OSError):
                self.run_tx(c)
        self.assertTrue(c.committed)
        self.assertTrue(self.novo.exists())
    def test_no_replay_preconnect_both_entrypoints(self):
        self.novo.write_bytes(b'original')
        self.env['ligar']=lambda: self.fail('connected')
        self.env['_ler_registros']=lambda _:self.reg
        for name,args in [('carregar',(Path('ficticio.jsonl'),None)),
                          ('carregar_historico',([Path('ficticio.jsonl')],None))]:
            with self.subTest(name=name), self.assertRaises(self.env['FilaDeRetencao']):
                self.env[name](*args,fila=self.fila)
        self.assertEqual(self.novo.read_bytes(),b'original')
    def test_pending_other_edition_blocks(self):
        (self.fila/'outro.novo').write_bytes(b'outro')
        with self.assertRaises(self.env['FilaDeRetencao']):
            self.env['_exigir_fila_sem_pendencia'](self.fila)
    def test_unreadable_queue_fails_closed(self):
        with patch.object(Path, 'iterdir', side_effect=PermissionError('no access')):
            with self.assertRaises(PermissionError):
                self.env['_exigir_fila_sem_pendencia'](self.fila)
    def test_first_queue_allowed(self):
        self.env['_exigir_fila_sem_pendencia'](self.fila/'absent')
    def test_direct_write_refused(self):
        self.novo.write_bytes(b'original')
        with self.assertRaises(self.env['FilaDeRetencao']):
            self.env['_anotar_na_fila'](self.fila,self.reg,[],[])
        self.assertEqual(self.novo.read_bytes(),b'original')
    def test_race_exclusive_creation(self):
        original=os.open
        def create_race(path,flags,mode=0o777):
            Path(path).write_bytes(b'other')
            return original(path,flags,mode)
        c=Fake()
        with patch.object(os,'open',side_effect=create_race):
            with self.assertRaises(FileExistsError):
                self.run_tx(c)
        self.assertEqual(self.novo.read_bytes(),b'other')
        self.assertFalse(c.committed)
    def test_partial_file_precommit_cleanup(self):
        c=Fake()
        with patch.object(os,'fsync',side_effect=OSError('fsync')):
            with self.assertRaises(OSError):
                self.run_tx(c)
        self.assertFalse(self.novo.exists())
        self.assertFalse(c.committed)
    def test_normal_close_existing_retention(self):
        self.run_tx(Fake())
        self.reg[0]['fronteira_incerta']=False
        self.run_tx(Fake())
        self.assertEqual(json.loads(self.final.read_text())['situacao'],'fechada')
    def test_limite_edicao_limpa_sem_journal_ack_indeterminado(self):
        # Contraprova deliberada, NÃO garantia: sem fila aberta não há intenção persistida.
        self.reg[0]['fronteira_incerta']=False
        c=Fake('lost_ack')
        self.env['ligar']=lambda:c
        with self.assertRaises(RuntimeError):
            with self.env['_transacao']() as (_,paths):
                self.assertIsNone(self.env['_anotar_na_fila'](self.fila,self.reg,[],paths))
        self.assertTrue(c.committed)
        self.assertFalse(self.novo.exists())
        self.env['_exigir_fila_sem_pendencia'](self.fila)  # demonstra lacuna, não aprova replay real
    def test_duas_intencoes_rename_parcial_bloqueia_globalmente(self):
        c=Fake()
        self.env['ligar']=lambda:c
        outro=[dict(data_pub='2099-01-02',caderno='ficticio',fronteira_incerta=True)]
        novo2=self.fila/'2099-01-02-ficticio-1.novo'
        real_replace=os.replace
        def falha_segunda(src,dst):
            if src==novo2:raise OSError('rename segunda intenção')
            return real_replace(src,dst)
        with patch.object(os,'replace',side_effect=falha_segunda), self.assertRaises(OSError):
            with self.env['_transacao']() as (_,paths):
                self.env['_anotar_na_fila'](self.fila,self.reg,[],paths)
                self.env['_anotar_na_fila'](self.fila,outro,[],paths)
        self.assertTrue(c.committed)
        self.assertTrue(self.final.exists())
        self.assertTrue(novo2.exists())
        with self.assertRaises(self.env['FilaDeRetencao']):
            self.env['_exigir_fila_sem_pendencia'](self.fila)
    def test_baseline_ack_lost_counterexample(self):
        env=load('core_original.py')
        c=Fake('lost_ack')
        env['ligar']=lambda:c
        with self.assertRaises(RuntimeError):
            with env['_transacao']() as (_, paths):
                paths.append(env['_anotar_na_fila'](self.fila,self.reg,[]))
        self.assertTrue(c.committed)
        self.assertEqual(c.rollbacks,1)
        self.assertFalse(self.novo.exists())
        self.assertFalse(self.final.exists())

if __name__=='__main__':
    unittest.main(verbosity=2)
