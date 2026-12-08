-- Algumas Câmaras não publicam a data de apresentação (ex.: Nova Iguaçu): NULL em vez de uma data inventada.
ALTER TABLE radar_projeto MODIFY data_apresentacao DATE DEFAULT NULL;
