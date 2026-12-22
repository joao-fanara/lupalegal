-- Índice de contratacao_instrumento por (tipo, numero) (18/12/2026). Empresas::instrumentosDoContrato() filtra por tipo e número e,
-- sem índice, lia as ~122 mil linhas (type=ALL, 1,4 a 1,7 s por ficha de contrato). tipo VARCHAR(20) e numero VARCHAR(60) cabem inteiros.
ALTER TABLE contratacao_instrumento ADD INDEX ix_contratacao_tipo_numero (tipo, numero), ALGORITHM=INPLACE, LOCK=NONE;
