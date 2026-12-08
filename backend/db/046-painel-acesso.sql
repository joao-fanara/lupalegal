-- Painel de monitoramento por link pessoal (/painel/). Cada pessoa convidada recebe um link com token aleatório de 256 bits.
-- O TOKEN NUNCA É GRAVADO: só o sha256 (token_hash). Quem lê o banco não consegue montar o link.
-- O link vale até `expira` (24, 48 ou 72 h) e pode ser revogado na hora (`revogado`); o painel relê esta linha a cada pedido.
-- `painel_acesso_log`: uma linha por página vista (no máximo 1 por minuto por acesso e caminho). O IP é guardado truncado
-- (IPv4 com o último octeto zerado, IPv6 só o /48), o caminho nunca leva o token.
CREATE TABLE IF NOT EXISTS painel_acesso (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  instituicao VARCHAR(160) NOT NULL,
  token_hash CHAR(64) NOT NULL COMMENT 'sha256 do token; o token não é gravado',
  criado DATETIME NOT NULL,
  criado_por VARCHAR(100) DEFAULT NULL COMMENT 'usuário autenticado da área interna',
  expira DATETIME NOT NULL,
  revogado DATETIME DEFAULT NULL,
  revogado_por VARCHAR(100) DEFAULT NULL,
  primeiro_acesso DATETIME DEFAULT NULL,
  ultimo_acesso DATETIME DEFAULT NULL,
  UNIQUE KEY painel_acesso_hash (token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS painel_acesso_log (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  acesso_id INT UNSIGNED NOT NULL,
  quando DATETIME NOT NULL,
  caminho VARCHAR(255) NOT NULL,
  ip VARCHAR(45) DEFAULT NULL COMMENT 'truncado: IPv4 /24, IPv6 /48',
  agente VARCHAR(160) DEFAULT NULL,
  KEY painel_log_acesso (acesso_id, caminho, quando),
  CONSTRAINT painel_log_acesso_fk FOREIGN KEY (acesso_id) REFERENCES painel_acesso (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
