-- Regime jurídico e objeto da contratação no SIGA: o score de risco por empresa (Empresas::riscos) usa o regime para escolher o limite
-- de dispensa por valor (art. 75, II da Lei 14.133 ou art. 24, II da Lei 8.666) nos fatores fracionamento, concentração e escalada.
-- Medido em 25/11/2026 na coluna regimejuridico do CONTRATOS.CSV: 'Lei 8.666/1993', 'Lei 14.133/2021' e 'Lei 13.303/2016'.
-- As colunas ficam no fim da tabela: a carga (tools/doerj_siga.py) insere por posição.
ALTER TABLE siga_contrato
  ADD COLUMN regime VARCHAR(20) DEFAULT NULL COMMENT 'regimejuridico do SIGA: Lei 8.666/1993, 14.133/2021 ou 13.303/2016',
  ADD COLUMN objeto VARCHAR(300) DEFAULT NULL COMMENT 'Objeto da contratação, espaços colapsados';
