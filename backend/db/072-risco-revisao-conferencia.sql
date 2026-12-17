-- Precisão por fator (RF-CGE-4, a partir da seção 5.3 do artigo da CGE-RJ). Até a 045 a revisão só guardava a marcação negativa
-- (falso positivo) e a dúvida; sem os acertos não havia denominador. Agora `decisao` ganha dois valores: 'confirmado' (conferido nos
-- documentos, o fator se sustenta) e 'inconclusivo' (conferido, mas falta documento para decidir; não conta contra a regra). Os dois
-- MANTÊM o fator no score: só 'falso_positivo' o tira (Empresas::descartar). Substituir uma marcação revoga a anterior; nada é apagado.
-- `regra_versao`: a versão das regras vigente na gravação (Empresas::VERSAO_REGRAS); NULL = linha anterior a esta migração.
-- `amostra`: o identificador da amostra de onde veio a conferência (Empresas::amostraConferencia); NULL = marcação avulsa. A precisão
-- estimada só vale para as linhas de amostra. Nenhuma linha antiga é alterada.
ALTER TABLE risco_revisao
  ADD COLUMN regra_versao VARCHAR(40) NULL COMMENT 'versão das regras na gravação (NULL = anterior ao registro de versão)' AFTER decisao,
  ADD COLUMN amostra VARCHAR(60) NULL COMMENT 'identificador da amostra da conferência (NULL = marcação avulsa)' AFTER regra_versao,
  MODIFY COLUMN decisao VARCHAR(20) NOT NULL DEFAULT 'falso_positivo' COMMENT 'falso_positivo, duvida, confirmado ou inconclusivo';
