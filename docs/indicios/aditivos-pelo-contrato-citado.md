# Agrupar aditivos pelo contrato citado no título (desenho, 08/12/2026)

Origem: caso IDEAS (`docs/indicios/casos/ideas-fes.md`). Implementado em 08/12/2026 (`regras-fp-17`); a medição final com a salvaguarda fica para a publicação.

## O problema

O score por contrato agrupa os instrumentos por órgão, processo, tipo e número (`Contratacoes::chaveGrupo`). Instrumento sem número lido vira um grupo sozinho (`ato:…`). A regra `Empresas::juntarAditivosSemNumero` só junta o aditivo sem número quando o processo tem **um único** contrato numerado lido no Diário. Ficam de fora dois casos:

- **O contrato original não foi lido**, ou foi lido sem número. Cada aditivo vira um "contrato". O Contrato de Gestão 003/2021 do IDEAS aparece como seis contratos, e o mesmo "pago acima" do SIGA conta seis vezes.
- **O processo tem mais de um contrato** (SEGOV 049/2021, 055/2021 e 002/2022; CEDAE 131, 132 e 133/2021). Hoje a regra desiste, porque fica ambíguo.

Com isso, a série de prorrogações curtas (`prorrogacoes_curtas`) não aparece, porque cada aditivo está sozinho. É o caso do Contrato de Gestão 007 do IDEAS, com seis prorrogações seguidas.

## Regra proposta

1. **Número citado:** de cada instrumento sem número, extrair o número do contrato citado no título e, se não houver, no objeto. O padrão é `contrato … nº N/AAAA`, com até 90 caracteres entre "contrato" e "nº", ano com 2 ou 4 dígitos (2 dígitos vira 20AA) e zeros à esquerda removidos.
   - Vale para aditivo, apostila, termo, prorrogação e rescisão, **e também para o contrato original lido sem número** ("Contrato IPEM/RJ n° 002/2021").
   - Também aceita "Contrato de Gestão N/AAAA", sem o "nº", só com ano de 4 dígitos para não confundir com data.
2. **Junção:** o instrumento recebe esse número e se junta aos demais do **mesmo processo, mesma raiz e mesmo número**. Isso vale também quando o processo tem vários contratos, porque o número desfaz a ambiguidade.
3. A regra atual (um único contrato numerado no processo) continua valendo primeiro.
4. **Salvaguarda para `aditivo_apos_fim`:** só compara com o instrumento imediatamente anterior que tenha fim lido. Se o anterior não tem fim, não há comparação (falso positivo #9: o fim lido do texto é impreciso, e o aditivo sem fim pode ter prorrogado).

## Medição em produção (cópia isolada, banco real; regra 1 sem o contrato original nem a salvaguarda)

- 8.186 instrumentos sem número são aditivo, apostila, termo ou rescisão. Com o padrão, 5.796 ganham número; 2.390 ficam sem (título cortado, "ao Contrato 042/10" sem "nº", "Aditivo I ao Contrato de Empreitada").
- **752 grupos novos juntam 2.059 instrumentos**; outros 565 já eram juntados pela regra atual.
- Fila de contratos: 9.196 → 9.213. Alto 256 → 253, médio 614 → 616.
- Contagem dupla que some: "pago acima" 417 → 393; "valor alto" 420 → 404; "contratação direta" 6.868 → 6.784.
- **IDEAS, Contrato de Gestão 007:** passa a mostrar "6 prorrogações seguidas de 30, 30, 60, 23, 31 e 61 dias". O 003/2021 se junta, e o "pago acima" duplicado some.
- **`aditivo_apos_fim` sobe de 805 para 908** (105 novos). Na amostra, parte é ruído: o 7º aditivo do SEGOV 049/2021 foi comparado com o fim do 5º, porque o 6º não tem fim lido. A salvaguarda 4 existe para isso. A medição tem de ser refeita com ela, e cada caso novo em nível alto ou médio tem de ser conferido.
- **Nenhuma revisão** (dúvida ou falso positivo marcado) usa chave `ato:…`. A mudança de chave dos grupos juntados não perde marcação.

## Riscos e conferência antes de publicar

- Número citado errado no objeto (outro contrato mencionado no texto). Por isso o título vem primeiro, e a junção exige o mesmo processo e a mesma raiz.
- A chave do contrato muda de `ato:…` para `processo|tipo|número`. Links antigos para a ficha de um aditivo solto deixam de abrir.
- Repetir a medição com as regras 1 a 4 e conferir uma amostra de cada fator que subir, contra a checklist da skill `triagem-licitacoes-rj`.

## O que sobrou (amostra de 08/12/2026, depois do `regras-fp-17`)

Contando só os instrumentos cuja contratada tem CNPJ (os que entram no score), sobram **161** sem número e sem contrato citado, de cerca de 9 mil contratos. A maioria não é aditivo: é o próprio contrato com número fora do padrão N/AAAA, sobretudo da Polícia Civil ("Contrato nº 010/SEPOL/2026", "Contrato 79/SEPOL2026"), e contratos sem número ("Contrato de Comodato"). O contrato original sozinho já forma o seu grupo, então não há contagem dupla a desfazer. Só uns poucos aditivos ("Quarto Termo Aditivo ao Contrato nº 034/SEPOL/2022") ficariam juntos se o padrão aceitasse a sigla entre o número e o ano. O ganho não compensa uma regra nova agora. Fica registrado, para rever se um caso concreto depender disso.
