-- CNPJ achado pela razão social na base aberta da Receita (fase 4). Fica à parte de `contratacao_empresa`
-- porque a carga diária apaga e regrava a janela recente; a página junta as duas pelo `nome_normalizado`
-- (cnpj efetivo = o do texto, senão o desta tabela). Carregar com tools/doerj_cnpj_razao.py.
-- Só pessoa jurídica: nenhum sócio, nenhum CPF.
CREATE TABLE IF NOT EXISTS empresa_cnpj_razao (
  nome_normalizado VARCHAR(300) NOT NULL PRIMARY KEY,
  cnpj CHAR(14) DEFAULT NULL COMMENT 'NULL = sem correspondência única, à espera de conferência',
  razao_receita VARCHAR(300) DEFAULT NULL,
  situacao VARCHAR(20) DEFAULT NULL,
  uf CHAR(2) DEFAULT NULL,
  criterio VARCHAR(30) NOT NULL COMMENT 'única, única ativa, ambígua, sem correspondência, sem matriz',
  candidatos SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  origem VARCHAR(10) NOT NULL DEFAULT 'razao' COMMENT 'razao, aproximada (nome limpo ou mesmas palavras; pede conferência) ou manual (vence as automáticas)',
  edicao VARCHAR(10) NOT NULL COMMENT 'edição da base da Receita, AAAA-MM',
  KEY ix_empresa_cnpj_razao (cnpj)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
