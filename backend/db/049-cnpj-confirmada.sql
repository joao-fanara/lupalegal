-- CNPJ achado por nome aproximado e confirmado por outra fonte (tools/doerj_confirmar_cnpj.py, 26/11/2026).
-- 'aproximada' fica fora do score e dos vínculos. Quando o SIGA tem o mesmo processo com um fornecedor da mesma
-- raiz de CNPJ, ou o texto da matéria traz um CNPJ válido da mesma raiz, a origem passa a 'confirmada' e conta
-- como 'razao'. O critério guarda a prova ("mesmo processo no SIGA: SEI-...", "CNPJ no texto da matéria ..."),
-- que não cabia em 30 caracteres.
ALTER TABLE empresa_cnpj_razao
  MODIFY criterio VARCHAR(160) NOT NULL COMMENT 'única, única ativa, ambígua, sem correspondência, sem matriz; em origem confirmada, a prova',
  MODIFY origem VARCHAR(10) NOT NULL DEFAULT 'razao' COMMENT 'razao, aproximada (nome limpo ou mesmas palavras; pede conferência), confirmada (aproximada com prova de outra fonte), siga ou manual (vence as automáticas)';
