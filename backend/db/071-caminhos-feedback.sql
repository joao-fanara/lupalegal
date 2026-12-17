-- Retorno estruturado dos caminhos de verificação de benefícios fiscais.
--
-- A resposta é uma escolha fechada (ajudou, não se aplica, já sabia), sem texto livre e sem CPF. O acesso é o
-- identificador do link do painel que enviou o retorno; a chave é a raiz da empresa, a chave do contrato ou o
-- identificador da trilha. A chave única evita contar duas vezes o mesmo retorno do mesmo acesso; respostas
-- diferentes para o mesmo caminho continuam sendo retornos distintos.
CREATE TABLE IF NOT EXISTS caminho_feedback (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  caminho VARCHAR(20) NOT NULL,
  alvo VARCHAR(20) NOT NULL,
  chave VARCHAR(120) NOT NULL DEFAULT '',
  resposta VARCHAR(20) NOT NULL,
  acesso_id INT UNSIGNED NOT NULL,
  criado DATETIME NOT NULL,
  UNIQUE KEY uq_caminho_feedback (acesso_id, caminho, alvo, chave, resposta),
  KEY ix_caminho_feedback_caminho (caminho, criado),
  KEY ix_caminho_feedback_criado (criado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
