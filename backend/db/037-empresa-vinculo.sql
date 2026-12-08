-- Cadastro na Receita e vínculos entre contratadas (fase 5 do plano de empresas; DP-22, decidida em 24/11/2026).
-- Calculado localmente por tools/receita_vinculos.py e gravado por tools/doerj_vinculos.py, que substitui tudo
-- numa transação a cada edição da base da Receita.
--
-- Tudo pela raiz do CNPJ (8 dígitos): matriz e filiais são a mesma empresa. Só pessoa jurídica: o tipo do
-- vínculo, nunca o nome do sócio, o CPF, o endereço, o telefone ou o e-mail. A página diz "vínculo detectado",
-- indício para verificação, não prova de irregularidade.
CREATE TABLE IF NOT EXISTS empresa_receita (
  raiz CHAR(8) NOT NULL PRIMARY KEY,
  abertura DATE DEFAULT NULL COMMENT 'início da atividade da matriz',
  situacao VARCHAR(20) DEFAULT NULL COMMENT 'situação cadastral da matriz',
  uf CHAR(2) DEFAULT NULL,
  razao_social VARCHAR(300) DEFAULT NULL COMMENT 'de hoje; diferente do nome no Diário indica troca de nome com o mesmo CNPJ',
  cnae CHAR(7) DEFAULT NULL COMMENT 'CNAE principal da matriz',
  data_situacao DATE DEFAULT NULL COMMENT 'desde quando vale a situação (ex.: data da baixa)',
  edicao VARCHAR(10) NOT NULL COMMENT 'edição da base da Receita, AAAA-MM'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS empresa_vinculo (
  raiz_a CHAR(8) NOT NULL COMMENT 'a menor das duas raízes',
  raiz_b CHAR(8) NOT NULL,
  tipo VARCHAR(12) NOT NULL COMMENT 'socio, sociedade, endereco, telefone, email',
  edicao VARCHAR(10) NOT NULL,
  PRIMARY KEY (raiz_a, raiz_b, tipo),
  KEY ix_vinculo_b (raiz_b)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- O que explica cada vínculo, SÓ PARA A ÁREA RESTRITA (/interno/?p=empresas): nome do sócio, CPF mascarado como a
-- Receita publica e qualificação em cada empresa, ou o endereço, telefone ou e-mail em comum. Nenhuma página
-- pública lê esta tabela (decisão do usuário de 24/11/2026).
CREATE TABLE IF NOT EXISTS empresa_vinculo_detalhe (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  raiz_a CHAR(8) NOT NULL,
  raiz_b CHAR(8) NOT NULL,
  tipo VARCHAR(12) NOT NULL,
  detalhe VARCHAR(500) NOT NULL,
  KEY ix_detalhe_par (raiz_a, raiz_b)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
