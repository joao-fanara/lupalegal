-- Fixture temporária MySQL 8.4, somente harness CI. Não é migração.
CREATE TABLE autoridade (
 slot TINYINT UNSIGNED PRIMARY KEY CHECK(slot=1),
 nome VARBINARY(128) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
CREATE TABLE lote (
 digest BINARY(32) PRIMARY KEY,
 geracao BIGINT UNSIGNED NOT NULL UNIQUE CHECK(geracao>0),
 sha_gzip BINARY(32) NOT NULL,
 manifesto JSON NOT NULL,
 UNIQUE KEY geracao_digest(geracao,digest)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
CREATE TABLE ficha (
 lote BINARY(32) NOT NULL,
 id VARBINARY(190) NOT NULL CHECK(OCTET_LENGTH(id)>0),
 jurisdicao VARBINARY(2) NOT NULL CHECK(jurisdicao=_binary'RJ'),
 tipo VARBINARY(24) NOT NULL CHECK(tipo IN (_binary'ordinaria',_binary'complementar')),
 numero BIGINT UNSIGNED NOT NULL CHECK(numero BETWEEN 1 AND 9007199254740991),
 ano SMALLINT UNSIGNED NOT NULL CHECK(ano BETWEEN 1900 AND 2100),
 texto_sha BINARY(32) NULL,
 ficha_sha BINARY(32) NOT NULL,
 conteudo JSON NOT NULL,
 PRIMARY KEY(lote,id), KEY chave_legal(lote,jurisdicao,tipo,numero,ano),
 FOREIGN KEY(lote) REFERENCES lote(digest)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
CREATE TABLE ativo (
 slot TINYINT UNSIGNED PRIMARY KEY CHECK(slot=1),
 digest BINARY(32) NULL,
 FOREIGN KEY(digest) REFERENCES lote(digest)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
CREATE TABLE highwater (
 slot TINYINT UNSIGNED PRIMARY KEY CHECK(slot=1),
 geracao BIGINT UNSIGNED NOT NULL,
 digest BINARY(32) NULL,
 CHECK((geracao=0 AND digest IS NULL) OR (geracao>0 AND digest IS NOT NULL)),
 FOREIGN KEY(geracao,digest) REFERENCES lote(geracao,digest)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
CREATE TABLE autorizacao (
 pin VARBINARY(128) PRIMARY KEY,
 autoridade VARBINARY(128) NOT NULL,
 operacao VARBINARY(16) NOT NULL CHECK(operacao IN (_binary'importar',_binary'rollback')),
 geracao BIGINT UNSIGNED NOT NULL,
 base_ativa BINARY(32) NULL,
 head BINARY(32) NULL,
 destino BINARY(32) NOT NULL,
 envelope JSON NOT NULL,
 justificativa TEXT NOT NULL CHECK(CHAR_LENGTH(TRIM(justificativa))>0),
 aprovador VARBINARY(128) NOT NULL,
 consumido_em DATETIME(6) NULL,
 criado_em DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
CREATE TABLE transicao (
 seq BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 anterior BINARY(32) NULL,
 atual BINARY(32) NOT NULL,
 highwater BIGINT UNSIGNED NOT NULL,
 acao VARBINARY(16) NOT NULL CHECK(acao IN (_binary'importar',_binary'rollback')),
 pin VARBINARY(128) NOT NULL UNIQUE,
 ocorrido_em DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 FOREIGN KEY(pin) REFERENCES autorizacao(pin),
 FOREIGN KEY(atual) REFERENCES lote(digest)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
INSERT INTO autoridade VALUES (1,_binary'custodia-fixture');
INSERT INTO ativo VALUES (1,NULL);
INSERT INTO highwater VALUES (1,0,NULL);
