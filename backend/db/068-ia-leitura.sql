-- IA redatora e contraditora do método de leitura de casos (RF-MET-7, AD-MET-2; tools/leitura_ia.py, app/Leitura.php).
-- Uma linha por fornecedor e papel. `assinatura` é o sha1 dos achados enviados ao modelo: se os achados mudam, a assinatura muda e o
-- painel deixa de mostrar o texto (desatualizado) até o cron gerar de novo. `conteudo` guarda só o que passou nas travas
-- (frases com citação, número conferido e vocabulário limpo; explicações com achado existente); `descartados` conta o que a trava barrou.
-- status: ok, recusa (o modelo recusou), erro_modelo (falha da API ou resposta fora do esquema; o cron tenta de novo) ou travado
-- (a redatora ficou com menos da metade das frases: o resumo não é publicado).
CREATE TABLE IF NOT EXISTS ia_leitura (
  raiz CHAR(8) NOT NULL,
  papel VARCHAR(12) NOT NULL COMMENT 'redatora ou contraditora',
  versao_regras CHAR(12) NOT NULL,
  assinatura CHAR(40) NOT NULL,
  modelo VARCHAR(40) NOT NULL,
  versao_prompt VARCHAR(12) NOT NULL,
  gerado DATETIME NOT NULL,
  status VARCHAR(16) NOT NULL,
  conteudo JSON NULL,
  descartados INT NOT NULL DEFAULT 0,
  tokens_in INT NOT NULL DEFAULT 0,
  tokens_out INT NOT NULL DEFAULT 0,
  PRIMARY KEY (raiz, papel),
  KEY ix_ia_gerado (gerado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
