-- Observatório de pessoal (Fase 2): identidade da pessoa e auditoria da revisão.
-- Spec: docs/superpowers/specs/2026-10-19-observatorio-pessoal-design.md
--
-- `pessoa_chave` é o vínculo de identidade REVISÁVEL: um código interno que o
-- revisor escolhe para dizer "estas decisões são da mesma pessoa". Nome igual não
-- funde ninguém sozinho. Sem chave, a decisão conferida não conta como pessoa
-- distinta confirmada (o painel mostra quantas ficaram assim). Nunca CPF,
-- identidade nem ID funcional: a política do projeto é não os guardar.
ALTER TABLE pessoal_decisao
  ADD COLUMN pessoa_chave VARCHAR(60) DEFAULT NULL
    COMMENT 'código interno da identidade, definido por revisor' AFTER pessoa,
  ADD KEY ix_pessoa_chave (pessoa_chave);

-- Cada alteração de uma decisão deixa uma linha aqui: quem, quando, o quê e por
-- quê, com os campos antes e depois. Nada é apagado; correção também é histórico.
CREATE TABLE IF NOT EXISTS pessoal_auditoria (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  decisao_id    INT UNSIGNED NOT NULL,
  autor         VARCHAR(100) NOT NULL COMMENT 'REMOTE_USER do servidor, nunca parâmetro do visitante',
  acao          ENUM('conferir','rejeitar','corrigir') NOT NULL,
  justificativa TEXT NOT NULL,
  anterior      TEXT NOT NULL COMMENT 'JSON com os campos e o estado antes',
  novo          TEXT NOT NULL COMMENT 'JSON com os campos e o estado depois',
  versao_nova   INT UNSIGNED NOT NULL,
  criado_em     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_decisao (decisao_id),
  CONSTRAINT fk_auditoria_decisao FOREIGN KEY (decisao_id)
    REFERENCES pessoal_decisao (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
