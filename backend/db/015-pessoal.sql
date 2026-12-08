-- Observatório de nomeações e exonerações (Fase 1: candidatos).
-- Spec: docs/superpowers/specs/2026-10-19-observatorio-pessoal-design.md
--
-- Uma linha por DECISÃO dentro de uma matéria, não por matéria: a mesma matéria
-- reúne decisões de vários órgãos. `tools/doerj_pessoal.py` gera os candidatos;
-- ninguém é "conferido" sem revisão humana (Fase 2).
--
-- `chave` é determinística (matéria + ordem + tipo + pessoa + trecho), então
-- reimportar não duplica. Se o trecho mudar, a chave muda: entra como candidato
-- novo e a linha antiga fica para a Fase 2 marcar como substituída.
--
-- Pessoa guardada só pelo nome do ato público. CPF, identidade e ID funcional
-- não entram (o extrator já os mascara antes da gravação).
CREATE TABLE IF NOT EXISTS pessoal_decisao (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  chave          CHAR(40) NOT NULL COMMENT 'sha1 determinístico; barra duplicata na reimportação',
  id_ioerj       VARCHAR(40) NOT NULL,
  data_pub       DATE NOT NULL,
  pagina_materia SMALLINT UNSIGNED DEFAULT NULL COMMENT 'página onde a MATÉRIA começa; a da decisão exata fica para a Fase 2',
  ordem          SMALLINT UNSIGNED NOT NULL COMMENT 'posição da decisão dentro da matéria; há matérias com mais de 300',
  tipo           ENUM('nomeacao','exoneracao','sem_efeito','retificacao') NOT NULL,
  pessoa         VARCHAR(255) DEFAULT NULL COMMENT 'nulo em decisão coletiva: nunca assumir pessoa pelo decreto',
  cargo          VARCHAR(255) DEFAULT NULL,
  simbolo        VARCHAR(20)  DEFAULT NULL,
  orgao_publica  VARCHAR(255) DEFAULT NULL COMMENT 'quem publica',
  orgao_cargo    VARCHAR(255) DEFAULT NULL COMMENT 'órgão do cargo; campo distinto de quem publica',
  transferencia  TINYINT(1) NOT NULL DEFAULT 0,
  pendencia      ENUM('anexo','pessoa') DEFAULT NULL COMMENT 'anexo: ler o anexo; pessoa: nome não resolvido',
  evidencia      TEXT NOT NULL,
  estado         ENUM('candidato','conferido','rejeitado','substituido') NOT NULL DEFAULT 'candidato',
  versao         INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'controle de concorrência da Fase 2',
  criado_em      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_chave (chave),
  KEY ix_data (data_pub),
  KEY ix_estado (estado, data_pub)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
