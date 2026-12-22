# LupaLegal.rio

Painel de pesquisa, cruzamento e verificação documental da vida pública das
contratações do Estado do Rio de Janeiro. Reúne Diário Oficial, contratos,
aditivos, prazos, sanções e bases públicas para servidores que precisam
entender, conferir e decidir. No ar em [lupalegal.rio](https://lupalegal.rio),
de acesso restrito, por link pessoal.

O LupaLegal organiza a informação; o servidor constrói a verificação. Cada
indício vem com a fonte, a data e o fundamento, e **não prova irregularidade**.
A narrativa e a arquitetura da transição por módulos estão em
[Transição do LupaLegal](docs/transicao-lupalegal.md).

Este repositório tem também o **Portal de Normas do DOERJ**
([doerj.rio](https://doerj.rio)), a camada que baixa, lê e organiza o Diário
Oficial do Estado e que o painel usa como base.

> **Site independente, não oficial.** Não é canal do Governo do Estado do Rio de
> Janeiro nem da Imprensa Oficial. O PDF do Diário servido pelo IOERJ não tem
> valor legal, e a consulta não substitui a publicação oficial.

## Para outros Estados

O código é aberto para que outros entes possam usar e adaptar. Em linhas gerais:

| Camada | Reaproveitamento |
|---|---|
| Fontes nacionais: Receita Federal (CNPJ e sócios), CGU (CEIS e CNEP), TSE, PNCP | quase direto: as bases são as mesmas, muda o filtro de UF |
| Painel: score de indícios, filas, fichas, mapa, acesso por link, mascaramento de CPF | com ajustes: pastas, órgãos e municípios são do RJ; o mapa usa a malha do IBGE |
| Fontes estaduais: Diário Oficial do RJ (IOERJ) e SIGA | precisam ser reescritas para o Diário e o sistema de compras de cada Estado |

## Dados pessoais (LGPD)

O CPF aparece mascarado, como a Receita Federal publica, e o número completo
nunca é gravado (`tools/lgpd.py`). Dados pessoais ficam só no painel de acesso
restrito, para uso na fiscalização. Nenhuma credencial vive no repositório:
`config/config.exemplo.php` é o modelo do `config/config.php`, que não se versiona.

## Licença

[AGPL-3.0](LICENSE). Quem colocar no ar uma versão modificada precisa publicar
o código dela, para que as melhorias voltem para todos.

Autor: João Marcel Fanara Corrêa.

---

## Em que ponto estamos

| Fase | O que entrega | Status |
|---|---|---|
| 0 | Esqueleto, documentação e agendamento | concluída |
| 1 | Downloader do Diário | **concluída** |
| 2 | Provar que a coleta roda no GitHub Actions | **concluída** |
| 3 | Onde os PDFs ficam em definitivo | **concluída** |
| 4 | Extração de texto e separação dos atos | **concluída** |
| 5 | Banco e API | implementados |
| 6 | Interface | publicada |


As [instruções para agentes](AGENTS.md) incluem UFFdevPatterns e a pesquisa de
projetos mantidos no GitHub antes de implementar soluções em domínios desconhecidos.

## Como baixar

Só precisa de Python 3. Nenhuma dependência fora da biblioteca padrão.

```
python tools/doerj_download.py --inicio 2026-09-22
python tools/doerj_download.py --inicio 2026-09-01 --fim 2026-09-22
python tools/doerj_download.py --inicio 2026-09-22 --todos
python tools/doerj_download.py --autoteste
```

O padrão é só a Parte I, do Poder Executivo. `--todos` traz os outros cadernos.
Os arquivos ficam em `dados/AAAA/MM/`, fora do git.

Rodar duas vezes a mesma data não baixa de novo, e dia sem edição sai como
"sem edição" em vez de erro.

## Duas coisas que quem mexer nisto precisa saber

### 200 não é sucesso

O `mostra_edicao.php` responde `Erro.` quando não recebe chave nenhuma. Mas
quando recebe uma chave **inválida**, responde **status 200 com corpo vazio**.

Um downloader que confie no código de status grava centenas de arquivos vazios,
e o log diz que deu tudo certo. A conferência tem que ser sobre o conteúdo:
tipo, tamanho e a assinatura `%PDF` nos primeiros bytes. O downloader confere, e
o [fluxo do Actions](.github/workflows/download-diario.yml) confere de novo.

### O PDF não tem valor legal

O próprio IOERJ nomeia o arquivo `Nao_Possui_Valor_Legal_*.pdf`. O que se coleta
aqui serve para consulta, busca e pesquisa, e não substitui a publicação
oficial. O portal precisa dizer isso onde a pessoa lê, e não num rodapé.

O caminho completo até o PDF, com o truque da chave, está no [CLAUDE.md](CLAUDE.md).

## Como extrair

```
python tools/doerj_extrair.py dados/2026/09/*.pdf
```

Escreve um JSONL por edição, uma linha por matéria publicada, com órgão, tipo,
número, data, ementa e o texto inteiro.

A separação não é adivinhada: **cada matéria do Diário termina com um `Id:` da
própria Imprensa Oficial**, e é ele que marca onde uma acaba e outra começa.

Nem toda matéria é um ato numerado. Entre 13% e 23% são; o resto é movimentação
de pessoal, despacho e retificação. A ferramenta guarda tudo e marca a
diferença, porque decidir o que entra no portal não é trabalho de extrator.


## Do PDF ao banco

```
python tools/doerj_extrair.py  dados/2026/09/*.pdf
python tools/doerj_carregar.py extraido/*.jsonl --pdf dados
python tools/doerj_relacoes.py
```

Rodar duas vezes não duplica nada: o `Id:` do IOERJ é chave única, então
recarregar atualiza as mesmas linhas.

### Uma regra para quem for escrever a tela

**Só revogação com `parcial = 0` derruba o status da norma alvo.**

Um ato pode revogar o art. 2º de uma resolução sem revogar a resolução. Tratar
os dois casos como um faria o portal dizer que uma norma viva está morta — que é
exatamente o erro que este projeto existe para não cometer.


## O banco

Esquema em [001-esquema.sql](backend/db/001-esquema.sql), decalcado do Portal de
Normas e Atos da UFF: `edicoes`, `atos`, `ato_corpo` e `ato_relacoes`.

Para conferir que ele faz o que promete, contra um MySQL de verdade:

```
python backend/db/provar_esquema.py
```

O teste cria o banco do zero, insere três decretos reais do Diário de 22/09/2026
e roda as consultas do portal, incluindo a pergunta que mais importa: **essa
norma ainda vale?**

## Qualidade

A página `/transparencia/secti/acordos` (antes `/acordos`; migração 033, `python tools/doerj_acordos.py --carregar`, mantida pelo cron) reúne convênios, cooperações, acordos e protocolos do sistema SECTI por instituição parceira, lidos dos extratos e das portarias de gestor; exclui estágio, doação e NDA. Os acordos de extrato com término lido também entram em `/prazos` pela tabela `ato_prazo`. Prova: `DOERJ_PORT=3307 php tests/provar_acordos.php`.

As páginas `/contratos` e `/licitacoes` usam tabelas derivadas da migração 024. A carga inicial é `python tools/doerj_contratacoes.py --carregar`, com as mesmas variáveis DOERJ_* da carga do acervo. O cron mantém a janela recarregada. A origem é o DOERJ; a detecção automática não equivale a inventário completo ou execução financeira. Regras e implantação: [contratos e licitações](docs/codex-contratos-licitacoes.md).

O backfill de vigência relê o texto já guardado: `python tools/doerj_contratacoes.py --reprocessar` mede a seco e `--aplicar` grava somente `inicio`/`fim`/`como` de linhas com `fim` nulo. Em 03/12/2026 recuperou 359 linhas e reduziu os grupos sem vigência de 16.167 para 15.877; o backup foi `<trabalho>/backups/doerj-20261203-091616.sql.gz`. Limites e decisão: [spec do backfill](docs/superpowers/specs/2026-12-03-backfill-vigencia-design.md).

Provas específicas (somente bancos descartáveis; `DOERJ_PORT=3307` no ambiente local):

```bash
python -m unittest tests.test_doerj_contratacoes -v
python tests/provar_contratacoes_carga.py
php tests/provar_contratacoes.php
php tests/provar_contratacoes_http.php
```

Estas provas e o lint PHP estão no CI, junto da suíte abaixo. A carga prova transação/idempotência; a integração cobre agrupamento, filtros, paginação e segurança das rotas. Nenhuma dependência nova foi adicionada.

### Prévia local da transição

Com o MySQL de teste na porta 3307, recrie a fixture fictícia e a cópia usada pela prévia:

```bash
DOERJ_PORT=3307 php tests/provar_contratacoes.php
DOERJ_PORT=3307 php tests/provar_painel_http.php
npm run dev -- --host 127.0.0.1 --port 7100
```

O script usa `working files/php/php.exe` quando esse PHP portátil existe, ou `php` do PATH. A raiz abre a Visão geral autenticada com um acesso fictício do banco de teste; o token fica apenas na memória do processo. `/entrada` mostra a página pública. Nenhum dado, configuração ou token de produção é usado. O servidor fica ativo só durante a execução do comando e deve ser encerrado com Ctrl+C.

O painel tem ainda `/painel/prazos` (acesso por link, como as outras telas), **publicada em 03/12/2026**: vencidos nos últimos 90 dias, futuros em 30/60/90, sem vigência lida, serviços continuados, obras e inconsistências de data, em **todas as pastas do Estado** ou numa pasta escolhida; a pública `/prazos` cobre o governo inteiro e `/transparencia/secti/prazos` a SECTI. Há um gráfico mensal de barras empilhadas por urgência. A fonte é o Diário já derivado e o PNCP; a página não calcula saldo de obra e não promete atualização de dois minutos. Prova: `DOERJ_PORT=3307 php tests/provar_prazos.php` (a fixture cria `doerj_prazos_teste`).

O mesmo conjunto de provas executado pelo GitHub Actions pode ser repetido
localmente a partir da raiz do repositório:

```bash
python -m unittest discover -s tests -v
php tests/provar_prazos.php
python tools/doerj_download.py --autoteste
python tools/doerj_extrair.py --autoteste
python tools/doerj_temas.py --autoteste
python tools/doerj_carregar.py --autoteste
python tools/doerj_relacoes.py --autoteste
python tools/doerj_prazos.py --autoteste
python tools/lgpd.py
python tools/vocabulario.py
python tools/contraste.py
php app/provar_texto.php
python backend/db/provar_esquema.py
cp backend/db/instalar.sql /tmp/instalar.sql
python tools/gerar_instalador.py
cmp /tmp/instalar.sql backend/db/instalar.sql
```

`backend/db/provar_esquema.py` é destrutivo somente para o banco indicado por
`DOERJ_BANCO`: ele apaga e recria esse banco. Use exclusivamente um banco
descartável, como `doerj_teste`, e nunca a configuração de produção.

As provas de créditos usam exclusivamente `doerj_credito_teste`, com dados
fictícios. A primeira cria/recria esse banco; as seguintes reutilizam a carga:

```bash
DOERJ_PORT=3307 php tests/provar_credito.php
DOERJ_PORT=3307 php tests/provar_credito_exportacao.php
DOERJ_PORT=3307 php tests/provar_credito_http.php
DOERJ_PORT=3307 bash tests/provar_credito_telas.sh
```

No PowerShell, use `$env:DOERJ_PORT='3307'` e execute os comandos PHP; para o
script de render, use o Git Bash. As provas de arquivo exigem DOM e ZIP no PHP
de teste, já configurados no CI. O código de exportação usa apenas PHP padrão.

Cada tabela de `/creditos` oferece CSV e Excel respeitando seu recorte. CSV tem
BOM UTF-8, separador ponto e vírgula e decimais com vírgula. Os dois formatos
trazem título, ressalva e contexto nas três primeiras linhas; cabeçalho na quinta.
No Excel os valores monetários são números completos, com cabeçalho congelado e
filtro. Campo não lido é vazio, nunca zero; texto não vira fórmula.

---

## Relatório executivo (opcional)

O painel também gera um anexo executivo em PowerPoint e planilha de fontes, a partir dos agregados do score, para quem não vai abrir a tela. Ele **não usa nome, CNPJ, CPF nem detalhe de fator**: os casos aparecem como "Empresa A", "Empresa B". O anexo é derivado do painel e não substitui a ficha, o SEI nem a análise dos autos.

```bash
python tools/deck_triagem.py --render --data 2026-12-13
```

A primeira execução pede `uvx` e baixa o renderizador [hire-your-mck](https://github.com/brianlee0113/hire-your-mck) 1.4.0 (MIT). Saídas em `relatorios/`, fora do git. Para não tirar o cache do servidor (ele tem detalhe de fator), gere o spec lá e renderize na estação com `--spec`. Uso, limites e conferência: [docs/relatorios.md](docs/relatorios.md).

---

## Como está organizado

```
tools/        coleta e extração
backend/db/   modelo de dados
backend/api/  consulta
src/          o portal
docs/         documentação de apoio
```

Os PDFs ficam em `dados/`, que está fora do git. São cerca de 80 páginas por
dia, e repositório não é lugar para isso.

---

## Documentação

| Arquivo | Responde |
|---|---|
| [CLAUDE.md](CLAUDE.md) | o que se sabe do site de origem, com o verificado separado do herdado |
| [REQUIREMENTS.md](REQUIREMENTS.md) | o que o produto faz, para quem, sob quais regras |
| [ARCHITECTURE.md](ARCHITECTURE.md) | como está construído hoje, e só depois o pretendido |
| [STEPS.md](STEPS.md) | em que ponto estamos e o que vem a seguir |
| [docs/relatorios.md](docs/relatorios.md) | o anexo executivo em PPTX: o que entra, o que não entra e como conferir |

---

## Um risco que ainda não foi medido

O servidor que o GitHub Actions usa fica nos Estados Unidos, e sites de governo
estadual às vezes recusam endereço estrangeiro. Se a coleta funcionar na máquina
local e falhar no Actions, o caminho passa a ser cron na hospedagem ou um
servidor próprio rodando o agendamento.

Esse teste é a Fase 2, e ele vem cedo de propósito: descobrir isso depois de
construir o resto seria caro.
