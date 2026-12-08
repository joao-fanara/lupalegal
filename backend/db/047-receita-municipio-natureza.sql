-- Município (com código IBGE), CEP, bairro, natureza jurídica e porte da matriz de cada contratada, da base aberta da
-- Receita (tools/receita_vinculos.py lê; tools/doerj_vinculos.py grava, junto do resto de empresa_receita).
-- Serve ao mapa do painel (onde atuam as contratadas) e a dois falsos positivos abertos (docs/falsos-positivos.md):
-- A1, ente público contratado por outro órgão pontua (natureza 1xxx); A4, consórcio reconhecido só pelo nome (2151, 1210, 1228).
--
-- CEP e bairro de empresa individual/MEI são DADO PESSOAL (a sede costuma ser a casa da pessoa): só a área interna e
-- o painel autenticado leem. Nenhuma página pública lê CEP ou bairro, e o mapa mostra MEI e empresa individual
-- só no nível do município.
-- municipio_receita é o código da Receita (não o do IBGE); municipio_ibge vem de tools/municipios_ibge.py e fica
-- NULL quando o nome não casou com a lista do IBGE.
ALTER TABLE empresa_receita
  ADD COLUMN natureza CHAR(4) NULL COMMENT 'natureza jurídica (Naturezas.zip); 1xxx administração pública; 2151, 1210 e 1228 consórcios',
  ADD COLUMN porte CHAR(2) NULL COMMENT '00 não informado, 01 micro, 03 pequeno, 05 demais',
  ADD COLUMN municipio_receita CHAR(4) NULL COMMENT 'código do município na Receita, NÃO o do IBGE',
  ADD COLUMN municipio_ibge INT NULL COMMENT 'código IBGE de 7 dígitos',
  ADD COLUMN municipio_nome VARCHAR(80) NULL,
  ADD COLUMN cep CHAR(8) NULL COMMENT 'DADO PESSOAL se MEI/empresa individual: só área interna',
  ADD COLUMN bairro VARCHAR(80) NULL COMMENT 'DADO PESSOAL se MEI/empresa individual: só área interna',
  ADD KEY ix_receita_municipio (municipio_ibge);
