"""Validação da IA redatora e contraditora (RF-MET-7, docs/indicios/metodo.md seção 5). Lê os casos em JSON (entrada padrão),
chama o modelo, aplica as travas automáticas e imprime o resultado em JSON. Não grava nada no banco."""
import json, os, re, sys, unicodedata
import anthropic

MODELO = os.environ.get('MODELO', 'claude-opus-5-5')
ESFORCO = os.environ.get('ESFORCO', 'medium')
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


def sem_acento(s):
    return ''.join(c for c in unicodedata.normalize('NFD', s.lower()) if unicodedata.category(c) != 'Mn')


def numeros(s):
    """Números como aparecem no texto (1.234,56 / 27/02/2026 / 4,38 / 2021): só dígitos e separadores, sem o ponto final da frase."""
    return [n.rstrip('.,') for n in re.findall(r'\d[\d.,/]*', s)]


def proibida(s):
    t = sem_acento(s)
    return [p for p in PROIBIDAS if sem_acento(p) in t]


def chamar(cliente, sistema, esquema, caso):
    pedido = 'Caso (JSON):\n' + json.dumps({'fornecedor': caso['nome'], 'grau': caso['grau'], 'padrao_desde': caso['padrao_desde'],
                                            'achados': caso['achados']}, ensure_ascii=False)
    try:
        r = cliente.messages.create(model=MODELO, max_tokens=16000, system=sistema,
                                    extra_body={'output_config': {'effort': ESFORCO, 'format': {'type': 'json_schema', 'schema': esquema}}},
                                    messages=[{'role': 'user', 'content': pedido}])
    except anthropic.APIError as e:
        return {'status': 'erro_api', 'tipo': type(e).__name__}
    uso = {'in': r.usage.input_tokens, 'out': r.usage.output_tokens}
    if r.stop_reason == 'refusal':
        return {'status': 'recusa', 'uso': uso}
    bruto = next((b.text for b in r.content if b.type == 'text'), '')
    try:
        return {'status': 'ok', 'uso': uso, 'd': json.loads(bruto)}
    except ValueError:
        return {'status': 'json_invalido', 'uso': uso, 'bruto': bruto[:500]}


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


def main():
    casos = json.load(sys.stdin)
    cliente = anthropic.Anthropic()
    saida = []
    for c in casos:
        if not c['achados']:
            saida.append({'raiz': c['raiz'], 'nome': c['nome'], 'status': 'sem achados'})
            continue
        red, con = chamar(cliente, SIS_REDATORA, ESQ_REDATORA, c), chamar(cliente, SIS_CONTRADITORA, ESQ_CONTRA, c)
        item = {'raiz': c['raiz'], 'nome': c['nome'], 'grau': c['grau'], 'n_achados': len(c['achados']),
                'redatora': {k: v for k, v in red.items() if k != 'd'}, 'contraditora': {k: v for k, v in con.items() if k != 'd'}}
        if red['status'] == 'ok':
            item['redatora']['travas'] = travar_redatora(red['d'], c)
        if con['status'] == 'ok':
            item['contraditora']['travas'] = travar_contra(con['d'], c)
        saida.append(item)
        print(f"{c['nome'][:40]}: redatora {red['status']}, contraditora {con['status']}", file=sys.stderr)
    print(json.dumps({'modelo': MODELO, 'esforco': ESFORCO, 'casos': saida}, ensure_ascii=False))


if __name__ == '__main__':
    main()
