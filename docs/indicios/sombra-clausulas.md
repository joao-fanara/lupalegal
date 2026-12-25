# Modo sombra: segunda leitura das cláusulas de habilitação (24/12/2026)

**Estado: programa pronto e testado com casos inventados. Não implantado. Nenhum edital real foi lido.**

Uma avaliação paralela lê editais públicos ao lado da regra automática e aponta onde uma pessoa deve olhar. Ela não muda alerta, score,
classificação, banco, cron nem tela, e não diz que há irregularidade. Fica em `sombra/`, fora do aplicativo.

## As duas leituras

| Leitura | O que é | O que não é |
|---|---|---|
| Referência experimental | `sombra/referencia_clausulas.py`, cópia exata do blob `2e5afa8` (`tools/clausulas.py` no commit `0d0d4cc`, PR 12) | Não está em produção: em 24/12/2026 não havia `clausulas*.py` no servidor nem no `main`. A meta dela não foi atingida |
| Candidato | Parecer de um revisor externo, em JSON, com citação conferida letra a letra | Não é revisão humana, e o programa não chama modelo nenhum |

O programa confere o SHA do blob antes de usar a referência. Uma letra diferente e ele recusa.

## Como funciona

1. Lê um manifesto com até 5 editais. Cada documento traz fonte, versão e SHA-256; os bytes são conferidos antes de ler.
2. Roda a referência e escolhe as famílias pela regra já congelada nos ensaios: alerta, **ou** `INCONCLUSIVO`, **ou** mais de um documento,
   **ou** `NAO_CITADO`.
3. Grava em `pacotes/` o que o revisor deve ler, sem contar o que a referência achou.
4. Quem estiver autorizado passa o pacote ao revisor e salva a resposta crua em `pareceres/<sha>.json`.
5. Rodando de novo, confere a resposta e grava `relatorios/<rodada>.json` e uma linha em `execucoes.jsonl`.

Classes: `E` exigida na habilitação, `N` negada, `A` só depois, `I` ambígua, `NAO_CITADO`. Famílias: `PR` protesto, `BP` boas práticas,
`AL` alvará, `IF` idoneidade financeira, `CI` capital integralizado, `LA` licença ambiental, `AT` atestados.

**O candidato só mantém alerta, nunca cria:** é preciso alerta da referência com excerto único, classe `E` e todas as citações válidas, sem página sem texto. Discordância, abstenção,
falha, prazo vencido, página sem texto e `E` sem alerta vão para a fila de conferência (`conferir`). As duas leituras saem separadas. `manteria_alerta = null` indica ausência de decisão; nunca conta como alerta removido. O agregado distingue alertas de referência comparáveis e sem decisão.

**Citação válida** aparece exatamente uma vez na página indicada do documento indicado; o relatório guarda posição e hash. Uma citação errada
derruba a família. Forma errada (texto em volta, campo a mais, família faltando, outro pacote) derruba o parecer inteiro. Depois de lido, o
parecer não pode ser trocado: a falha conta. O hash da primeira recepção observada e seu instante ficam em recibo separado em `recebidos/`, mesmo se a resposta for removida ou se o relatório derivado for recriado. A primeira recepção depois do prazo é recusada. A emissão do pacote fica registrada separadamente em `emitidos/`, com verificação dos bytes em nova leitura; mtime não reinicia prazo nem prova recepção. Emissão ou recibo ausente/inconsistente exige conferência. Recibo inconsistente ou ausente após leitura anterior também impede conclusão. Os arquivos de recibos devem ser preservados; não é proteção contra operador que controle todos os arquivos.

## Isolamento e limites

- **Desligado por padrão.** Só roda com `LUPALEGAL_SOMBRA=1`. Um arquivo `PARAR` na pasta de saída interrompe antes do próximo edital.
- **O processo se tranca** depois de carregar (`sys.addaudithook`): recusa rede, outro programa, banco e arquivo fora do manifesto e da saída.
  É proteção contra erro deste programa, não contra código hostil: extensão em C, como a que lê PDF, escapa do gancho.
- **Saída privada:** pasta 700, arquivos 600; recusa pasta de site, repositório ou do aplicativo, links simbólicos/reparse, arquivos com mais de um vínculo, arquivos não regulares e arquivos pertencentes a outro usuário/expostos. Fstat antes de escrita, temporários exclusivos; o operador não deve alterar a árvore privada enquanto a rotina trabalha. A tela só mostra contagens.
- **Tetos:** 5 editais, 10 documentos por edital, 400 páginas e 20 MB por documento, 450 mil caracteres por pacote e 900 mil por rodada,
  60 s de leitura por edital, 72 h de espera pelo parecer. Texto de documento e edital limitados antes da referência; o que passa do teto falha por inteiro; nada é cortado em silêncio.
- **CPF no documento** tira o edital da rodada (`dado_pessoal`). Outros dados pessoais não são detectados. Antes de entregar qualquer pacote ao revisor, operador autorizado deve verificar fonte oficial, versão, ausência de dados pessoais/sensíveis e adequação da transmissão; não enviar pacote integral com esses dados. Nenhum serviço de IA ou gasto adicional foi autorizado pelo modo sombra.
- **Instrução dentro do edital:** o pacote manda o revisor ignorar, e a resposta só vale no formato e com citação. Isso reduz o risco, não elimina.
- **Conjunto humano reservado (30 + 15):** documento público exige `--exclusoes`, uma lista de SHA-256 feita por quem guarda o conjunto.
  O programa exige ao menos 45 resumos distintos e para se houver coincidência. Custodiante autorizado deve atestar que a relação representa os 30 titulares e 15 reservas, usando os identificadores oficiais canônicos; incluir hashes dos arquivos quando disponíveis. Não é suficiente fornecer resumos arbitrários. O programa nunca vê os nomes nem acessa o conjunto reservado. Parecer grande demais ou instável recebe registro de recusa (sem hash parcial), e não pode ser substituído depois. Manifesto, lista, parecer, recibos e relatório anterior têm leitura limitada e recusam mudança de arquivo durante leitura. Pacote e relatório serializados limitados a 10 MB; parecer, manifesto e recibos a 64 kB; lista a 640 kB.

## O que os ensaios mostram, e o que não mostram

Casos inventados, com rótulo de IA. Os números foram refeitos em 24/12/2026 passando os pareceres guardados pelo código desta pasta.

| Conjunto | Referência | Candidato | Selecionados |
|---|---|---|---|
| 70 casos do Claude, revisor Claude | TP 25, FN 10, FP 5, TN 30 | TP 25, FN 10, FP 0, TN 35 | 54 |
| 70 casos do Claude, revisor DeepSeek | TP 25, FN 10, FP 5, TN 30 | TP 25, FN 10, FP 0, TN 35 | 54 |
| 70 casos do DeepSeek, revisor Claude | TP 27, FN 8, FP 8, TN 27 | TP 27, FN 8, FP 0, TN 35 | 47 |

No último, 7 dos 8 FN caíram na fila; o outro nem foi selecionado. Nos ensaios acima, as remoções atingiram apenas falsos positivos, preservando a sensibilidade observada. Por construção, o candidato não cria alertas: em outros conjuntos, a retirada de alertas verdadeiros pode reduzir a sensibilidade. Ausência de decisão não conta como alerta removido.

Isto **não comprova** desempenho em edital real. Além disso, os ensaios pediam uma família por caso, em texto simples; aqui o pacote pede várias
famílias de um edital inteiro, em JSON. Sem rótulo humano o relatório traz contagens, nunca taxa de erro.

## Piloto (só depois de validado por João)

Decisões que faltam: quais 3 a 5 editais, quem gera a lista de exclusões e quem opera o revisor. Nenhum provedor novo é necessário se o pacote for
lido numa sessão já contratada; chamada por API seria gasto novo e não está autorizada. O teto é de 900 mil caracteres por rodada, na ordem de
225 a 300 mil tokens de entrada (estimativa de 3 a 4 caracteres por token, não medida).

Quem guarda o conjunto reservado gera uma linha por cada um dos 45 editais, sem mostrar os nomes, usando IDs oficiais canônicos idênticos aos do manifesto; fornece a lista e atesta a totalidade e a versão de origem. Não abrir nem listar o conjunto para obter os hashes em sessões de avaliação. Se a lista não estiver disponível, o piloto público fica bloqueado:

    python3 -c "import sys,hashlib; [print(hashlib.sha256(' '.join(x.split()).casefold().encode()).hexdigest()) for x in sys.stdin if x.strip()]" < ids.txt > exclusoes.txt

Manifesto (exemplo inventado):

```json
{"contrato": "lupalegal-sombra-manifesto/1", "natureza": "publico", "editais": [
  {"id": "PNCP-EXEMPLO-1", "fonte": "https://exemplo.gov.br/edital/1", "versao": "2026-12-20", "documentos": [
    {"id": "D1", "nome": "Edital", "arquivo": "edital.pdf", "fonte": "https://exemplo.gov.br/edital/1.pdf", "versao": "2026-12-20", "sha256": "<64 hex>"}]}]}
```

**Checklist de pré-voo**

1. CI verde no commit exato, e PR revisado.
2. `ssh SERVIDOR "RAIZ_APP=<raiz> VENV=<venv> bash -s" < sombra/preflight.sh`: destino livre, zero referência no app e no cron. Guardar a saída.
3. Lista de exclusões e declaração do custodiante recebidas; 3 editais iniciais fora dela, públicos e baixados à mão da fonte oficial. Verificar chave, versão e bytes; passar manualmente apenas material sem informações pessoais/sensíveis ao revisor já autorizado. Sem novos gastos e sem API.
4. Só estes dois arquivos vão para o servidor, em `~/lupalegal-sombra/codigo`: `avaliar.py` e `referencia_clausulas.py`. Conferir o SHA-256 dos dois.

**Comando**

    cd ~/lupalegal-sombra && LUPALEGAL_SOMBRA=1 <venv>/bin/python -B codigo/avaliar.py --manifesto entrada/manifesto.json --saida ~/lupalegal-sombra/saida --exclusoes exclusoes.txt

Depois, repetir o pré-voo: as linhas `retrato` têm de sair iguais. A coleta diária e outras publicações também podem mudá-las; na dúvida, parar.

**Parar e voltar atrás:** `touch ~/lupalegal-sombra/saida/PARAR`. Para remover, guardar `saida/` se for útil e apagar `~/lupalegal-sombra`. Não há migração,
cron nem configuração a desfazer.

**Teto por pacote (24/12/2026):** subiu de 300 para 450 mil caracteres por decisão do responsável. Dos quatro editais estaduais de dezembro separados
para o piloto, o maior pacote possível tem 264, 286, 306 e 444 mil caracteres. O teto por rodada não mudou, então eles vão em duas rodadas.

## Método e atribuição

Inspirado na skill *Análise Temática Reflexiva*, de Rafael Sampaio (LABIIA), versão 2.0.0, 2026:
<https://github.com/labiia-lab/analise-tematica-reflexiva>, licença [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). Daqui vieram quatro
ideias, adaptadas a uma tarefa diferente (classificar cláusula, não construir temas): conferência literal de cada excerto, separação entre quem lê e
quem contesta, condição de refutação escrita e recusa de chamar execução de IA de validação humana. Nenhum código foi copiado e nada foi instalado.
O projeto original não endossa este uso.

Alternativas descartadas: chamar um modelo por API (gasto e segredo novos), integrar ao cron ou ao painel (perderia o isolamento) e aceitar citação
aproximada (abriria brecha para trecho inventado; o motivo `citacao_difere_no_espaco` mede quanto a exigência custa).

## Testes

`python -m unittest discover -s tests -p test_sombra.py` (linha de comando real) e, com MySQL, `python tests/provar_sombra_banco.py` (soma de
verificação de todas as tabelas antes e depois).
