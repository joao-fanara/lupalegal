-- Histórico da leitura por órgão (RF-ORG-5, AD-ORG-1; app/Leitura.php, tools/leitura_casos.php). Como o caso_historico, mas a unidade é a sigla do SIGA
-- (SUBSTRING_INDEX(unidade, ' - ', 1)): grau (padrao, pista, anotacao, nenhum; fora_do_universo quando a unidade já esteve no universo e saiu), famílias com pista,
-- data em que virou padrão (o primeiro fim de trimestre desde 2021 em que 3 famílias tinham pista; depois, o dia da execução diária) e, por família, a primeira data
-- com pista (`familias_desde`, JSON família => data) para o relatório semanal dizer quem ganhou família. `cortes` guarda os cortes dos 10% medidos na última execução
-- e o tamanho do universo; `versao_regras` é o hash do código de leitura, do catálogo e do score. `reconstruido` = 1 quando a linha veio da reconstrução trimestral.
CREATE TABLE IF NOT EXISTS orgao_historico (
  sigla VARCHAR(60) NOT NULL PRIMARY KEY,
  nome VARCHAR(200) NULL,
  grau VARCHAR(20) NOT NULL,
  familias VARCHAR(120) NOT NULL DEFAULT '',
  padrao_desde DATE NULL,
  familias_desde JSON NULL,
  primeira DATE NOT NULL,
  ultima DATE NOT NULL,
  reconstruido TINYINT(1) NOT NULL DEFAULT 0,
  versao_regras CHAR(12) NOT NULL,
  cortes JSON NULL,
  KEY ix_orgao_grau (grau, padrao_desde)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
