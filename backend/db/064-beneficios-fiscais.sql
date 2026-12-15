-- Benefícios fiscais e incentivos econômicos de empresas do Rio de Janeiro.
--
-- Duas fontes públicas, em tabelas separadas porque têm chaves e significados diferentes:
--
-- 1. SEFAZ-RJ/BEFIS: estabelecimentos que usufruem benefícios fiscais tributários de ICMS, de caráter
--    não geral. A consulta pública é por CNPJ; cada linha é uma combinação de processo, lei e tipos de
--    desoneração. A fonte publica a situação atual, então as linhas que somem do arquivo ficam com
--    `presente = 0` em vez de serem apagadas (histórico do que já foi visto).
-- 2. CODIN/CPPDE: resultados das deliberações da Comissão Permanente de Políticas para o Desenvolvimento
--    Econômico. A planilha não tem CNPJ; a ligação com a raiz é feita pelo processo SEI quando ele aparece
--    também na base da SEFAZ, ou pelo nome exato, e fica registrada em `cnpj_origem`. Linha sem ligação
--    continua gravada, com raiz nula, e não aparece em ficha nenhuma.
--
-- Nenhuma das duas tabelas contém CPF ou dado pessoal. Benefício fiscal é dado público e, por si, não é
-- indício de irregularidade: fica fora do score, como contexto para conferência.
CREATE TABLE IF NOT EXISTS beneficio_fiscal (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  chave CHAR(40) NOT NULL COMMENT 'sha1 do registro de origem, para a carga ser idempotente',
  cnpj CHAR(14) NOT NULL,
  raiz CHAR(8) NOT NULL,
  nome VARCHAR(300) NOT NULL COMMENT 'nome empresarial como na consulta pública',
  nome_chave VARCHAR(300) NOT NULL COMMENT 'nome normalizado para casar com a planilha da CODIN',
  inscricao_estadual VARCHAR(20) DEFAULT NULL,
  processo VARCHAR(80) NOT NULL DEFAULT '',
  legislacao VARCHAR(500) NOT NULL DEFAULT '' COMMENT 'leis ou decretos do registro, separados por ponto e vírgula',
  legislacao_titulo TEXT DEFAULT NULL COMMENT 'títulos das normas, na ordem da fonte',
  legislacoes TEXT DEFAULT NULL COMMENT 'JSON com a lista de normas (lei/decreto e título) da fonte',
  tipos VARCHAR(500) NOT NULL DEFAULT '' COMMENT 'tipos de desoneração, separados por ponto e vírgula',
  desoneracoes TEXT DEFAULT NULL COMMENT 'JSON com a lista de tipos, data de início e data de fim da fonte',
  inicio DATE DEFAULT NULL COMMENT 'data de início de fruição',
  fim DATE DEFAULT NULL COMMENT 'maior data de fim entre os tipos, ou a data final de fruição da fonte',
  status VARCHAR(30) NOT NULL DEFAULT '',
  presente TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = consta na última consulta; 0 = só em consulta anterior',
  coletado_em DATETIME NOT NULL COMMENT 'última vez que a fonte trouxe este registro',
  atualizado_em DATETIME NOT NULL,
  UNIQUE KEY uq_beneficio_chave (chave),
  KEY ix_beneficio_raiz (raiz, presente),
  KEY ix_beneficio_cnpj (cnpj),
  KEY ix_beneficio_nome (nome_chave(120)),
  KEY ix_beneficio_processo (processo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS beneficio_cppde (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  chave CHAR(40) NOT NULL COMMENT 'sha1 da planilha e de todas as células da linha, para a carga ser idempotente',
  planilha VARCHAR(80) NOT NULL COMMENT 'nome da aba da planilha da CODIN',
  linha INT UNSIGNED NOT NULL COMMENT 'número da linha na planilha, para conferir na fonte',
  processo VARCHAR(80) NOT NULL DEFAULT '',
  empresa VARCHAR(300) NOT NULL,
  empresa_chave VARCHAR(300) NOT NULL,
  cnpj CHAR(14) DEFAULT NULL COMMENT 'CNPJ do estabelecimento, quando a ligação é unívoca',
  raiz CHAR(8) DEFAULT NULL,
  cnpj_origem VARCHAR(20) DEFAULT NULL COMMENT 'processo (SEFAZ), nome (SEFAZ) ou nome (Receita); NULL = sem ligação',
  municipio VARCHAR(120) DEFAULT NULL,
  cnae VARCHAR(20) DEFAULT NULL,
  norma VARCHAR(120) NOT NULL COMMENT 'lei ou decreto do benefício, como na planilha',
  classificacao VARCHAR(500) DEFAULT NULL,
  data_protocolo DATE DEFAULT NULL,
  data_protocolo_texto VARCHAR(60) DEFAULT NULL,
  renuncia DECIMAL(16,2) DEFAULT NULL COMMENT 'renúncia hipotética em 5 anos, quando a fonte traz número',
  renuncia_texto VARCHAR(120) DEFAULT NULL COMMENT 'texto original, inclusive "não informado" ou "nula"',
  investimento DECIMAL(16,2) DEFAULT NULL,
  investimento_texto VARCHAR(120) DEFAULT NULL,
  empregos INT DEFAULT NULL,
  empregos_texto VARCHAR(60) DEFAULT NULL,
  clientes INT DEFAULT NULL,
  clientes_texto VARCHAR(60) DEFAULT NULL,
  area_armazenagem DECIMAL(14,2) DEFAULT NULL,
  area_armazenagem_texto VARCHAR(60) DEFAULT NULL,
  publicacao_texto VARCHAR(200) DEFAULT NULL,
  publicacao_mais_recente DATE DEFAULT NULL,
  resultado VARCHAR(100) NOT NULL DEFAULT '',
  presente TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = consta na última planilha; 0 = só nas anteriores',
  coletado_em DATETIME NOT NULL,
  atualizado_em DATETIME NOT NULL,
  UNIQUE KEY uq_cppde_chave (chave),
  KEY ix_cppde_raiz (raiz, presente),
  KEY ix_cppde_cnpj (cnpj),
  KEY ix_cppde_processo (processo),
  KEY ix_cppde_empresa (empresa_chave(120)),
  KEY ix_cppde_publicacao (publicacao_mais_recente)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
