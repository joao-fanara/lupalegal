-- Votos e acórdãos do TCE-RJ que citam o CNPJ de uma empresa (tools/doerj_tcerj.py, Pesquisa Textual do TCE-RJ, base de votos).
-- Contexto da ficha da empresa, FORA DO SCORE: a medida é classificada automaticamente pelo trecho do voto e precisa ser conferida no PDF.
CREATE TABLE IF NOT EXISTS tcerj_consulta (
  raiz CHAR(8) NOT NULL PRIMARY KEY COMMENT 'raiz do CNPJ (8 dígitos) consultada',
  consultado_em DATETIME NOT NULL,
  total INT UNSIGNED NOT NULL COMMENT 'resultados (processos) achados pela busca (quantidadeTotal), antes do filtro por categoria e por CNPJ no trecho',
  status VARCHAR(10) NOT NULL COMMENT 'ok, parcial ou erro; erro e parcial mantêm os votos da consulta anterior (parcial só acrescenta)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tcerj_voto (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  raiz CHAR(8) NOT NULL,
  cnpj CHAR(14) DEFAULT NULL COMMENT 'CNPJ completo achado no trecho, se houver',
  processo VARCHAR(20) NOT NULL COMMENT 'ex.: 112728-7/2024',
  numero INT UNSIGNED DEFAULT NULL,
  dv TINYINT UNSIGNED DEFAULT NULL,
  ano SMALLINT UNSIGNED DEFAULT NULL,
  natureza VARCHAR(200) DEFAULT NULL COMMENT 'parte do título do processo depois de " - "',
  orgao VARCHAR(200) DEFAULT NULL,
  data DATE DEFAULT NULL COMMENT 'dataDocumento',
  sessao VARCHAR(200) DEFAULT NULL COMMENT 'observacaoDocumento: sessão e relator',
  relator VARCHAR(10) DEFAULT NULL COMMENT 'sigla do relator, de "Relator:XXX" na sessão (não é mapeada para nome de pessoa)',
  colegiado VARCHAR(10) DEFAULT NULL COMMENT 'entre a data e "Relator" na sessão, ex.: O-PLEN, O-PLENV, M-MONO',
  guid CHAR(36) NOT NULL COMMENT 'identificador do documento (PDF)',
  categoria VARCHAR(20) DEFAULT NULL COMMENT 'VOTO ou ACÓRDÃO',
  medida VARCHAR(12) NOT NULL COMMENT 'pagamento, debito, citacao, multa, autora ou mencao: classificação automática',
  trecho VARCHAR(700) NOT NULL COMMENT 'janela de texto em volta do CNPJ, com CPF mascarado',
  UNIQUE KEY ux_tcerj_voto (raiz, guid),
  KEY ix_tcerj_voto_raiz (raiz)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
