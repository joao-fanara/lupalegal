# Relatório executivo do painel (PPTX)

**Status:** publicado no repositório público em 13/12/2026; piloto gerado com a base de prova, não com produção.

O painel é a fonte da verdade e continua sendo a tela de trabalho. Este relatório é um **anexo derivado**: pega só os agregados do cache do score e os transforma em um deck de 7 slides com planilha de fontes, no formato do projeto [hire-your-mck](https://github.com/brianlee0113/hire-your-mck) (MIT). Serve para levar o recorte a quem não vai abrir o painel — reunião de equipe, prestação de contas, discussão de prioridade —, não para substituir a ficha, o SEI ou a análise dos autos.

## O que entra e o que não entra

| Entra | Não entra |
|---|---|
| Número de empresas na fila, por nível e por fator ativo | Nome, razão social, CNPJ ou raiz de empresa |
| Nome público do fator e a contagem de empresas com aquele fator | Detalhe do fator, que pode citar pessoa, processo ou valor |
| Até cinco casos com letra (Empresa A, B, C…), nível, pontuação e nomes dos fatores | Sócios, CPF, doações, servidores, vínculos nominais, grafo |
| Data do cálculo, edição da Receita, data do SIGA e do Diário | Tela, link de acesso ou qualquer credencial |
| Aviso de indício para verificação, não prova | Conclusão sobre culpa ou irregularidade |

O exportador **nunca lê a ficha** de uma empresa: lê `Empresas::riscosEmCache()` (o mesmo objeto do score) e descarta as chaves `nome`, `cnpj`, `raiz`, `orgaos`, `unidades_siga`, `primeira`, `fatores` (detalhe), `descartados`, `em_duvida` e `perguntas`. Antes de gravar, recusa CNPJ de 14 dígitos, CPF mascarado e nomes de empresa que tenham vazado. A checagem também compara o spec com os nomes, CNPJs e raízes do próprio cache — mantidos só em memória, nunca no agregado — e para se qualquer um aparecer. Os testes usam uma fixture com dados sentinela para provar o descarte.

## Como rodar

No servidor, o cache do score fica em `doerj-var/cache/interno-riscos-*.json`. Se não houver cache, abra o painel ou rode `php tools/aquecer_interno.php`; o arquivo é refeito quando muda a edição da Receita, a extração do SIGA ou o Diário.

```powershell
# só o spec (JSON), sem renderizador
python tools/deck_triagem.py --data 2026-12-13

# spec + PPTX + planilha de fontes (primeira execução baixa o hire-your-mck 1.4.0)
python tools/deck_triagem.py --data 2026-12-13 --render

# renderizar um spec já gerado, sem ler o cache (útil na estação)
python tools/deck_triagem.py --spec relatorios/deck-triagem-2026-12-13.json

# conferir o exportador sem banco e sem renderizador
python tools/deck_triagem.py --autoteste
```

**Servidor e estação.** O cache tem detalhe de fator e não deve sair do servidor. O caminho recomendado é gerar o **spec** onde está o cache (`--data`), copiar só o JSON (agregado, sem nome, CNPJ, CPF ou detalhe) para a estação e renderizar lá com `--spec`. Assim o PowerPoint é montado longe do banco, e o dado pessoal não sai do servidor.

`--cache` aponta um arquivo específico; sem ele, o mais recente de `doerj-var/cache` ou de `%TEMP%/doerj-cache`. `--saida` muda a pasta (padrão `relatorios/`, ignorada pelo git).

Saídas:

| Arquivo | O que é |
|---|---|
| `deck-triagem-AAAA-MM-DD.json` | O spec do storyline; é o que o renderizador consome e o que se revisa antes de gerar |
| `deck-triagem-AAAA-MM-DD.pptx` | O deck, 7 slides, gráficos nativos editáveis |
| `deck-triagem-AAAA-MM-DD-sources.xlsx` | Uma aba por slide, com valor, fonte, trecho, localizador e a fórmula viva de cada número calculado |

O `--render` roda `check` e `render` do `hire-your-mck==1.4.0` via `uvx`; se o `uvx` não estiver instalado, o comando para com mensagem clara e o spec continua gravado. O renderizador não entra no CI: ele é uma dependência de relatório, não do site.

## O que o deck mostra

1. Capa: título, data do cálculo e o aviso de que os dados são agregados.
2. Sumário executivo: a tese e três mensagens, cada uma com o slide que a prova.
3. **Tamanho e prioridade:** quantas empresas estão na fila e quantas estão no nível alto e no médio.
4. **Distribuição por nível:** a maior parte da fila está no nível baixo; a prioridade está em poucas empresas.
5. **Fatores:** os fatores que mais aparecem, com os de contexto fora da contagem.
6. **Primeiros casos:** até cinco casos pseudonimizados, com nível, pontuação e fatores.
7. Próximos passos: abrir a ficha, conferir o SEI, registrar a conclusão.

O texto é em português. O formato do hire-your-mck exige `meta.language: "en-US"`; é uma limitação do schema, não uma tradução do conteúdo.

## Conferência antes de enviar

1. Abra o PPTX e leia **só os títulos**: eles devem contar a história inteira.
2. Confira cada número do slide na aba correspondente da planilha de fontes; a coluna *Excerpt* mostra de onde ele veio.
3. Confirme que não há nome de empresa, CNPJ, CPF, sócio ou detalhe de fator no texto, na tabela e nas notas.
4. Confirme a data do cálculo e as datas das bases no rodapé.
5. Leia o aviso: **indício para verificação, não prova de irregularidade**.
6. Só depois de a equipe revisar o caso é que o deck sai do computador. O anexo não é publicação oficial nem substitui a ficha do painel.

## Limites

- **Não é tempo real.** O número é o do cache; a data do cálculo aparece no rodapé. Recarregar o PPTX não antecipa a carga.
- **É derivado.** O painel, a ficha e os autos continuam sendo a fonte; o deck é um recorte com data.
- **Não mede documentos encontrados.** O anexo não sabe quantos casos têm processo no SEI; o portão de revisão da equipe é que decide se a ordem funcionou.
- **Não prova nada sobre uma empresa.** Nível, pontuação e fator são prioridade de conferência; a explicação pode estar nos autos.
- **Não usa dados pessoais.** Se um dia a equipe quiser um anexo com caso nominal, isso é uma decisão à parte, com base legal, minimização e revisão de LGPD.

## Piloto de 13/12/2026

Gerado com `tmp/riscos-teste.json` (base de prova, **não produção**): 28 empresas, 1 no nível alto, 5 no médio e 22 no baixo; 6 fatores no gráfico (fracionamento 13, situação cadastral 4, sanção vigente 3, contato em comum 3, fornecedor heterogêneo 3, sócio e servidor 2); 5 casos. O `check` do hire-your-mck passou com **0 falhas e 0 avisos**; o deck saiu com 7 slides e a planilha com 6 abas. Nenhum nome, CNPJ ou CPF apareceu no PPTX ou no XLSX.

Próximo passo do piloto: rodar contra o cache de produção, revisar com a equipe e decidir se o formato continua. Se o deck não acrescentar ao que o painel e o manual já entregam, ele é descartado sem tocar no site.

## Licença e crédito

O renderizador é o [hire-your-mck](https://github.com/brianlee0113/hire-your-mck), de Brian Lee, sob licença MIT; o formato, os temas e o verificador são dele. O projeto usa a ferramenta como dependência de relatório e mantém o seu próprio exportador, testes e regras de privacidade. Nada do conteúdo do deck é copiado de templates de consultoria: os dados, os textos e os cortes são do LupaLegal.rio.

## Provas

- `python tools/deck_triagem.py --autoteste` — fixture, sem banco e sem renderizador.
- `python -m unittest tests.test_deck_triagem` — pesos lidos do PHP, contas, pseudônimos, privacidade e recusa de vazamento.
- `uvx hire-your-mck check relatorios/deck-triagem-AAAA-MM-DD.json` — schema e regras do formato (0 falhas, 0 avisos no piloto).
- `python -m unittest discover -s tests` — suíte do projeto, que inclui o exportador.
