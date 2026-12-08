-- A entidade de cada cargo nomeado ou exonerado numa matéria, pela hierarquia.
-- Carregar com tools/doerj_entidade_cargo.py.
--
-- `atos.entidade_sistema` guarda uma entidade só por matéria, e uma lista do
-- Governador ou da Casa Civil nomeia gente de várias pastas: em 2026 a nomeação
-- e a exoneração da secretária de CT&I ficaram "faetec" e "cecierj" e sumiam do
-- filtro "SECTI". Aqui cada matéria tem uma linha por entidade dos cargos que
-- ela decide. O órgão do cargo vem de `_orgao_do_cargo()` (tools/doerj_pessoal.py):
-- ente vinculado vale mais que a secretaria que o supervisiona.
--
-- Sem nome de pessoa, cargo ou trecho: só matéria, entidade e quantas decisões.
-- A página pública usa isto para filtrar; quem foi nomeado continua no texto da
-- matéria, que já é público.
CREATE TABLE IF NOT EXISTS ato_entidade_cargo (
  ato_id   VARCHAR(191) NOT NULL,
  entidade VARCHAR(20)  NOT NULL COMMENT 'chave de Acervo::ENTIDADES; subsecretarias contam como secti',
  decisoes SMALLINT UNSIGNED NOT NULL COMMENT 'decisões da matéria com cargo dessa entidade',
  PRIMARY KEY (ato_id, entidade),
  KEY ix_entidade_cargo (entidade),
  CONSTRAINT fk_entidade_cargo_ato FOREIGN KEY (ato_id) REFERENCES atos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
