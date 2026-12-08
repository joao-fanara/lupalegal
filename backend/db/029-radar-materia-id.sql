-- Ids de sistemas externos podem passar de 32 bits (ex.: idProjeto de 11 dígitos do Domino do Rio).
ALTER TABLE radar_projeto MODIFY materia_id BIGINT UNSIGNED NOT NULL;
