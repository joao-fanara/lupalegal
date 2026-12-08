-- Nível da proposta (estruturante | relacionado | fora), procedência da classificação e justificativa da revisão.
-- Os quadrantes passam aos eixos do Mapa de CT&I: dig, pes, ino, set (spec 2026-10-23-radar-estruturantes).
ALTER TABLE radar_projeto
  ADD COLUMN nivel VARCHAR(14) NOT NULL DEFAULT 'relacionado',
  ADD COLUMN classificacao VARCHAR(10) NOT NULL DEFAULT 'automatica',
  ADD COLUMN justificativa VARCHAR(300) DEFAULT NULL,
  ADD KEY ix_radar_nivel (nivel);
UPDATE radar_projeto SET quadrante = CASE quadrante WHEN 'ia' THEN 'dig' WHEN 'eco' THEN 'ino' WHEN 'cid' THEN 'set' WHEN 'bio' THEN 'set' ELSE quadrante END;
UPDATE radar_projeto SET nivel = 'fora' WHERE quadrante IS NULL;
