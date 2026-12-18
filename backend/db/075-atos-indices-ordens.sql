-- Índices das ordens Espécie, Órgão e Status da busca (17/12/2026, RNF-14). Sem eles, a lista sem filtro nessas ordens ordenava os
-- ~900 mil atos em arquivo temporário, que enchia o disco do MySQL da hospedagem. A espécie é COALESCE(tipo, rotulo) (o tipo é nulo
-- nas matérias sem número, migração 002): vira coluna gerada VIRTUAL, que não ocupa espaço na linha, para poder ter índice.
-- Os índices novos começam pelas colunas de ix_tipo e ix_status, que ficam redundantes e saem. Ver Acervo::ORDENS.
ALTER TABLE atos ADD COLUMN especie VARCHAR(80) AS (COALESCE(tipo, rotulo)) VIRTUAL, ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE atos
  ADD INDEX ix_especie (especie, numero, data_pub),
  ADD INDEX ix_orgao_data (orgao, data_pub),
  ADD INDEX ix_status_data (status, data_pub),
  DROP INDEX ix_tipo,
  DROP INDEX ix_status,
  ALGORITHM=INPLACE, LOCK=NONE;
