-- Boletim diário dos contratos SIGA novos (RF-CGE-5, 17/12/2026). Só regras fixas, sem IA e sem e-mail.
--
-- A carga do SIGA (tools/doerj_siga.py) apaga e regrava siga_contrato inteira todo dia, então "novo" não pode sair da data de
-- contratação: sai da primeira carga em que o código apareceu. `siga_contrato_visto` guarda isso. primeira_carga NULL = o contrato
-- já existia quando o boletim começou (a primeira carga só semeia a tabela) e nunca é listado como novo. `reapareceu_em` marca o
-- contrato que sumiu de uma carga e voltou: reaparição não é fato novo e fica separada.
CREATE TABLE IF NOT EXISTS siga_contrato_visto (
  codigo INT UNSIGNED NOT NULL PRIMARY KEY COMMENT 'siga_contrato.codigo',
  primeira_carga DATE DEFAULT NULL COMMENT 'dia da primeira carga em que apareceu; NULL = já existia quando o boletim começou',
  ultima_carga DATE NOT NULL COMMENT 'dia da última carga em que apareceu',
  reapareceu_em DATE DEFAULT NULL COMMENT 'dia em que voltou depois de faltar em uma carga',
  KEY ix_visto_primeira (primeira_carga),
  KEY ix_visto_reapareceu (reapareceu_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Um boletim por dia de carga (tools/boletim_siga.php, app/Boletim.php). `dados` é o resultado de Boletim::avaliar em JSON; `regras`
-- é a versão das regras que o produziram (Boletim::REGRAS). REPLACE só depois de tudo calculado: falha não apaga o anterior.
CREATE TABLE IF NOT EXISTS siga_boletim (
  dia DATE NOT NULL PRIMARY KEY,
  gerado_em DATETIME NOT NULL,
  regras VARCHAR(40) NOT NULL,
  dados MEDIUMTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
