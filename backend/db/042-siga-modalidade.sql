-- Modalidade da contratação no SIGA: o score de risco por contrato (Empresas::riscosContratos) usa o "Tipo de Aquisição"
-- (contratação direta) e a marca EMERGENCIAL, que já vinham no CONTRATOS.CSV mas não eram gravadas.
-- Medido em 25/11/2026: 131.199 contratos; EMERGENCIAL 'S' em 422 e 'N' no resto; Tipo de Aquisição com valores como
-- 'Pregão Eletrônico - Lei 8.666', 'Inexigibilidade - 14.133/2021', 'Dispensa - Especial', 'Dispensa de Licitação',
-- 'Processo Eletrônico de Dispensa - Lei 14.133/21', 'Pequenas Compras', 'Solicitação de Compra',
-- 'Adesão a Ata Externa - 8.666/93', 'Renovação de Contrato' e 'Termo de Ajuste de Contas - TAC'.
-- As colunas ficam no fim da tabela: a carga (tools/doerj_siga.py) insere por posição.
ALTER TABLE siga_contrato
  ADD COLUMN tipo_aquisicao VARCHAR(80) DEFAULT NULL COMMENT 'Tipo de Aquisição do SIGA',
  ADD COLUMN emergencial CHAR(1) DEFAULT NULL COMMENT 'S ou N, como o SIGA marca';
