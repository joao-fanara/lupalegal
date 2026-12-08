-- Partido do autor (sigla vigente na data de apresentação), lido da filiação do SAPL.
ALTER TABLE radar_projeto_autor ADD COLUMN partido VARCHAR(30) DEFAULT NULL;
