-- Doações eleitorais (TSE) ligadas às contratadas (tools/tse_doacoes.py gera o CSV; tools/doerj_doacoes.py grava, pela entrada
-- padrão, e substitui tudo). Desenho em docs/doacoes-eleitorais.md (indícios D e B, aprovados em 26/11/2026; fora do score).
-- tipo: 'socio' (sócio pessoa física da contratada doou), 'pj' (a própria contratada doou, só até 2014) ou 'candidato' (o próprio
-- candidato é sócio da contratada). origem: 'direta' ou 'originaria' (NULL em candidato).
-- era_socio: 'sim' (já era sócio na data), 'depois' (entrou depois) ou 'incerto' (sem data de entrada).
--
-- doador_nome e cpf_mascarado são DADO PESSOAL (nome como a Receita publica no quadro de sócios, e CPF no formato mascarado
-- `***123456**`): só a área interna e o painel autenticado leem. A ficha pública mostra só frases ("Doação eleitoral de sócio
-- detectada (2022)"), sem nome, valor, candidato nem partido. CPF completo nunca é gravado.
CREATE TABLE IF NOT EXISTS empresa_doacao (
  id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  raiz           CHAR(8)       NOT NULL,
  ano            SMALLINT      NOT NULL COMMENT 'ano da eleição',
  tipo           VARCHAR(10)   NOT NULL COMMENT 'socio, pj, candidato',
  origem         VARCHAR(10)   NULL COMMENT 'direta ou originaria; NULL em candidato',
  doador_nome    VARCHAR(255)  NULL COMMENT 'DADO PESSOAL (socio, candidato): só área interna e painel',
  cpf_mascarado  VARCHAR(20)   NULL COMMENT 'DADO PESSOAL: formato mascarado da Receita, só área interna e painel',
  qualificacao   VARCHAR(120)  NULL COMMENT 'DADO PESSOAL: qualificação do sócio na Receita',
  era_socio      VARCHAR(8)    NOT NULL COMMENT 'sim, depois, incerto',
  candidato_nome VARCHAR(255)  NULL,
  candidato_cargo VARCHAR(60)  NULL,
  partido        VARCHAR(20)   NULL,
  eleito         TINYINT(1)    NULL,
  situacao       VARCHAR(40)   NULL COMMENT 'DS_SIT_TOT_TURNO do TSE',
  data           DATE          NULL COMMENT 'data da receita; em candidato, a da eleição',
  valor          DECIMAL(14,2) NULL,
  PRIMARY KEY (id),
  KEY ix_doacao_raiz (raiz),
  KEY ix_doacao_ano_candidato (ano, candidato_nome(100))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
