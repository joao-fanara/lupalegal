-- Índice da ordem padrão da busca (17/12/2026): data de publicação, número e id (o id vem junto, é a chave primária).
-- Sem ele, toda página depois da primeira ordenava os ~900 mil atos em arquivo temporário, e o disco temporário do MySQL da
-- hospedagem enchia ("Error writing file '/var/mysqltmp/...' (Errcode: 28 - No space left on device)"). Ver Acervo::ordem.
ALTER TABLE atos ADD INDEX ix_data_numero (data_pub, numero), ALGORITHM=INPLACE, LOCK=NONE;
