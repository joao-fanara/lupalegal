-- Sócios pessoa física das contratadas (base aberta da Receita), para o cruzamento com servidores e ex-servidores.
-- SÓ A ÁREA RESTRITA LÊ ESTA TABELA (/interno/?p=servidores; decisão do usuário de 25/11/2026: "tudo só na área
-- interna"). Nome e CPF mascarado como a Receita publica; nenhuma página pública consulta isto.
-- Gerada localmente por tools/receita_socios.py e gravada por tools/doerj_socios.py, que substitui tudo.
CREATE TABLE IF NOT EXISTS empresa_socio (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  raiz CHAR(8) NOT NULL,
  nome VARCHAR(255) NOT NULL,
  nome_normalizado VARCHAR(255) NOT NULL COMMENT 'minúsculas, sem acento nem pontuação: a chave do cruzamento com o pessoal',
  cpf_mascarado VARCHAR(20) DEFAULT NULL COMMENT 'como a Receita publica (6 dos 11 dígitos)',
  qualificacao VARCHAR(120) DEFAULT NULL,
  entrada DATE DEFAULT NULL COMMENT 'entrada na sociedade',
  edicao VARCHAR(10) NOT NULL,
  KEY ix_socio_raiz (raiz),
  KEY ix_socio_nome (nome_normalizado(120))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
