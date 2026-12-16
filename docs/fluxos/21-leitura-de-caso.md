# 21 · Leitura de casos: achados, famílias, padrão e relatórios

Código: `app/Leitura.php` (`montar`, `completar`, `grau`, `padraoDesde`, `avaliar`, `caso`, `casosComPadrao`, `diario`, `reconstruir`, `gravarRelatorio`), `tools/leitura_casos.php`, `tools/aquecer_alertas.php`. Telas: a "Leitura do caso" da ficha (etapa 07), a seção "Casos com padrão" de `/painel/inexigibilidade-em-serie` e `/painel/relatorios`. Método: `docs/indicios/metodo.md`.
É **contexto para verificação, fora do score**: não pontua, não afirma irregularidade e nunca vai à ficha pública. Cada `[LEI-nn]` está no [catálogo](regras.json).

Sem diagrama próprio: o fluxo é uma sequência.

1. **Achados.** Cada fator do score e cada alerta de contexto (série, fora do ramo, três de preço, porte, duas divergências de valor, sócio perto do contrato) vira um achado com fato, raridade, roteiro e família [LEI-01].
2. **Raridade e grau.** A taxa de base é "N de M" fornecedores privados com contrato desde 2019; 10% ou menos e fora das anotações por natureza é pista, o resto é anotação [LEI-02].
3. **Caso.** Pistas de 3 ou mais famílias em 24 meses, pela data do fato, formam o padrão; a primeira data em que isso ocorreu é o `padrao_desde` [LEI-03].
4. **Contradições.** Valor original do SIGA contra PNCP e contra o extrato do Diário: mais de 1% e de R$ 10 mil [LEI-04].
5. **Histórico e relatórios.** O diário grava a primeira e a última vez de cada achado; o semanal e o mensal saem do histórico e a falha de uma execução aparece no relatório seguinte [LEI-05].

| Quando | Comando | Saída |
|---|---|---|
| depois do `aquecer_interno.php`, cada um num processo | `php tools/aquecer_alertas.php inexigibilidade`, `fora-do-ramo`, `preco-unidade`, `leitura` | caches das listas e da base da leitura |
| diário | `php tools/leitura_casos.php --diario` | tabelas `achado_historico` e `caso_historico` |
| segunda-feira | `php tools/leitura_casos.php --semanal AAAA-Www` | `app/dados/relatorios/semanal-AAAA-Www.json` |
| dia 1 | `php tools/leitura_casos.php --mensal AAAA-MM` | `app/dados/relatorios/mensal-AAAA-MM.json` |
