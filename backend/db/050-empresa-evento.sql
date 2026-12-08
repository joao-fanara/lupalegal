-- Linha do tempo societária e cadastral de cada contratada, comparando edições mensais da base aberta da Receita
-- (tools/receita_linha_tempo.py gera o CSV; tools/doerj_linha_tempo.py grava, pela entrada padrão, e substitui tudo).
-- tipo: abertura, situacao, socio_entrada, socio_saida, sede, natureza, razao.
-- data_min só existe em socio_saida: a última edição em que o sócio ainda apareceu (a saída foi entre data_min e data).
--
-- pessoa, cpf_mascarado e qualificacao são DADO PESSOAL (sócio e administrador, CPF no formato mascarado da Receita):
-- só a área interna e o painel autenticado leem. Nenhuma página pública lê estas três colunas; a ficha pública mostra
-- só "mudança no quadro societário detectada", sem nome. CPF completo nunca é gravado.
CREATE TABLE IF NOT EXISTS empresa_evento (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  raiz          CHAR(8)      NOT NULL,
  tipo          VARCHAR(16)  NOT NULL COMMENT 'abertura, situacao, socio_entrada, socio_saida, sede, natureza, razao',
  data          DATE         NULL,
  data_min      DATE         NULL COMMENT 'saída de sócio: última edição em que ainda apareceu',
  edicao        VARCHAR(10)  NOT NULL COMMENT 'AAAA-MM da edição da Receita em que o evento foi visto',
  pessoa        VARCHAR(255) NULL COMMENT 'DADO PESSOAL: só área interna e painel',
  cpf_mascarado VARCHAR(20)  NULL COMMENT 'DADO PESSOAL: formato mascarado da Receita, só área interna e painel',
  qualificacao  VARCHAR(120) NULL COMMENT 'DADO PESSOAL: só área interna e painel',
  de            VARCHAR(300) NULL,
  para          VARCHAR(300) NULL,
  PRIMARY KEY (id),
  KEY ix_evento_raiz_data (raiz, data)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
