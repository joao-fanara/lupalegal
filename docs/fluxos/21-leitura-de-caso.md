# 21 · Leitura de casos: achados, famílias, padrão e relatórios

Código: `app/Leitura.php` (`montar`, `completar`, `grau`, `padraoDesde`, `avaliar`, `caso`, `casosComPadrao`, `diario`, `reconstruir`, `gravarRelatorio`), `tools/leitura_casos.php`, `tools/aquecer_alertas.php`. Telas: a "Leitura do caso" da ficha (etapa 07), a seção "Casos com padrão" de `/painel/inexigibilidade-em-serie` e `/painel/relatorios`. Método: `docs/indicios/metodo.md`.
É **contexto para verificação, fora do score**: não pontua, não afirma irregularidade e nunca vai à ficha pública. Cada `[LEI-nn]` está no [catálogo](regras.json).

Sem diagrama próprio: o fluxo é uma sequência.

1. **Achados.** Cada fator do score e cada alerta de contexto (série, fora do ramo, três de preço, porte, duas divergências de valor, sócio perto do contrato) vira um achado com fato, raridade, roteiro e família [LEI-01].
2. **Raridade e grau.** A taxa de base é "N de M" fornecedores privados com contrato desde 2019; 10% ou menos e fora das anotações por natureza é pista, o resto é anotação [LEI-02].
3. **Caso.** Pistas de 3 ou mais famílias em 24 meses, pela data do fato, formam o padrão; a primeira data em que isso ocorreu é o `padrao_desde` [LEI-03].
4. **Contradições.** Valor original do SIGA contra PNCP e contra o extrato do Diário: mais de 1% e de R$ 10 mil [LEI-04].
5. **Histórico e relatórios.** O diário grava a primeira e a última vez de cada achado; o semanal e o mensal saem do histórico e a falha de uma execução aparece no relatório seguinte [LEI-05].

6. **Leitura por órgão.** A mesma passada sobre as unidades do SIGA: universo de R$ 10 milhões em contratos com fornecedor privado nos últimos 24 meses [LEI-06], pista pelos 10% de unidades mais altas [LEI-07], finalidade pela categoria de objeto atípica [LEI-08], padrão em 3 das 4 famílias [LEI-09] e `padrao_desde` pela reconstrução trimestral desde 2021 [LEI-10]. Código: `Leitura::orgaoAvaliar`, `orgaoDiario`, `orgaoReconstruir`; tela: seção "Leitura do órgão" de `/painel/orgao/<chave>` e "Órgãos com padrão" dos alertas.

7. **Leitura por evento.** Terceira passada, em `app/Eventos.php`: o contrato do SIGA entra no evento do catálogo (`app/dados/eventos.json`) pelo apelido como palavra inteira no objeto normalizado [LEI-11]; o corte dos 10% só vale com 30 edições no catálogo, antes disso tudo é anotação [LEI-12]; o preço unitário só existe quando o objeto traz a quantidade [LEI-13]. Telas: `/painel/evento/<id>`, a seção "Eventos" dos alertas e, fora do código de decisão, `/painel/dossies` e `/painel/dossies/<slug>`, que só mostram estudos de caso escritos com IA, ainda não revisados por pessoa, guardados fora do git.

| Quando | Comando | Saída |
|---|---|---|
| depois do `aquecer_interno.php`, cada um num processo | `php tools/aquecer_alertas.php inexigibilidade`, `fora-do-ramo`, `preco-unidade`, `leitura`, `orgaos`, `eventos` | caches das listas e da base da leitura |
| diário | `php tools/leitura_casos.php --diario` | tabelas `achado_historico` e `caso_historico` (e, em processo próprio depois delas, `orgao_historico`) |
| segunda-feira | `php tools/leitura_casos.php --semanal AAAA-Www` | `app/dados/relatorios/semanal-AAAA-Www.json` |
| dia 1 | `php tools/leitura_casos.php --mensal AAAA-MM` | `app/dados/relatorios/mensal-AAAA-MM.json` |
