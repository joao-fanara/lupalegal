-- Cobertura da coleta do TCE-RJ (RF-TCE-4, complemento): separa a última TENTATIVA (consultado_em, inclusive com erro) da última consulta VÁLIDA
-- (ok ou parcial), guarda quantos documentos a raiz tinha antes e depois dela (para ver queda brusca) e quantos documentos foram descartados.
ALTER TABLE tcerj_consulta
  ADD COLUMN ultima_ok_em DATETIME NULL COMMENT 'última consulta ok ou parcial; o erro não mexe',
  ADD COLUMN documentos INT UNSIGNED NULL COMMENT 'documentos da raiz em tcerj_voto depois da última consulta ok ou parcial',
  ADD COLUMN documentos_antes INT UNSIGNED NULL COMMENT 'documentos da raiz em tcerj_voto antes da última consulta ok ou parcial',
  ADD COLUMN descartados_formato INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'última consulta ok ou parcial: votos e acórdãos sem GUID válido ou sem número, dígito ou ano do processo',
  ADD COLUMN descartados_sem_cnpj INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'última consulta ok ou parcial: votos e acórdãos cujo recorte não cita a raiz como CNPJ formatado';

ALTER TABLE tcerj_voto
  ADD COLUMN versao_classificador VARCHAR(20) NULL COMMENT 'versão de classificar() que deu a medida (data); NULL nas linhas anteriores à migração 056, de versão desconhecida';

-- Retroativo: as consultas ok existentes viram "última válida" e a contagem de documentos é a atual. documentos_antes fica NULL (não se sabe).
UPDATE tcerj_consulta SET ultima_ok_em = consultado_em WHERE status = 'ok';
UPDATE tcerj_consulta c SET c.documentos = (SELECT COUNT(*) FROM tcerj_voto v WHERE v.raiz = c.raiz) WHERE c.status = 'ok';
