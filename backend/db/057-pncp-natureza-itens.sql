-- Natureza dos itens de cada compra do PNCP (M = só material, S = só serviço, MS = mista), do campo materialOuServico de
-- /api/pncp/v1/orgaos/{cnpj}/compras/{ano}/{seq}/itens (tools/doerj_pncp.py, coletar_itens). Só as compras de 8 ou 9 dias úteis de prazo
-- são consultadas: são as únicas em que a resposta muda o fator prazo_curto (serviço comum exige 10, Lei 14.133, art. 55, II, a).
-- NULL em natureza_itens: ainda não coletada (o fator continua com o mínimo de 8). Desenho: docs/indicios/prazo-curto-servicos.md.
ALTER TABLE pncp_compra
  ADD COLUMN natureza_itens VARCHAR(2) NULL COMMENT 'M, S ou MS (materialOuServico dos itens); NULL = não coletada',
  ADD COLUMN natureza_coletada DATETIME NULL COMMENT 'quando a natureza foi coletada';
