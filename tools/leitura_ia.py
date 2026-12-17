"""IA redatora e contraditora do método de leitura de casos (RF-MET-7, AD-MET-2; docs/indicios/metodo.md, seção 5). Roda no cron, nunca na consulta.

    python tools/leitura_ia.py --lote 30 --max-chamadas 60 --chave-arquivo ARQ [--simular]

Pega as raízes com padrão vigente (grau `padrao` e `padrao_ate` nulo) em `caso_historico` cujos achados de hoje (assinatura = sha1 do JSON enviado ao modelo, calculada por
`tools/leitura_exportar.php`) diferem dos gravados em `ia_leitura`, ou que não têm linha, os padrões mais recentes primeiro. Chama a redatora
(resumo em frases) e a contraditora (explicações legítimas além do roteiro), aplica as travas automáticas e grava só o que passou nelas.
Aplicar antes as migrações 068 e 070.

Prompts, esquemas e travas são os de docs/indicios/ia/validacao-2026-12-15.py (validado em 15/12/2026 em 10 casos), com um ajuste: achado
de grau anotação só pode ser citado com a ressalva de que, sozinho, não é indício (VERSAO_PROMPT red-2). Modelo `claude-opus-5-5`, esforço medium.
Credencial: `--chave-arquivo` (fora do git, "export ANTHROPIC_API_KEY=..."); sem chave (e sem --simular) avisa em stderr e sai com 0. Nunca imprime a chave.
`--simular` não chama o modelo nem grava: imprime as raízes e os papéis pendentes. Cinco erros de modelo seguidos param o lote; recusa vira `recusa`;
falha de qualquer tipo termina com código 0, para não derrubar o resto do cron.
"""
from __future__ import annotations

import argparse
import json
import os
import re
import subprocess
import sys
import unicodedata
from datetime import datetime
from pathlib import Path

import anthropic

try:
    from .doerj_prazos import ligar
    from .doerj_tcerj_dispositivo import carregar_chave
except ImportError:
    from doerj_prazos import ligar
    from doerj_tcerj_dispositivo import carregar_chave

MODELO = os.environ.get('MODELO', 'claude-opus-5-5')
ESFORCO = os.environ.get('ESFORCO', 'medium')
VERSAO_PROMPT = {'redatora': 'red-2', 'contraditora': 'con-1'}
ERROS_SEGUIDOS = 5
LOTE_EXPORTACAO = 20          # raízes por chamada do PHP (cada uma carrega a base em cache; 120 s de CPU por processo na hospedagem)
RAIZ_PROJETO = Path(__file__).resolve().parent.parent
PROIBIDAS = ['fraude', 'fraudul', 'superfaturamento', 'superfaturad', 'direcionamento', 'direcionad', 'desvio', 'propina', 'conluio',
             'esquema', 'corrup', 'criminos', 'ilícit', 'ilicit', 'irregularidade comprovada']

SIS_REDATORA = """Você escreve o resumo de um caso para a área restrita de um painel de controle social sobre contratações do Estado do Rio de Janeiro.
Leitor: servidor de controle interno, jornalista ou pesquisador, que vai decidir se pede documentos.

Regras, sem exceção:
- Use SOMENTE os achados fornecidos. Não acrescente fato, número, data, nome ou interpretação que não esteja neles.
- Cada frase cita os achados de onde vem, pelos ids (A1, A2...). Frase sem achado não existe.
- Todo número que você escrever (valor, data, quantidade, percentual) tem de aparecer, igual, no texto do achado citado.
- Afirme o fato e o quanto ele é raro; nunca afirme irregularidade, intenção ou culpa. Não use: fraude, superfaturamento,
  direcionamento, desvio, propina, conluio, esquema, corrupção, ilícito.
- Achado de grau anotação só pode ser citado com a ressalva de que, sozinho, não é indício.
- De 3 a 6 frases curtas, em português, na ordem: o que o fornecedor contratou e como; o que é raro; o que pedir.
- A última frase diz quais documentos pedir, tirados do campo "documento" dos achados."""

SIS_CONTRADITORA = """Você é o contraditor de um caso de um painel de controle social sobre contratações do Estado do Rio de Janeiro.
Seu papel é proteger a empresa e o órgão de uma leitura apressada: para os achados fornecidos, proponha explicações legítimas
(lícitas e plausíveis) que o roteiro ainda não cobre, e o documento público ou obtenível por Lei de Acesso à Informação que
decidiria entre a explicação legítima e o problema.

Regras:
- Use só os achados fornecidos; cada explicação cita o achado a que responde (A1, A2...).
- Não repita a explicação legítima que já está no achado.
- Não afirme irregularidade nem a descarte: diga o que precisaria ser verdade para a explicação valer.
- Não use: fraude, superfaturamento, direcionamento, desvio, propina, conluio, esquema, corrupção, ilícito.
- De 2 a 5 explicações, em português."""

ESQ_REDATORA = {'type': 'object', 'additionalProperties': False, 'required': ['frases'], 'properties': {'frases': {'type': 'array', 'items': {
    'type': 'object', 'additionalProperties': False, 'required': ['texto', 'achados'],
    'properties': {'texto': {'type': 'string'}, 'achados': {'type': 'array', 'items': {'type': 'string'}}}}}}}
ESQ_CONTRA = {'type': 'object', 'additionalProperties': False, 'required': ['explicacoes'], 'properties': {'explicacoes': {'type': 'array', 'items': {
    'type': 'object', 'additionalProperties': False, 'required': ['achado', 'explicacao', 'documento'],
    'properties': {'achado': {'type': 'string'}, 'explicacao': {'type': 'string'}, 'documento': {'type': 'string'}}}}}}
PAPEIS = {'redatora': (SIS_REDATORA, ESQ_REDATORA, 'frases', ('texto', 'achados')),
          'contraditora': (SIS_CONTRADITORA, ESQ_CONTRA, 'explicacoes', ('achado', 'explicacao', 'documento'))}


def sem_acento(s):
    return ''.join(c for c in unicodedata.normalize('NFD', s.lower()) if unicodedata.category(c) != 'Mn')


def numeros(s):
    """Números como aparecem no texto (1.234,56 / 27/02/2026 / 4,38 / 2021): só dígitos e separadores, sem o ponto final da frase."""
    return [n.rstrip('.,') for n in re.findall(r'\d[\d.,/]*', s)]


def proibida(s):
    t = sem_acento(s)
    return [p for p in PROIBIDAS if sem_acento(p) in t]


def formato_ok(d, papel):
    """A saída estruturada vem do servidor; a conferência de forma é nossa."""
    _, _, chave, campos = PAPEIS[papel]
    if not isinstance(d, dict) or not isinstance(d.get(chave), list):
        return False
    for x in d[chave]:
        if not isinstance(x, dict) or any(c not in x for c in campos):
            return False
        if papel == 'redatora' and not (isinstance(x['texto'], str) and isinstance(x['achados'], list) and all(isinstance(i, str) for i in x['achados'])):
            return False
        if papel == 'contraditora' and not all(isinstance(x[c], str) for c in campos):
            return False
    return True


def chamar(cliente, papel, caso):
    """Uma chamada ao modelo: {'status': ok|recusa|erro_modelo, 'uso': {'in','out'}, 'd': resposta validada}."""
    sistema, esquema, _, _ = PAPEIS[papel]
    pedido = 'Caso (JSON):\n' + json.dumps({'fornecedor': caso['nome'], 'grau': caso['grau'], 'padrao_desde': caso['padrao_desde'],
                                            'achados': caso['achados']}, ensure_ascii=False)
    try:
        r = cliente.messages.create(model=MODELO, max_tokens=16000, system=sistema,
                                    extra_body={'output_config': {'effort': ESFORCO, 'format': {'type': 'json_schema', 'schema': esquema}}},
                                    messages=[{'role': 'user', 'content': pedido}])
    except anthropic.APIError as e:
        print(f'leitura_ia: erro da API, {type(e).__name__}', file=sys.stderr)   # só o tipo: a mensagem pode trazer cabeçalho com a chave
        return {'status': 'erro_modelo', 'uso': {'in': 0, 'out': 0}}
    uso = {'in': r.usage.input_tokens, 'out': r.usage.output_tokens}
    if r.stop_reason == 'refusal':
        return {'status': 'recusa', 'uso': uso}
    bruto = next((b.text for b in r.content if b.type == 'text'), '')
    try:
        d = json.loads(bruto)
    except (TypeError, ValueError):
        return {'status': 'erro_modelo', 'uso': uso}
    return {'status': 'ok', 'uso': uso, 'd': d} if formato_ok(d, papel) else {'status': 'erro_modelo', 'uso': uso}


def travar_redatora(d, caso):
    ids = {a['id']: a for a in caso['achados']}
    aceitas, descartadas = [], []
    for f in d.get('frases', []):
        cit = [i for i in f['achados'] if i in ids]
        fonte = ' '.join(ids[i]['fato'] + ' ' + ids[i]['raridade'] + ' ' + ids[i]['documento'] + ' ' + ids[i]['titulo'] for i in cit)
        motivo = []
        if not cit:
            motivo.append('sem citação válida')
        faltam = [n for n in numeros(f['texto']) if n not in fonte and not re.fullmatch(r'[1-9]', n)]
        if faltam:
            motivo.append('número fora dos achados: ' + ', '.join(faltam))
        if proibida(f['texto']):
            motivo.append('palavra proibida: ' + ', '.join(proibida(f['texto'])))
        (descartadas if motivo else aceitas).append({**f, **({'motivo': motivo} if motivo else {})})
    total = len(d.get('frases', []))
    publicado = total > 0 and len(aceitas) * 2 >= total
    return {'aceitas': aceitas, 'descartadas': descartadas, 'publicado': publicado}


def travar_contra(d, caso):
    ids = {a['id'] for a in caso['achados']}
    aceitas, descartadas = [], []
    for e in d.get('explicacoes', []):
        motivo = []
        if e['achado'] not in ids:
            motivo.append('achado inexistente')
        if proibida(e['explicacao'] + ' ' + e['documento']):
            motivo.append('palavra proibida')
        (descartadas if motivo else aceitas).append({**e, **({'motivo': motivo} if motivo else {})})
    return {'aceitas': aceitas, 'descartadas': descartadas}


def agora() -> str:
    return datetime.now().strftime('%Y-%m-%d %H:%M:%S')


def exportar_php(raizes: list[str]) -> list[dict]:
    """Os casos no formato da IA, de tools/leitura_exportar.php (a base de leitura vem do cache do PHP)."""
    r = subprocess.run(['php', str(RAIZ_PROJETO / 'tools' / 'leitura_exportar.php'), *raizes], capture_output=True, text=True, encoding='utf-8', check=True, timeout=900)
    return json.loads(r.stdout)


def gravadas(conexao) -> dict[tuple[str, str], tuple[str, str]]:
    with conexao.cursor() as cur:
        cur.execute('SELECT raiz, papel, assinatura, status FROM ia_leitura')
        return {(r, p): (a, s) for r, p, a, s in cur.fetchall()}


def padroes(conexao) -> list[str]:
    """Raízes em padrão vigente (padrao_ate nulo; o encerrado fica fora do lote), o mais recente primeiro."""
    with conexao.cursor() as cur:
        cur.execute("SELECT raiz FROM caso_historico WHERE grau = 'padrao' AND padrao_ate IS NULL ORDER BY padrao_desde DESC, raiz")
        return [r[0] for r in cur.fetchall()]


def pendentes(caso: dict, ja: dict) -> list[str]:
    """Papéis a gerar: sem linha, com assinatura diferente da de hoje ou com erro_modelo. Recusa e travado na mesma assinatura não voltam."""
    if not caso['achados']:
        return []
    return [p for p in PAPEIS if (caso['raiz'], p) not in ja or ja[(caso['raiz'], p)][0] != caso['assinatura'] or ja[(caso['raiz'], p)][1] == 'erro_modelo']


def fila(conexao, lote: int, exportar=exportar_php) -> list[tuple[dict, list[str]]]:
    """Até `lote` casos com algum papel pendente, os padrões mais recentes primeiro. Exporta de LOTE_EXPORTACAO em LOTE_EXPORTACAO e para quando o lote enche."""
    ja, saida, todas = gravadas(conexao), [], padroes(conexao)
    for i in range(0, len(todas), LOTE_EXPORTACAO):
        for caso in exportar(todas[i:i + LOTE_EXPORTACAO]):
            falta = pendentes(caso, ja)
            if falta and len(saida) < lote:
                saida.append((caso, falta))
        if len(saida) >= lote:
            break
    return saida


def resultado(papel: str, resp: dict, caso: dict) -> tuple[str, dict | None, int]:
    """(status gravado, conteúdo que passou nas travas, descartados). Redatora com menos da metade das frases: `travado`, sem conteúdo."""
    if resp['status'] != 'ok':
        return resp['status'], None, 0
    if papel == 'redatora':
        t = travar_redatora(resp['d'], caso)
        limpo = [{'texto': f['texto'], 'achados': f['achados']} for f in t['aceitas']]
        return ('ok', {'frases': limpo}, len(t['descartadas'])) if t['publicado'] else ('travado', None, len(t['descartadas']))
    t = travar_contra(resp['d'], caso)
    return 'ok', {'explicacoes': [{k: e[k] for k in ('achado', 'explicacao', 'documento')} for e in t['aceitas']]}, len(t['descartadas'])


def gravar(conexao, caso: dict, papel: str, status: str, conteudo: dict | None, descartados: int, uso: dict) -> None:
    try:
        with conexao.cursor() as cur:
            cur.execute('INSERT INTO ia_leitura (raiz, papel, versao_regras, assinatura, modelo, versao_prompt, gerado, status, conteudo, descartados, tokens_in, tokens_out)'
                        ' VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s) ON DUPLICATE KEY UPDATE versao_regras = VALUES(versao_regras), assinatura = VALUES(assinatura),'
                        ' modelo = VALUES(modelo), versao_prompt = VALUES(versao_prompt), gerado = VALUES(gerado), status = VALUES(status), conteudo = VALUES(conteudo),'
                        ' descartados = VALUES(descartados), tokens_in = VALUES(tokens_in), tokens_out = VALUES(tokens_out)',
                        (caso['raiz'], papel, caso['versao'], caso['assinatura'], MODELO, VERSAO_PROMPT[papel], agora(), status,
                         json.dumps(conteudo, ensure_ascii=False) if conteudo is not None else None, descartados, uso['in'], uso['out']))
        conexao.commit()
    except Exception:
        conexao.rollback()
        raise


def processar(conexao, cliente, itens: list[tuple[dict, list[str]]], max_chamadas: int, simular: bool = False) -> dict:
    """Chama os papéis pendentes de cada caso, aplica as travas e grava. Teto de chamadas por execução; 5 erro_modelo seguidos param o lote."""
    res = {'casos': 0, 'chamadas': 0, 'ok': 0, 'recusa': 0, 'erro_modelo': 0, 'travado': 0, 'descartados': 0, 'tokens_in': 0, 'tokens_out': 0}
    seguidos = 0
    for caso, papeis in itens:
        if simular:
            print(f"{caso['raiz']} {len(caso['achados'])} achados, pendentes: {', '.join(papeis)}")
            continue
        if res['chamadas'] >= max_chamadas:
            break
        res['casos'] += 1
        for papel in papeis:
            if res['chamadas'] >= max_chamadas:
                break
            resp = chamar(cliente, papel, caso)
            res['chamadas'] += 1
            status, conteudo, desc = resultado(papel, resp, caso)
            gravar(conexao, caso, papel, status, conteudo, desc, resp['uso'])
            res[status] += 1
            res['descartados'] += desc
            res['tokens_in'] += resp['uso']['in']
            res['tokens_out'] += resp['uso']['out']
            seguidos = seguidos + 1 if status == 'erro_modelo' else 0
            if seguidos >= ERROS_SEGUIDOS:
                print(f'leitura_ia: {ERROS_SEGUIDOS} erros de modelo seguidos, lote interrompido.', file=sys.stderr)
                return res
    return res


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--lote', type=int, default=30, help='máximo de casos por execução')
    p.add_argument('--max-chamadas', type=int, default=60, help='teto de chamadas ao modelo por execução')
    p.add_argument('--chave-arquivo', help='arquivo fora do git com "export ANTHROPIC_API_KEY=..." (usado pelo cron)')
    p.add_argument('--simular', action='store_true', help='não chama o modelo nem grava; imprime as raízes e os papéis pendentes')
    a = p.parse_args()
    if a.chave_arquivo:
        carregar_chave(a.chave_arquivo)
    if not a.simular and not os.environ.get('ANTHROPIC_API_KEY'):
        print('leitura_ia: ANTHROPIC_API_KEY ausente, nada a fazer.', file=sys.stderr)
        return 0
    try:
        c = ligar()
        try:
            cliente = None if a.simular else anthropic.Anthropic()
            print(processar(c, cliente, fila(c, a.lote), a.max_chamadas, a.simular))
        finally:
            c.close()
    except Exception as e:   # falha aqui não derruba as etapas seguintes do cron. Só o tipo: a causa pode trazer cabeçalho com a chave.
        print(f'leitura_ia: interrompida, {type(e).__name__}.', file=sys.stderr)
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
