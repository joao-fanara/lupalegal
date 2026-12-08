# Manual para leigos — o método do capítulo 26

O modelo é a seção **"Em palavras simples: para que serve esta tela"** do capítulo 26
(Fluxos de contratação) em `docs/manual-painel.md`. O usuário aprovou esse formato
("ficou excelente") e decidiu, em 04/12/2026, que **todos os capítulos** usam esta skill:
fácil de ler por um leigo, com exemplos e, quando possível, com ilustrações. Leia essa
seção antes de começar.

A regra de fundo: **a parte leiga vem primeiro e a parte técnica continua embaixo,
intacta.** Nada do que já foi medido, conferido ou registrado sai do capítulo; o texto
leigo só abre a porta.

## Passo 0 — Entender a tela antes de escrever

1. Leia a view (`app/Views/painel/<tela>.php`) e a classe que calcula os números
   (`app/<Classe>.php`). Anote os rótulos **exatamente como aparecem na tela**: título,
   filtros, opções, colunas, mensagens ("Sem base", "Demais fornecedores"...).
2. Leia o capítulo técnico atual. Ele é a fonte dos fatos; o texto leigo não pode
   contradizê-lo nem inventar nada que não esteja no código ou numa medição registrada.
3. Responda para si, em uma frase: **qual pergunta de uma pessoa comum esta tela
   responde?** Se não couber em uma frase, a seção ainda não está pronta para ser escrita.

## Passo 1 — A estrutura da seção leiga

Abra o capítulo com `### Em palavras simples: para que serve esta tela` e siga esta
ordem (subtítulos `####`):

1. **Analogia do cotidiano (1 parágrafo).** Algo que todo mundo conhece (um bolo e as
   fatias, uma fila, um calendário de contas). Termine com a pergunta da tela **em
   negrito**.
2. **Por que isso importa.** Diga o que pode ser sinal de problema **e** as explicações
   inocentes possíveis. Feche com: a tela não diz qual das duas é verdade; mostra onde
   começar a procurar.
3. **O que a tela não é.** Não acusa ninguém; de onde vêm os dados (Diário, SIGA, PNCP,
   Receita...); o que ela não mede (pagamento, execução...); se tem peso no score.
4. **`#### As palavras que aparecem na tela`.** Tabela `| Palavra | O que quer dizer |`
   com cada rótulo exatamente como na tela. Para unidades (p.p., %, dias úteis), dê um
   mini-exemplo numérico na própria definição ("passar de 10% para 25% é um ganho de
   15 p.p.").
5. **`#### Como a tela está organizada`.** Lista numerada na ordem visual, de cima para
   baixo, com o nome de cada parte em negrito igual à tela e o que se faz com ela.
   A numeração deve bater com os números da ilustração anotada.
6. **Ilustração** (ver Passo 3), logo depois da organização ou do exemplo que ela explica.
7. **`#### Exemplo N: <situação em linguagem comum>`**, de 2 a 4 exemplos:
   - comece com `*Fictício.*` ou `*Os nomes e valores abaixo são fictícios, só para ilustrar.*`;
   - números redondos, com a conta feita no texto (R$ 1 milhão de R$ 10 milhões = 10%);
   - **um exemplo deve ser a armadilha de leitura** da tela (no cap. 26: a fatia cresce
     porque o bolo encolheu). É o exemplo que mais ensina;
   - termine cada exemplo com **o próximo passo concreto** ("abra o processo e leia a
     justificativa da emergência").
8. **`#### Um roteiro em N passos`.** De 3 a 6 passos, no imperativo, que levam do
   primeiro clique até a fonte primária (processo no SEI, publicação no Diário).
9. **Ponte para a parte técnica:** "As seções a seguir explicam em detalhe as regras de
   cálculo, para quem precisa conferir os números."

## Passo 1b — Capítulos que não são uma tela

Fontes de dados, fatores do score, conceitos jurídicos, dados pessoais e limites não têm
tela própria. Use a mesma estrutura, trocando o que for de tela:

| Capítulo de tela | Capítulo conceitual |
| --- | --- |
| `### Em palavras simples: para que serve esta tela` | `### Em palavras simples: <o assunto> em uma página` (ex.: "o que é o SIGA", "como o score decide a ordem da fila") |
| Pergunta que a tela responde | Pergunta que o leitor tem ao chegar aqui ("de onde vem esse número?", "por que essa empresa está na fila?") |
| O que a tela não é | O que isto não é / não prova / não cobre |
| As palavras que aparecem na tela | As palavras deste capítulo (os termos que aparecem no painel ligados ao assunto) |
| Como a tela está organizada | Onde isto aparece no painel (qual tela, qual coluna, qual selo) |
| Tela anotada | Esquema do conceito: caminho do dado, linha do tempo, régua de pontos, árvore de empresas |
| Roteiro em passos | Como usar isto na triagem (o que conferir, em que ordem, onde está a fonte primária) |

Capítulos de fator do score: para cada fator, um exemplo fictício que **dispara** o fator e
outro, parecido, que **não dispara** (o falso positivo que a regra evita). Capítulos de
fonte: o caminho do dado do órgão de origem até a tela, com a periodicidade e o que pode
atrasar. Capítulos curtos (menos de 30 linhas) podem ter a seção leiga reduzida: analogia,
palavras, um exemplo e o "como usar"; a figura é opcional quando nada se ganha vendo.

## Passo 2 — Regras de escrita

- Frases curtas, voz ativa, tratamento direto ("Escolha o ano", "Clique no nome").
- Nenhum termo técnico sem explicação na primeira vez. Siglas por extenso uma vez.
- Rótulos da tela sempre **em negrito e idênticos à tela**. Se a tela mudar, o manual muda
  no mesmo commit (regra do AGENTS.md).
- Números no formato brasileiro: R$ 1.234,56; 94,2%; 03/12/2026.
- **Exemplos nunca usam empresa, CNPJ, servidor ou órgão reais** (não acusar ninguém,
  LGPD): Empresa Alfa, Beta, Gama; Secretaria X, Fundação Y, Hospital Z.
- Nada de promessa que o sistema não cumpre ("tempo real", "prova de fraude").
- Linguagem neutra: "pode indicar", "vale olhar com calma", nunca "fraude" ou "irregular"
  como conclusão.
- Sem travessão em excesso e sem jargão de marketing. Prefira ponto final a vírgula longa.

## Passo 3 — Ilustrações

Toda seção leiga deve ter pelo menos uma figura quando a tela tiver gráfico, fluxo ou
conta que se entende melhor vendo. Tipos, em ordem de utilidade:

1. **Tela anotada (esquemática):** a tela redesenhada de forma simplificada, com dados
   fictícios e círculos numerados que batem com "Como a tela está organizada".
2. **Figura do exemplo-armadilha:** o antes e depois desenhado (no cap. 26, dois bolos de
   tamanhos diferentes com a fatia da empresa destacada).
3. **Linha do tempo ou fluxo:** para prazos, sequência de atos, coleta.

Como fazer:

- **SVG escrito à mão** em `public/assets/manual/<capitulo>-<tema>.svg` (ex.:
  `fluxos-tela.svg`). Sem biblioteca, sem imagem externa, sem fonte externa, sem script.
- `viewBox` com largura ~1200 e `font-family="system-ui, -apple-system, 'Segoe UI', sans-serif"`;
  texto com no mínimo 18 unidades de tamanho para continuar legível quando a imagem
  encolhe no celular.
- Use **atributos de apresentação** (`fill`, `stroke`, `font-size`), nunca `style=""`
  nem `<style>`: o painel tem CSP estrita e o gerador recusa `style`.
- Fundo: o CSS do manual já põe a imagem num cartão branco (`.manual img`), então
  desenhe para fundo branco nos dois temas.
- Paleta fixa, a do tema claro do painel: texto `#17323a`; texto de apoio `#4a646d`;
  destaque `#1b8b80`; destaque claro `#a8d8d2`; neutro `#c9d3d4`; filete `#d3dfde`;
  alerta (só para chamar atenção, nunca como série) `#b4532a`.
- Toda figura tem título dentro dela e a linha "Exemplo fictício" quando houver dados.
- Marcadores numerados: círculo `#17323a` com número branco, raio ~18.
- No markdown: `![<frase que diz o que a figura ensina>](/assets/manual/<arquivo>.svg)`.
  O texto alternativo é a conclusão da figura, não "imagem de gráfico".
- **Renderize e olhe** antes de publicar: abra o SVG no navegador (ou
  `python -m http.server` na pasta e o navegador embutido), tire captura e procure texto
  sobreposto, corte nas bordas e rótulos longe do que indicam.

## Passo 4 — Teste do leitor leigo

Antes de dar por pronto, entregue **só a seção leiga** a um subagente barato (haiku),
com a instrução: "Você não conhece o sistema. Leia e responda: (1) para que serve esta
tela? (2) o que significa <palavra principal>? (3) no exemplo-armadilha, a empresa ficou
mais suspeita? por quê? (4) qual o primeiro passo depois de achar um caso?". Se alguma
resposta errar ou hesitar, reescreva o trecho responsável e repita.

## Passo 5 — Fechar

1. Suba a versão no topo do manual (1.x → 1.x+1).
2. Se criou termo novo, ponha no glossário (Apêndice C) com o número do capítulo.
3. `python tools/manual_painel.py` e `python -m unittest tests.test_manual_painel -q`.
4. Publique `app/dados/manual-painel.html` e os SVGs novos de `public/assets/manual/`
   (backup no servidor, md5 local e remoto iguais), e registre em `STEPS.md`.
5. Commit com o markdown, o HTML gerado e os SVGs juntos.

## Checklist rápido

- [ ] Pergunta da tela em uma frase, em negrito, no primeiro parágrafo
- [ ] "O que a tela não é" presente
- [ ] Tabela de palavras com rótulos idênticos à tela (conferidos com grep na view)
- [ ] Organização numerada na ordem visual
- [ ] 2 a 4 exemplos fictícios, um deles a armadilha, cada um com o próximo passo
- [ ] Roteiro em passos até a fonte primária
- [ ] Pelo menos uma ilustração SVG, renderizada e conferida
- [ ] Teste do leitor leigo aprovado
- [ ] Parte técnica preservada; versão, glossário, HTML e teste em dia
