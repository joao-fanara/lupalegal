-- Licitações da ALERJ (RF-ALI-1, 18/12/2026): editais publicados no portal de transparência da Assembleia (Sistema de Controle de
-- Licitações, SCL). Carregada por tools/doerj_alerj_licitacoes.py (cron diário). Leitura pura em /painel/alerj-licitacoes: a página não traz
-- vencedor nem CNPJ, então não há ligação com as empresas, com o score, com fator ou com padrão.
CREATE TABLE IF NOT EXISTS alerj_licitacao (
  id_scl INT UNSIGNED NOT NULL PRIMARY KEY COMMENT 'id do cartão no SCL (licitacao-<id>)',
  modalidade CHAR(1) NOT NULL COMMENT 'letra que a ALERJ mostra; o nome é inferido',
  situacao VARCHAR(40) NOT NULL,
  titulo VARCHAR(120) NOT NULL,
  processo VARCHAR(40) DEFAULT NULL,
  sessao DATETIME DEFAULT NULL COMMENT 'o "Data:" do cartão',
  objeto TEXT,
  valor_estimado DECIMAL(16,2) DEFAULT NULL,
  documentos TEXT COMMENT 'JSON: [{"arquivo": <n>, "nome": "..."}], na ordem da página',
  visto_primeiro DATE NOT NULL,
  visto_ultimo DATE NOT NULL COMMENT 'a página só mostra as 20 primeiras de cada modalidade',
  KEY ix_alerj_licitacao_sessao (sessao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
