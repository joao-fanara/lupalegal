"""Test-only C8: actual Percona server, synthetic fixture, no production use."""
from datetime import timedelta
from pathlib import Path
import os
import secrets
import sys

import provar_t1_concorrencia_percona57 as fx
from schema_migracoes import ddl_selecionado, sql_statements


def selos(c):
    return fx.exec_(c, 'SELECT ato_id,versao,hash_fonte FROM contratacao_selo ORDER BY ato_id')


def prova(amb):
    cod = fx.seguro
    m = Path(__file__).resolve().parents[2] / 'backend/db/080-contratacao-selo.sql'
    comandos = sql_statements(m.read_text(encoding='utf-8'))
    assert len(comandos) == 1
    for _ in range(2):
        fx.exec_(amb.w, comandos[0])
    fx.reset(amb)
    cod.processar(amb.w, fx.FORA, True, fx.FORA)  # legacy not sealed
    assert not selos(amb.leitor)
    antes = fx.snap(amb.leitor)
    def falha():
        assert not selos(amb.leitor), 'seal visible before COMMIT'
        assert fx.numeros(amb.leitor, fx.NOVO) == set(), 'derived visible before COMMIT'
        raise RuntimeError('injected-rollback')
    try:
        fx.rodar(fx.Gancho(amb.conn(), ao_commitar=falha), selar=True)
    except RuntimeError as exc:
        assert str(exc) == 'injected-rollback'
    else:
        raise AssertionError('rollback not exercised')
    assert fx.snap(amb.leitor) == antes and not selos(amb.leitor)
    def antes_commit():
        assert not selos(amb.leitor)
        assert fx.numeros(amb.leitor, fx.NOVO) == set()
    r = fx.rodar(fx.Gancho(amb.conn(), ao_commitar=antes_commit), selar=True)
    assert r['selos_gravados'] == 2 and len(selos(amb.leitor)) == 2, r
    def verifica():
        return cod.verificar_selos(amb.leitor, fx.FORA, fx.D)
    v = verifica()
    assert (v['valido'], v['defasado'], v['desconhecido']) == (2, 0, 1), v
    antes = fx.snap(amb.leitor); s0 = selos(amb.leitor)
    fx.exec_(amb.w, 'UPDATE ato_corpo SET texto=%s WHERE ato_id=%s', (fx.texto(12), fx.NOVO)); amb.w.commit()
    v = verifica()
    assert (v['valido'], v['defasado'], v['desconhecido']) == (1, 1, 1), v
    assert fx.snap(amb.leitor) == antes and selos(amb.leitor) == s0
    cod.processar(amb.conn(), fx.D, False, fx.D, selar=True)
    assert verifica()['defasado'] == 1
    r = fx.rodar(amb.conn(), selar=True)
    assert r['atos_retidos'] == 1 and verifica()['defasado'] == 1, r
    assert fx.numeros(amb.leitor, fx.NOVO) == {'11/2042'}
    # Counterexample: source seal alone does not establish derived row integrity.
    fx.exec_(amb.w, 'UPDATE contratacao_instrumento SET objeto=%s WHERE ato_id=%s', ('synthetic changed derived', fx.PREVIO)); amb.w.commit()
    assert verifica()['valido'] == 1
    # Test-only repair of the fictional target; no production workflow.
    for t in fx.TABELAS:
        fx.exec_(amb.w, 'DELETE FROM ' + t + ' WHERE ato_id=%s', (fx.NOVO,))
    amb.w.commit()
    r = fx.rodar(amb.conn(), selar=True)
    assert r['selos_gravados'] >= 1 and verifica()['defasado'] == 0
    assert fx.numeros(amb.leitor, fx.NOVO) == {'12/2042'}
    print('PASS C8: migration twice; atomic visibility and rollback; source mutation, stale seal detected; legacy unknown; dry-run and retention; explicit fictional repair; derived integrity limitation reproduced')


def main():
    cfg = fx.configuracao(os.environ)
    if cfg is None:
        print('RECUSADO: fixture opt-in absent'); return 2
    for modo, ddl in [('minimo', fx.DDL), ('migracoes', ddl_selecionado())]:
        banco = fx.nome_seguro('lupa_t1_' + secrets.token_hex(12))
        adm = fx.abrir(cfg); amb = None; criado = False
        try:
            version, comment = fx.exec_(adm, 'SELECT VERSION(), @@version_comment')[0]
            assert version.startswith(fx.VERSAO) and 'Percona' in comment, (version, comment)
            assert not ({r[0] for r in fx.exec_(adm, 'SHOW DATABASES')} - fx.SISTEMA)
            fx.exec_(adm, 'CREATE DATABASE ' + banco + ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'); criado=True
            amb = fx.Amb(cfg, banco)
            for s in ddl: fx.exec_(amb.w, s)
            print('Percona', version, 'schema', modo)
            prova(amb)
        finally:
            if amb is not None: amb.fechar()
            if criado: fx.exec_(adm, 'DROP DATABASE ' + banco)
            adm.close()
    return 0

if __name__ == '__main__': sys.exit(main())
