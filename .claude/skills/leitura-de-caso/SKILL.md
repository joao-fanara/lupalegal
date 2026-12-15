---
name: leitura-de-caso
description: Método de leitura de casos do Lupa Legal (docs/indicios/metodo.md) aplicado numa sessão do Claude. Use ao investigar um fornecedor ou um caso da imprensa (Empresa A, Empresa B, Empresa C e os próximos), ao revisar o relatório semanal ou mensal de casos, ao escrever um dossiê em docs/indicios/casos/, ao fazer teste retroativo ("o site teria avisado?") e antes de criar ou mudar um sinal, fator ou alerta.
---

# Leitura de caso

O método oficial está em `docs/indicios/metodo.md` e é executado pelo sistema (`app/Leitura.php`, histórico, relatórios). Esta skill
é o mesmo método na mão de uma sessão do Claude. Se esta skill e o `metodo.md` divergirem, vale o `metodo.md`: corrija a skill.

Princípio: **assertivo no fato, humilde na conclusão.** O produto de uma leitura é "que documento pedir, e por quê", nunca "houve crime".

## Passos

1. **Fatos com fonte.** Para cada afirmação, a tabela e o registro de onde veio (SIGA `siga_contrato`/`siga_item`, Diário `atos`/
   `licitacao_publicacao`/`contratacao_instrumento`, PNCP `pncp_contrato`, Receita `empresa_receita`/`empresa_cnae`/`empresa_socio`,
   apurações `TomadasContas`). Números conferidos contra a fonte primária, não contra resumo. O que foi procurado e não apareceu também é
   fato: registre.
2. **Raridade antes de adjetivo.** Nenhum fato vira sinal sem a taxa de base medida no acervo: "N de M fornecedores (X%)". Sem medida,
   é anotação. Coincidência de datas isolada é anotação, por mais tentadora que seja.
3. **Família.** Classifique cada sinal em preço, modalidade, cadastro, rede, tempo ou contradição (`metodo.md`, seção 2). Sinais da
   mesma família não somam. Padrão = 3 ou mais famílias em 24 meses.
4. **Explicações legítimas e documento que decide.** Para cada sinal, pelo menos uma explicação inocente plausível e o documento que
   separa as hipóteses (Termo de Referência, justificativa de inexigibilidade, pesquisa de preço, atesto, lista de presença), com o
   processo SEI. Use `Empresas::ROTEIRO` quando o fator existir.
5. **O que os dados não mostram.** Execução, pagamento e autos do SEI não são públicos em lote: diga o que ficou de fora e que pedido de
   LAI o obtém.
6. **Registro.** Dossiê em `docs/indicios/casos/<caso>.md` com: linha do tempo, tabela de achados (fato, raridade, família, documento),
   grau, data em que viraria padrão, limites. Se o caso tiver apuração pública, registre a data: ela alimenta a validação prospectiva.

## Teste retroativo ("o site teria avisado?")

Avalie cada regra a cada data de contrato usando só os dados até aquela data (exceto o que não tem histórico, como o CNAE: diga isso).
Compare com a primeira apuração pública. Diga sempre que a antecedência é o melhor cenário quando a regra foi desenhada olhando o caso.

## Sinal novo

Antes de propor fator ou alerta: medir a taxa de base no acervo, dizer a família, escrever o roteiro (explicação legítima, o que
resolve, onde), conferir contra os casos conhecidos e contra uma amostra de alertados sem apuração (falso positivo provável). Depois:
REQUIREMENTS.md, ARCHITECTURE.md, `docs/indicios/catalogo.yml` (com família) e só então implementação (agente `programador`).

## Vocabulário

Não afirmar: fraude, superfaturamento, direcionamento, desvio, propina, conluio, esquema. Escrever: acima de, raro, igual a, não
encontrado, merece pedido de documento. Pessoa física: só o necessário, e nunca em texto que saia do painel; nas minutas, "Pessoa A".

## Acesso ao servidor

Consultas ao banco de produção: script Python enviado pela entrada padrão do ssh, com
`eval "$(~/doerj-var/venv/bin/python doerj_ambiente.py)"` (a senha nunca vai para log nem arquivo). Poucas conexões: o servidor bloqueia
o SSH depois de muitas seguidas. Limite de 120 s de CPU por processo. Dado pessoal não fica em arquivo no servidor.
