-- Especialização econômica do Diagnóstico do Mapa, quando identificável na ementa.
-- O setor não determina inclusão no radar; a regra também exige vínculo concreto com CT&I.
ALTER TABLE radar_projeto
  ADD COLUMN setor_secti VARCHAR(32) DEFAULT NULL;
