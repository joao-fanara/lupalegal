-- Licitações e participantes do SIGA (EDITAIS_E_LICITACOES.zip: LICITACOES.CSV, 34 mil linhas, e PARTICIPANTES.CSV, 521 MB, 902 mil
-- linhas; latin-1, ';', atualizado todo dia, sem login). Carga: tools/doerj_siga_licitacoes.py, a cada 6 dias, por tabela de espera
-- (_novo) e troca atômica. Base das tipologias T12 (proposta única), T13 (licitantes ligados) e T17 (rodízio): docs/indicios/frentes-2026-12-08.md.
-- Sem nome de fornecedor nem descrição de item: o nome vem da Receita e de siga_contrato. Participante sem CNPJ de 14 dígitos válido
-- (pessoa física ou vazio) fica de fora.
CREATE TABLE IF NOT EXISTS siga_licitacao (
  id INT UNSIGNED NOT NULL PRIMARY KEY COMMENT 'ID Licitação do SIGA (ID_LIC nos participantes)',
  numero VARCHAR(30) DEFAULT NULL COMMENT 'ex.: PE 046/11',
  unidade VARCHAR(120) DEFAULT NULL,
  objeto VARCHAR(300) DEFAULT NULL,
  modalidade VARCHAR(80) DEFAULT NULL,
  criterio VARCHAR(60) DEFAULT NULL COMMENT 'Critério de Julgamento',
  srp CHAR(1) DEFAULT NULL COMMENT 'S ou N (registro de preços)',
  publicacao DATETIME DEFAULT NULL,
  limite_proposta DATETIME DEFAULT NULL,
  abertura DATETIME DEFAULT NULL COMMENT 'abertura da sessão',
  homologacao DATETIME DEFAULT NULL,
  status VARCHAR(40) DEFAULT NULL,
  valor_homologado DECIMAL(18,2) DEFAULT NULL,
  valor_estimado DECIMAL(18,2) DEFAULT NULL,
  processos VARCHAR(300) DEFAULT NULL COMMENT 'como o SIGA escreve (vários separados por #); a lista inteira está em siga_licitacao_processo',
  regime VARCHAR(30) DEFAULT NULL,
  KEY ix_siga_lic_publicacao (publicacao),
  KEY ix_siga_lic_modalidade (modalidade),
  KEY ix_siga_lic_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Um processo por linha (o campo Processos tem vários separados por '#'). processo_digitos: só os dígitos, até 40, como siga_contrato.
CREATE TABLE IF NOT EXISTS siga_licitacao_processo (
  id_licitacao INT UNSIGNED NOT NULL,
  processo_digitos VARCHAR(40) NOT NULL,
  PRIMARY KEY (processo_digitos, id_licitacao),
  KEY ix_siga_lic_proc_lic (id_licitacao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Um participante por item e CNPJ. Duplicata da chave: vencedor é o OR dos vencedores e fica o menor valor ofertado.
CREATE TABLE IF NOT EXISTS siga_participante (
  id_licitacao INT UNSIGNED NOT NULL,
  id_item INT UNSIGNED NOT NULL,
  raiz CHAR(8) NOT NULL,
  cnpj CHAR(14) NOT NULL,
  vencedor TINYINT(1) NOT NULL DEFAULT 0,
  valor_unit DECIMAL(18,4) DEFAULT NULL COMMENT 'VALOR_UNIT_OFERTADO',
  taxa DECIMAL(9,4) DEFAULT NULL COMMENT 'TAXA_OFERTADA',
  mpe CHAR(1) DEFAULT NULL COMMENT 'S ou N',
  PRIMARY KEY (id_licitacao, id_item, cnpj),
  KEY ix_siga_part_raiz (raiz),
  KEY ix_siga_part_item (id_licitacao, id_item)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
