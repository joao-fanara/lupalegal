# Como auditar a lógica do Painel de Indícios

Porta de entrada para quem vem de fora (pessoa, órgão de controle ou agente de IA) conferir **o que o painel decide, por quê, desde quando e com que efeito**, e propor correção de rumo. Tudo aqui está versionado no repositório e pode ser refeito sem acesso ao site.

O painel é material de triagem, não prova. Os pesos são escolhas do projeto, registradas com a decisão de quem as tomou; o nível alto exige dois tipos de sinal ou uma violação objetiva.

## Os quatro marcadores

| Pergunta | Onde está | O que garante |
|---|---|---|
| **O que** a lógica faz | [`docs/fluxos/`](docs/fluxos/README.md): fluxogramas e o catálogo [`regras.json`](docs/fluxos/regras.json), com código de cada regra (`EMP-23`, `CON-15`...), arquivo, trecho literal e linha | `tests/test_fluxos.py` e `python tools/conferir_fluxos.py` falham se o catálogo divergir do código ou se um peso do fluxograma divergir do `Empresas.php` |
| **Desde quando e por quê** mudou | [`docs/fluxos/versoes.json`](docs/fluxos/versoes.json): uma entrada por versão da lógica (`regras-fp-N`), com data, commit, fatores, origem (falso positivo, lacuna, decisão do usuário, calibragem) e a medição que justificou | `tests/test_versoes_logica.py` falha se o código tiver versão sem entrada, ou se um peso mudar sem versão nova (a última entrada guarda os pesos em vigor) |
| **Com que base** cada regra entrou ou ficou fora | [`docs/fluxos/18-medicoes.md`](docs/fluxos/18-medicoes.md) (com gráficos) e os resultados gravados em [`docs/fluxos/medicoes/`](docs/fluxos/medicoes/) | `python tools/medicoes.py <medição>` refaz a conta; `tests/test_medicoes.py` prova a ferramenta |
| **Com que efeito** na fila | [`docs/fluxos/retratos/`](docs/fluxos/retratos/): contagem agregada por nível e por fator depois de cada publicação | `php tools/retrato_score.php` no servidor; dois retratos seguidos mostram o efeito de uma versão |

Erros já encontrados e como foram corrigidos: [`docs/falsos-positivos.md`](docs/falsos-positivos.md) (cada um com teste de regressão). Fundamentos legais e literatura de cada fator: [`app/indicios.json`](app/indicios.json) e [`docs/indicios/`](docs/indicios/README.md). Explicação para leigos: [`docs/manual-painel.md`](docs/manual-painel.md).

## Roteiro sugerido

1. Leia [`docs/fluxos/README.md`](docs/fluxos/README.md) e os documentos 02 a 04 (score da empresa, fatores, score do contrato).
2. Escolha um fator e siga o código dele no catálogo até o trecho em `app/Empresas.php`.
3. Procure o fator em `versoes.json`: quando entrou, o que mudou depois e por quê.
4. Compare os retratos antes e depois da versão que o mudou: o efeito na fila foi o esperado?
5. Refaça a medição que sustentou a decisão (`tools/medicoes.py`) e compare com o JSON gravado. Diferença grande é motivo para rever a regra.
6. Rode os testes: `python -m pytest -q tests`.

## Custo para quem desenvolve

A auditoria não pede trabalho manual durante o desenvolvimento. Quem muda regra ou peso sobe o marcador `regras-fp-N` e roda `python tools/versoes_logica.py "o que mudou"`, que gera a entrada do diário a partir do código; se esquecer, o teste diz o comando. Retratos e medições são gravados na publicação, não a cada commit.

## O que fica fora deste repositório

Dados pessoais (sócios, servidores, CPF mascarado, contatos) não estão aqui nem nos retratos e medições, que trazem só contagens. As fontes são públicas (Diário Oficial do RJ, SIGA, PNCP, Receita Federal, CGU) e estão listadas em [`docs/fluxos/17-coletores.md`](docs/fluxos/17-coletores.md).

## Para propor correção de rumo

Uma proposta útil diz: qual regra (código do catálogo), o caso concreto que ela erra ou deixa passar, e a medição que mostra o tamanho do problema. É o mesmo formato com que o projeto registra as próprias correções em `docs/falsos-positivos.md` e `versoes.json`.
