-- Leitura do dispositivo dos documentos do TCE-RJ por modelo de linguagem (RF-TCE-13, AD-TCE-7/8/9; tools/doerj_tcerj_dispositivo.py).
-- FORA DO SCORE. O PDF e o texto completo nunca são gravados: só o dispositivo, com CPF mascarado.
CREATE TABLE IF NOT EXISTS tcerj_documento (
  guid CHAR(36) NOT NULL PRIMARY KEY COMMENT 'identificador do documento (o mesmo de tcerj_voto.guid)',
  processo VARCHAR(20) NOT NULL COMMENT 'ex.: 112728-7/2024',
  baixado_em DATETIME NOT NULL,
  sha256 CHAR(64) DEFAULT NULL COMMENT 'hash dos bytes do PDF baixado; NULL se o download falhou',
  paginas SMALLINT UNSIGNED DEFAULT NULL,
  caracteres INT UNSIGNED DEFAULT NULL COMMENT 'tamanho do texto extraído (normalizado, CPF mascarado)',
  dispositivo_pos INT UNSIGNED DEFAULT NULL COMMENT 'posição da última âncora do dispositivo no texto normalizado',
  dispositivo MEDIUMTEXT DEFAULT NULL COMMENT 'texto do dispositivo, com CPF mascarado',
  versao_extrator VARCHAR(20) NOT NULL COMMENT 'versão do extrator e da regra de âncora (data)',
  status VARCHAR(20) NOT NULL COMMENT 'ok, erro_pdf, sem_dispositivo ou dispositivo_longo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tcerj_leitura (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  guid CHAR(36) NOT NULL,
  raiz CHAR(8) NOT NULL COMMENT 'raiz do CNPJ lida neste documento',
  modelo VARCHAR(40) NOT NULL,
  versao_prompt VARCHAR(20) NOT NULL,
  lido_em DATETIME NOT NULL,
  status VARCHAR(20) NOT NULL COMMENT 'ok, recusa ou erro_modelo',
  papel VARCHAR(15) DEFAULT NULL COMMENT 'destinataria, autora, recorrente, consorciada, mencionada ou ausente',
  confianca VARCHAR(5) DEFAULT NULL COMMENT 'alta, media ou baixa',
  resposta MEDIUMTEXT DEFAULT NULL COMMENT 'JSON bruto devolvido pelo modelo',
  tokens_entrada INT UNSIGNED DEFAULT NULL,
  tokens_saida INT UNSIGNED DEFAULT NULL,
  UNIQUE KEY ux_tcerj_leitura (guid, raiz, versao_prompt),
  KEY ix_tcerj_leitura_raiz (raiz)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tcerj_evento (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  leitura_id INT UNSIGNED NOT NULL,
  guid CHAR(36) NOT NULL,
  raiz CHAR(8) NOT NULL,
  medida VARCHAR(12) NOT NULL COMMENT 'pagamento, debito, citacao, multa, contratacao ou outra',
  resultado VARCHAR(14) NOT NULL COMMENT 'pedido, proposta, aplicacao, manutencao, reducao, afastamento ou indeterminado',
  dirigida_a VARCHAR(12) NOT NULL COMMENT 'empresa, orgao, gestor ou outra_parte',
  trecho VARCHAR(400) NOT NULL COMMENT 'trecho copiado do dispositivo pelo modelo',
  KEY ix_tcerj_evento_leitura (leitura_id),
  KEY ix_tcerj_evento_raiz (raiz)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
