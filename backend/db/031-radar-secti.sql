-- Contexto para leitura da SECTI-RJ: subtema, setor, perfil e motivo curto.
ALTER TABLE radar_projeto
  ADD COLUMN subtema VARCHAR(32) DEFAULT NULL,
  ADD COLUMN perfil VARCHAR(12) DEFAULT NULL,
  ADD COLUMN perfil_motivo VARCHAR(300) DEFAULT NULL;
