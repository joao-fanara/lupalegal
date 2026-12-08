-- Observatório de pessoal: linhas de anexo, papel por anexo e ID funcional.
-- Spec: docs/superpowers/specs/2026-10-19-observatorio-pessoal-design.md
--
-- DECISÃO DE 2026-10-20 (usuário): a área restrita do observatório PODE guardar o ID
-- funcional do servidor, para ligar a mesma pessoa entre decretos. É exceção ao RNF-11 e
-- vale só para estas tabelas. Nunca nas tabelas públicas (`atos`, `ato_corpo`): o texto
-- público continua com "[ID omitido]". CPF e RG continuam fora: o Diário de pessoal não os
-- traz, e eles não ajudam a identificar ninguém além do que o ID já faz.
--
-- `id_funcional` é do servidor da decisão (nunca do "anteriormente ocupado por").
ALTER TABLE pessoal_decisao
  ADD COLUMN id_funcional VARCHAR(20) DEFAULT NULL
    COMMENT 'ID funcional do servidor da decisão; só área restrita' AFTER pessoa_chave,
  ADD KEY ix_id_funcional (id_funcional);

-- Uma linha por servidor de uma tabela de anexo. O papel NÃO mora aqui: vem de
-- `pessoal_anexo_papel`, definido por um revisor para o anexo inteiro.
CREATE TABLE IF NOT EXISTS pessoal_anexo_linha (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  chave          CHAR(40) NOT NULL COMMENT 'sha1 determinístico; barra duplicata na reimportação',
  id_ioerj       VARCHAR(40) NOT NULL,
  data_pub       DATE NOT NULL,
  pagina_materia SMALLINT UNSIGNED DEFAULT NULL,
  anexo          VARCHAR(12) NOT NULL COMMENT 'I, II, III, ÚNICO...',
  ordem          SMALLINT UNSIGNED NOT NULL,
  pessoa         VARCHAR(255) NOT NULL,
  id_funcional   VARCHAR(20) DEFAULT NULL,
  cargo          VARCHAR(255) DEFAULT NULL,
  simbolo        VARCHAR(20) DEFAULT NULL,
  criado_em      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_chave (chave),
  KEY ix_anexo (id_ioerj, anexo),
  KEY ix_id_funcional (id_funcional),
  KEY ix_data (data_pub)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- O que as linhas de um anexo significam, dito por um revisor lendo o artigo do decreto.
-- Sem linha aqui, o papel é "indefinido" e as linhas não entram em total nenhum.
CREATE TABLE IF NOT EXISTS pessoal_anexo_papel (
  id_ioerj      VARCHAR(40) NOT NULL,
  anexo         VARCHAR(12) NOT NULL,
  papel         ENUM('nomeacao','exoneracao','transferencia','outro') NOT NULL,
  autor         VARCHAR(100) NOT NULL COMMENT 'REMOTE_USER do servidor',
  justificativa TEXT NOT NULL,
  versao        INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'controle de concorrência',
  atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_ioerj, anexo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pessoal_anexo_papel_hist (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_ioerj      VARCHAR(40) NOT NULL,
  anexo         VARCHAR(12) NOT NULL,
  autor         VARCHAR(100) NOT NULL,
  papel_antes   VARCHAR(20) DEFAULT NULL,
  papel_depois  VARCHAR(20) NOT NULL,
  justificativa TEXT NOT NULL,
  versao_nova   INT UNSIGNED NOT NULL,
  criado_em     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_anexo (id_ioerj, anexo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
