# Triagem da resposta do consultor: sócios de empresa punida

Data: 2026-12-11. Resposta em `2026-12-11-socios-de-empresa-punida-resposta.md` (consultor não identificado). Dossiê em `2026-12-11-socios-de-empresa-punida.md`. A resposta é opinião externa: nenhuma regra nem peso muda sem decisão do usuário.

## Checagens feitas antes de triar

| # | Checagem | O que se viu |
|---|---|---|
| C1 | Lei 14.133, art. 14, III e § 1º (texto do Planalto) | O impedimento se estende a quem atua "em substituição" a outra pessoa (inclusive controladora, controlada ou coligada) "com o intuito de burlar a efetividade da sanção", e "desde que devidamente comprovado o ilícito ou a utilização fraudulenta da personalidade jurídica". **Confirma a premissa do consultor:** para o Estado estender a sanção, sócio em comum não basta; é preciso provar o propósito. |
| C2 | Lei 14.133, art. 160 (Planalto) | Desconsideração quando a personalidade é usada com abuso de direito para facilitar, encobrir ou dissimular ilícitos, ou provocar confusão patrimonial. Os efeitos alcançam administradores e sócios com poderes de administração, a sucessora e empresa do mesmo ramo com coligação ou controle. Exige contraditório, ampla defesa e análise jurídica prévia. **"Mesmo ramo" está na lei**, o que reforça o ponto do CNAE (P3). |
| C3 | Acórdão 397/2024 do TCU | **Não encontrado** numa busca na web. O consultor marcou a afirmação como [certeza] sem fonte verificável. Fica [não verificado]; não usamos. |
| C4 | Qualificações dos sócios pessoa física na base (servidor, 11/12/2026) | Sócio-Administrador 15.678; Sócio 7.705; Administrador 3.035; Diretor 2.787; Presidente 1.096; Sócio com Capital 554; Sócio sem Capital 458; Conselheiro de Administração 381; Titular 124; os demais abaixo de 100. **Procurador não aparece**: o quadro de sócios da Receita não traz procurador como sócio. O ponto do procurador não procede. Procede em parte para quem não é dono: diretor e conselheiro (cerca de 3.200 linhas). |
| C5 | Datas das entradas registradas nas 16 edições | Todas as 46.055 entradas têm data (nenhuma usa a data da edição como substituta). Até cada corte: 28.782, 32.092 e 36.978. **Rodar "só quem entrou antes de 05/2023" não muda nada**: todo corte é anterior a 2024 e toda entrada contada já é anterior ao corte. A diferença de cobertura entre os cortes está em **quem saiu**, que só aparece nas edições a partir de 05/2023. |
| C6 | O processo da sanção está na base? | Sim: as sanções estaduais guardam o número do processo. Cruzar o processo da sanção de A com o de B, para achar extensão da mesma decisão, é barato para as estaduais. |

## Triagem ponto a ponto

| # | Ponto do consultor | Procede? | Ação proposta | Custo |
|---|---|---|---|---|
| 1 | S4 deve exigir sobreposição no tempo (a pessoa estava em B quando B foi punida) e virar a variante principal (P0) | **Sim.** É a crítica que o próprio dossiê levantou; C1 e C2 reforçam | Variante "sobreposição": a pessoa entrou em B antes da primeira sanção de B e não saiu antes dela (saída só conhecida a partir de 05/2023; sem saída registrada, conta como presente). Rodar ao lado da ampla | baixo |
| 2 | Tirar os casos de extensão administrativa (mesmo processo) da medição principal (P0) | **Sim** | Marcar como extensão quando a sanção de A, na janela, tem o mesmo número de processo de uma sanção de B; rodar com e sem esses casos | baixo (C6) |
| 3 | Controlar pelo número de empresas do sócio (P1) | **Já em curso.** O teste G (desenho de 11/12, commit 07ed063) compara empresas dentro de faixas de tamanho do grupo (1; 2 a 4; 5 ou mais) | Nenhuma além do G. Se o G for inconclusivo por falta de casos, aí vale um modelo com o tamanho do grupo contínuo | — |
| 4 | O placebo é binário e insuficiente (8.1) | **Em parte.** O placebo P sozinho é binário, mas o desenho já combina P com G, que estratifica pelo tamanho do grupo | Nenhuma | — |
| 5 | Só sócio ou administrador; sem procurador (P1) | **Em parte** (C4): procurador não existe na base; diretor e conselheiro sem participação existem | Variante "dono ou administrador nas duas", tirando diretor e conselheiro, como já faz o fator "dono em comum" | baixo |
| 6 | Medir a cobertura de sócios por corte; rodar só com quem entrou antes de 05/2023 (P2) | **Em parte** (C5): a segunda parte não muda nada. A cobertura que importa é a de saídas | Contar, por corte, quantas ligações A–B dependem de uma pessoa que já tinha saído de B antes de 05/2023 (invisível) contra as que dependem de saída registrada depois. Sai junto com a variante 1 | baixo |
| 7 | Acurácia do rótulo de fraude (R5): amostra manual de 30 a 50 (P2) | **Sim**, e vale para todas as medições, não só esta | Amostra manual numa sessão própria; é trabalho de leitura, não de código | médio |
| 8 | Mesmo ramo (CNAE) (P3) | **Sim** (C2: "mesmo ramo" está no art. 160) | Variante "mesmo CNAE principal" depois de 1 e 2; contexto na ficha | baixo |
| 9 | Assimetria de retenção: a CGU retira sanções vencidas, o Estado guarda (S3) | **Sim**; o dossiê citava a retenção, mas não o viés na medição | Rodar a variante grave só com sanções estaduais e comparar | baixo |
| 10 | S2: excluir A sancionada vigente subestima o efeito | **Não**, como crítica: é o desenho de todos os testes (não se mede quem já está punida). Fica só como limite descrito | Nenhuma | — |
| 11 | Sucessora: exigir abertura durante a vigência da sanção grave | **Sim** | Variante "sucessora na vigência" (aberta entre o início e o fim de sanção grave de B). Poucos casos: só para contexto | baixo |
| 12 | Novo fator subordinado ao de sucessão (S8), nunca somando com ele | **Sim**, coerente com a fila: fatores do mesmo fato formam grupo e só o mais grave conta | Se entrar, no mesmo grupo de "sucede sancionada" | — |
| 13 | Regra de decisão para a fila: R2 ≥ 2,5, limite inferior > 1,5, placebo ≤ 1,2, controle de grupo que não corte o efeito à metade | **Em parte.** A regra do G/P (07ed063) já foi fixada antes de rodar e não muda agora. A do consultor serve para a decisão de **peso**, que é outra e cabe ao usuário | Levar ao usuário quando houver os resultados de 1, 2 e G | — |
| 14 | Contexto na ficha, não pontos, nesta rodada | **Sim** como leitura dos dados de hoje. Decisão do usuário | Pergunta ao usuário depois das medições | — |
| 15 | Expor o sócio pode ferir a reputação de quem é de boa-fé | **Sim**; o dossiê já restringe dado pessoal à área interna | Na ficha interna, mostrar o fato registral com datas (entrou, saiu, punição) e o aviso de que vínculo não é prova (C1) | baixo |

## Onde o consultor errou, ou criticou o que já fazemos

- **[certeza] sem fonte:** o Acórdão 397/2024 (C3) e a "jurisprudência clara do TCU" foram marcados como certeza. A lei (C1, C2) diz algo parecido, mas o acórdão não foi encontrado. **Lição para a skill:** pedir ao consultor que cite fonte conferível (número e link oficial) em toda afirmação jurídica marcada como certeza, e marcar como [provável] o que não conferiu.
- **Procurador** (C4): o dossiê sugeriu procurador como qualificação possível, sem conferir a base. O consultor construiu um P1 sobre isso. **Lição para o dossiê:** conferir na base, antes de escrever, os valores reais de um campo citado como risco.
- **Controle pelo tamanho do grupo:** o consultor tratou como lacuna sem mitigação. O teste G já estava desenhado (07ed063), mas depois do envio do dossiê. Não é erro dele.
- **"Rodar só com quem entrou antes de 05/2023"** (C5): parte de uma leitura errada do que muda entre os cortes. O dossiê não explicou que a cobertura que falta é de **saídas**, não de entradas. **Lição para o dossiê:** dizer exatamente qual parte do dado é incompleta.

## Proposta de ordem, para o usuário decidir

1. **Terminar o placebo de grupo (P e G)**, em curso, com a regra fixada antes.
2. **Variantes restritas, num desenho só, registrado antes de rodar:** sobreposição no tempo (1), sem extensão pelo mesmo processo (2), dono ou administrador nas duas (5), só sanção estadual (9), e a contagem de cobertura de saídas (6). Todas baratas, mesmo código.
3. **Mesmo CNAE e sucessora na vigência** (8, 11), como contexto.
4. **Acurácia do rótulo de fraude** (7), numa sessão própria.
5. **Decisão do usuário** sobre peso ou contexto, com os resultados de 1 a 3 e a regra proposta pelo consultor (13) como referência.
