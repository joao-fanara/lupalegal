# Triagem do segundo parecer (Codex): sócios de empresa punida

Data: 2026-12-11. Parecer em `2026-12-11-socios-de-empresa-punida-resposta-codex.md`. Primeira triagem (consultor anterior) em `2026-12-11-socios-de-empresa-punida-triagem.md`. Nenhuma regra nem peso muda sem decisão do usuário.

## Checagens feitas antes de triar (no código, `tools/teste_retroativo.php` e `app/Empresas.php`)

| # | Afirmação do parecer | O que o código diz |
|---|---|---|
| K1 | Sem fim, a vigência passada usa o status de hoje (S2) | **Confirma.** `Empresas::sancaoVigente($s, $em)`: com `$em` e sem `fim`, devolve `status === 'Vigente'`, que é o status atual. O comentário admite ("sem outra data, é o que há"). Afeta quem sai do universo em `rt_base`. |
| K2 | Toda sanção federal conta como grave | **Confirma.** `rt_socios_carregar`: `'grave' => true` para toda linha de `sancao_federal`, CNEP com multa incluído. |
| K3 | S4 aceita quem saiu de B antes da punição, quem entrou depois, e quem já saiu de A | **Confirma.** `rt_socios_fatores` só exige `entrada <= corte`; não lê saída de ninguém. A V1 registrada cobre B (sobreposição com a sanção); **não cobre a saída da pessoa de A antes do corte.** |
| K4 | "Sucessora" usa a primeira sanção de B, qualquer que seja | **Confirma.** `$punida[$raiz][0]` é a menor data, sem olhar espécie. |
| K5 | 12 comparações por corte | **Confirma**: 4 fatores × R1, R2, R5. |
| K6 | 12 de 70 contra 39 de 790 em 2024 | Coerente com o placebo registrado (860 empresas com grupo, 70 com o fator, 12 positivos). Não recalculado aqui. |
| K7 | Extrator do Codex fiel à medição | **Confirma** na leitura: mesma pessoa (nome+CPF), mesmo filtro de entrada, mesmas B (sanção até T), mesma janela de R2 (`> T` e `<= fim`). Copiado para `tools/extrair_ocorrencias_r2.php`. Não rodado: a base está só no servidor. |

## Triagem ponto a ponto

| # | Ponto | Procede? | Ação proposta | Custo |
|---|---|---|---|---|
| 1 | Zero pontos, contexto na ficha interna | **Sim**, igual ao ponto 14 da primeira triagem | Decisão do usuário, depois das variantes | — |
| 2 | Vínculo temporal (S4) | **Sim** (K3). Novo em relação à V1: a pessoa pode ter **saído de A** antes do corte | Adendo à V1, antes de rodar: saída registrada da pessoa de A até T desfaz a ligação | baixo |
| 3 | Placebo e G | Confirma o registrado | Nenhuma | — |
| 4 | Escala absoluta (17,1% contra 4,9%; 58 de 70 sem R2) | **Sim**: o documento 18 só dá razões | Acrescentar as taxas brutas ao resultado no documento 18 | baixo |
| 5 | "Grave" e alcance federal (K2) | **Sim** | Adendo antes de rodar: federal só grave quando a categoria for impedimento, suspensão ou inidoneidade (mesma regex de `sancaoFederalVigente`); a V4 (só estadual) já mede a outra metade | baixo |
| 6 | 23 ocorrências não são 23 decisões | **Sim** | Rodar o extrator no servidor e ler os atos (P0 abaixo) | médio (leitura) |
| 7 | `sancaoVigente` com status atual (K1) | **Sim** | Contar por corte quantas exclusões do universo dependem de sanção sem `fim` | baixo |
| 8 | Sucessora pela primeira sanção qualquer (K4) | **Sim**, já é o ponto 11 da primeira triagem | Nenhuma nova | — |
| 9 | R2 é "registro de sanção", não conduta grave | **Sim** como redação | Ajustar o texto do documento 18 | baixo |
| 10 | Multiplicidade (S7) | **Sim** | Dizer no documento 18 quantas comparações foram feitas; a primária V5/G continua sendo a única que decide | baixo |
| 11 | Extensão por evento, A fica no denominador (pergunta 6) | **Sim**; complementa a V2, que tira a empresa inteira | Reportar a V2 como registrada e, à parte, a versão por evento | baixo |
| 12 | Data da primeira observação (lacuna 1) | **Em parte.** Para medir associação, entrada retrodatada não vaza desfecho; para dizer "o painel teria visto em 2022", vaza | Descrever o limite; reconstrução com foto da época só se houver decisão de peso | — |
| 13 | LGPD | **Sim**; já restrito à área interna | Na ficha: fato registral com datas, sem adjetivo ("sucessora", "burla"), e canal de correção | baixo |
| 14 | Segunda prova em período reservado para dar pontos | **Sim** como critério de peso | Levar ao usuário junto com a regra do primeiro consultor | — |

## Onde o parecer foi bom e onde não acrescenta

- Acertou o que o código faz em K1 a K4, com afirmações conferíveis. As citações de lei apontam para o Planalto.
- Não erra fato nenhum que tenha sido possível conferir. As respostas 2, 5 e 7 repetem a primeira triagem.

## P0 rodado: auditoria das 23 ocorrências (11/12/2026)

Rodado no servidor (`<raiz>`; `tools/teste_retroativo.php` idêntico ao do repositório, `sancaoVigente` igual), com o extrator lido pela entrada padrão e nenhum arquivo gravado lá. A saída por empresa ficou fora do repositório. Só agregados abaixo.

| Medida | Resultado |
|---|---:|
| Ocorrências por corte (esperado 5 / 6 / 12) | **5 / 6 / 12**, confere |
| Empresas A únicas | **15** (6 aparecem em mais de um corte) |
| Atos estaduais de A contados em dois cortes | 19 de 56 |
| Grupos independentes (A ligadas pela mesma B) | **13** (um grupo com 3 A; os outros com 1) |
| A que também é B de outra A | 2 |
| Processos distintos nos atos de A | 45 (nenhum partilhado entre duas A) |
| Ato de A com o mesmo processo de sanção de B (extensão) | **0** |
| Motivo do ato que fala em extensão, desconsideração, sócio, burla, sucessão ou coligada | **0** de 56; 39 são inexecução do contrato, 10 "Outros" |
| A com impedimento ou suspensão na janela | **5**; as outras 10 só têm advertência ou multa |
| Ligações ocorrência–B em que a B só tem advertência ou multa até o corte | 18 de 27 (15 B distintas); nenhuma B ligada tem sanção federal |
| Concentração | 3 empresas somam 26 dos 45 processos; órgãos mais frequentes: Polícia Militar e Polícia Penal |

Leitura:
- **O sinal de R2 vem de 15 empresas em 13 grupos, não de 23 casos.** Para a decisão de peso, o número que conta é 13.
- **Não há sinal de extensão.** Pelo processo e pelo motivo registrado, as punições de A são por conduta própria, quase sempre execução do contrato. O teor de cada ato não foi lido; os 10 "Outros" ficam indeterminados até lá.
- **É sobretudo sanção leve dos dois lados.** Em 10 das 15 A o desfecho é advertência ou multa, e na maioria das ligações a B também só tem isso. Combina com "fornecedor de execução ruim cuja ligada também executa mal". Não combina com "punida voltando por outro CNPJ".
- Com 5 empresas no lado grave, R1 não tem volume para decidir nada.

## Leitura do teor: os 10 atos "Outros" e os 6 graves (11/12/2026)

São 15 atos distintos, porque um impedimento também está como "Outros", de 12 processos. O teor veio do acervo do próprio portal (`ato_corpo`, texto integral do DOERJ, busca pelo número do processo, só leitura no servidor). 11 dos 12 processos têm a decisão publicada. O da advertência do DER-RJ (SEI-330002/004996/2024) não aparece no acervo.

**"Outros" (10 atos, 7 processos): todos são falha de execução de contrato, por conduta própria.**
- Polícia Militar, fornecedora de alimentos (3 processos, 2021–2023): deixou de entregar gêneros (filé de merluza, carnes, solúveis) nas unidades. A decisão foi advertência e multa de 0,4% a 2% do contrato.
- Polícia Militar, operadora de telefonia em recuperação judicial: descumpriu os prazos de reparo. A decisão foi multa de 2%.
- Polícia Militar, manejo de resíduos: não forneceu 118 contêineres. A decisão foi impedimento de 12 meses e multa de 10% (é o mesmo processo do ato grave abaixo).
- Hospital da UERJ, material médico: descumprimento contratual. A decisão foi advertência e multa de R$ 6,6 mil.
- DER-RJ, vigilância: advertência, sem texto no acervo. Fica **indeterminado**.

**Graves (6 atos, 5 empresas): conduta própria em todos.**
- Resíduos (o caso acima): impedimento de 12 meses por não entregar os contêineres.
- Fornecedora da Polícia Penal: suspensão de 2 meses aplicada em **março de 2022**. O governador negou o recurso em agosto de 2023, e é essa a data que o SIGA guarda. No corte de 2023, o "evento na janela" é a confirmação de uma decisão anterior ao corte. A mesma empresa mudou de razão social entre as duas publicações (o CNPJ é o mesmo).
- A mesma empresa, na PGE (2025): suspensão de 2 anos por inexecução do contrato.
- Pregão da Polícia Militar: impedimento de 1 mês por não entregar a documentação de habilitação.
- Locação de blindados para a Polícia Militar: impedimento de 1 mês e multa de 0,6% por **entregar 6 veículos registrados no CNPJ de outra empresa**, contra a cláusula do termo de referência que exigia veículos próprios.
- Atas da Casa Civil: impedimento de 6 meses por descumprir uma cláusula da ata (atraso no envio da certidão de débitos).

**Nenhum dos 15 atos estende sanção, desconsidera a personalidade jurídica ou fala de sócio ou sucessão.** Fecha a pergunta de "conduta própria ou extensão": é conduta própria em 14 atos, e 1 fica indeterminado por falta de texto.

**O grupo que concentra o lado grave.** O único grupo com 3 empresas A (seção anterior) reúne a fornecedora da Polícia Penal, a do pregão e a dos blindados, ligadas entre si por sócios em comum. Essas três somam **4 dos 6 atos graves**. É também o único caso em que o teor sugere uso de outra pessoa jurídica: os blindados registrados em nome de terceira empresa. Isso é indício para a ficha interna, não prova (art. 14, § 1º, e art. 160 da Lei 14.133 exigem comprovação). Fora desse grupo, o lado grave tem 2 empresas.

**Divergência de CNPJ, conferida: erro do Diário, não do SIGA.** A multa de 2024 da fornecedora de alimentos (SIGA 42364) traz na decisão publicada o CNPJ 09.060.537/0001-11. Na Receita, esse CNPJ é de **outra fornecedora da Polícia Militar** (terceirização, em recuperação judicial), punida pela mesma secretaria em março e abril de 2024 (SIGA 41606, 42347 e outros). Mas a portaria que abriu esse processo (06/09/2023) e a própria decisão nomeiam a fornecedora de alimentos e o contrato dela (096/2022). O CNPJ foi trocado no despacho publicado, e o SIGA atribuiu à empresa certa. As outras duas decisões dela na janela (SIGA 41666 e 41903, 15/04/2024) trazem o CNPJ correto, 01.920.177/0001-79. **Nada muda na contagem.**

## Os 16 processos inconclusivos, fechados (16/12/2026)

A classificação por processo deixou 16 processos inconclusivos. Uma primeira leitura no SEI público e no SIGA (feita pelo Dot) e depois o texto integral do DOERJ (baixado com `tools/doerj_download.py`), o Diário da Defensoria nº 094/2023 e a CSV de sanções do SIGA de 16/12/2026 resolveram a pergunta de extensão e reduziram a dúvida de deduplicação. O relatório por processo fica fora do repositório (`Documents/Codex/2026-12-11/.../outputs/auditoria-r3-16-processos.md`).

- **Extensão: 0 de 16.** Todos são conduta própria. Nenhum ato fala em sócio, sucessão ou desconsideração. Com isso, os 45 processos dos atos de A passam a 45 de conduta própria.
- **Episódios: entre 14 e 17.** São 11 individualizados e 3 pares em que ainda não se sabe se os atos tratam de um fato ou de dois:
  - Telefonia na Polícia Penal: a mesma multa aparece em processos diferentes porque é o teto de 5% do contrato, aplicado por processo. Um terceiro processo, fora dos 16, foi decidido no mesmo despacho e com o mesmo valor. Recurso e republicação estão descartados.
  - Telefonia na Casa Civil: o contrato tem duas decisões de aplicação, de 2024 e 2025, e a segunda não faz remissão à primeira.
  - Facilities no DEGASE: os dois processos tiveram recursos próprios. A CSV os registra em contratos diferentes, mas o texto das duas fichas cita o mesmo contrato.
- **Resolvidos nesta rodada:**
  - A decisão da Defensoria de 25/05/2023 julgou o recurso: manteve a advertência e reduziu a multa para 2%. É um episódio.
  - Os dois processos da fornecedora de alimentos da Polícia Penal são de contratos diferentes.
  - A multa da operadora na Casa Civil foi publicada com o número do processo de contratação.
  - O extrato de 15/12/2022, que cita um processo da Milano, é outra sanção, contra outra empresa e sobre contrato dela. O número saiu errado; não houve extensão.
- **Erros de fonte achados:** a ficha do SIGA indica a página errada para a multa de 2025 da Casa Civil (25; o ato está na 21), e um despacho publicado traz CNPJ trocado, como já registrado acima. Nenhum muda a contagem.

Para R2, o resultado reforça a leitura anterior. O sinal é de empresas com execução ruim e reincidente, não de punida voltando por outro CNPJ.

## Proposta: frase de contexto na ficha interna (rascunho, 11/12/2026)

Vale só para a área restrita e não dá pontos (ponto 1). A decisão de usar fica com o usuário, depois do resultado das variantes. O tom segue o dos achados da linha do tempo (`Empresas.php`, "coincidência de datas, a verificar"): só o fato registral, com datas e fonte. Nunca "sucessora", "burla", "herdou" ou "ligada a empresa punida".

**Título do bloco:** Sócio em comum com empresa sancionada

**Uma linha por par (pessoa, empresa B):**

> {Pessoa} é {qualificação em A} desta empresa desde {entrada em A} e {consta | constou} como {qualificação em B} da {B} desde {entrada em B}. {Frase de tempo}. A {B} recebeu {espécie} de {órgão} em {data}{, vigente até {fim}}{, processo {nº}}{; mais {n} sanções de {ano} a {ano}}.

**Frase de tempo:** é o ponto de S4. Três estados, calculados contra a data da sanção mais grave de B:
- **Confirmada:** "Estava na {B} quando a sanção foi aplicada." Quando entrou antes da sanção e há edição posterior à sanção, de 05/2023 em diante, que ainda a mostra lá.
- **Incompatível:** "Entrou na {B} {n} meses depois da sanção." Ou "Saiu da {B} em {data}, antes da sanção."
- **Desconhecida:** "Entrou na {B} antes da sanção. Não se sabe se ainda estava lá na data dela: a base só registra saídas a partir de 09/2023." Quando a sanção é anterior a 09/2023 e não há saída registrada. Aqui a V1 conta como presente, mas a ficha não afirma.
- Saída de A: "Saiu desta empresa em {data}." Quando houver.

**Linhas condicionais:**
- Mesmo processo: "A sanção desta empresa de {data} tem o mesmo processo ({nº}): pode ser extensão da sanção da {B}. Confira o ato." Na auditoria isso ocorreu 0 vezes, mas a regra precisa existir.
- Espécie leve: quando B só tem advertência ou multa, a frase diz isso em vez de "sanção". Na auditoria, foram 18 de 27 ligações.

**Rodapé fixo do bloco:**

> Sócio em comum não prova irregularidade. Para estender uma sanção a outra empresa, a Lei 14.133 exige comprovar o propósito de burlar a sanção (art. 14, § 1º) ou o abuso da personalidade jurídica, com contraditório e ampla defesa (art. 160). Fonte: quadro de sócios da Receita (foto atual e edições desde 05/2023) e sanções do SIGA e do CEIS/CNEP.

**Exemplo** (empresas fictícias):

> Ana Souza é sócia-administradora desta empresa desde 03/2019 e constou como sócia da Beta Serviços Ltda desde 08/2015. Entrou na Beta antes da sanção. Não se sabe se ainda estava lá na data dela: a base só registra saídas a partir de 09/2023. A Beta recebeu advertência e multa da Secretaria de Fazenda em 05/2013, processo E-04/123/2012.

**O que não entra:** razão de risco ou taxa da medição (a ficha é sobre o caso, não sobre a estatística), CPF e a pessoa em qualquer página pública.

## Proposta de ordem, para o usuário decidir

1. ~~**P0, auditoria das 23**~~ e ~~leitura do teor~~ feitos acima, com a divergência de CNPJ conferida.
2. ~~Adendos 2, 5 e 7 registrados antes de rodar, e V1 a V5 rodadas~~: V5 em R2 2,23 (1,14–4,35), sobrevive à restrição; V2 sem exclusões; V3 confirmada no corte de 2025 (documento 18).
3. ~~Texto do documento 18 (pontos 4, 9 e 10)~~: taxas brutas, R2 como registro de sanção e contagem de comparações, na seção do placebo.
4. Decisão do usuário sobre peso ou contexto.
