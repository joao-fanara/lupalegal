# Prazo curto em pregão de serviço (A7): implementado em 08/12/2026 (`regras-fp-18`)

Origem: item A7 de `docs/falsos-positivos.md` (falso negativo). O fator `prazo_curto` só marca compra do PNCP com menos de 8 dias úteis entre a divulgação e o fim das propostas, o mínimo para **bens** por menor preço ou maior desconto (Lei 14.133, art. 55, I, a). Para **serviço comum** por esses critérios o mínimo é 10 (art. 55, II, a). Um pregão de serviço com 8 ou 9 dias úteis hoje passa sem marca.

## Medição (banco real e API do PNCP, 08/12/2026)

- 6.301 compras no `pncp_compra`: 6.007 pregões eletrônicos (modalidade 6) e 294 concorrências (4). Pregão só serve para bens e serviços comuns, por menor preço ou maior desconto, então a pergunta é só "bem ou serviço".
- Prazos medíveis dos pregões: menos de 8 dias úteis, 133; **8 ou 9, 1.442**; 10 a 14, 3.146; 15 a 24, 787; 25 ou mais, 314.
- Das 1.442, **57** estão num processo que tem contrato do Diário com CNPJ (são as que podem virar fator hoje).
- Itens dessas 57 no PNCP (`/api/pncp/v1/orgaos/{cnpj}/compras/{ano}/{seq}/itens`, campo `materialOuServico`): **47 só material, 10 só serviço**, nenhuma mista; 56 por menor preço e 1 por maior desconto.
- As 10 de serviço: preparo e distribuição de refeições (5), mudança, implementação e gerenciamento de serviços, trabalho técnico social (PTTS), estudo de solo e uma contratação da SEDUC. Nenhum contrato desses processos está hoje na fila.

O texto do objeto não basta para classificar ("Contratação de empresa para fornecimento de..." é bem). O campo `materialOuServico` do item é declarado pelo órgão e não depende de leitura de texto.

## Regra proposta

1. **Dado:** coluna nova `pncp_compra.natureza_itens` (`M`, `S` ou `MS`), preenchida pelo coletor só para compras de 8 ou 9 dias úteis (as únicas em que a resposta muda o fator), com no máximo 200 pedidos por execução e 4 s entre pedidos (o PNCP responde 429 depois de uns 10 pedidos seguidos). O acúmulo de 1.442 fecha em 8 execuções; depois são poucas por dia.
2. **Fator:** o mínimo passa a ser **10 dias úteis quando todos os itens são serviço** (`S`), citando o art. 55, II, a; continua 8 para material ou compra mista (conservador: na mista, o mínimo de bens). Sem `natureza_itens` (ainda não coletado), continua 8.
3. Peso, grupo, pergunta (A) e a compatibilidade com o contrato (A6) não mudam.
4. Fica de fora, por ora: serviço especial e obra (25 dias úteis), técnica e preço (35), contratação integrada (60). Não há como distinguir serviço comum de especial pelo PNCP, e a concorrência tem só 1 compra abaixo de 10 dias.

## Riscos

- O órgão pode classificar o item errado no PNCP. O detalhe do fator mostra "itens declarados como serviço no PNCP", e a conferência é o edital.
- Registro de preços de serviço com prazo de 8 ou 9 dias é marcado igual: o art. 55 não distingue.
