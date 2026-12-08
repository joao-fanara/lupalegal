-- Fluxo "em dúvida" e consulta à IA sobre o registro de falsos positivos (migração 044). Regra que orienta tudo: a IA ajuda,
-- não decide; a decisão é do analista, com nome e motivo.
-- `decisao`: 'falso_positivo' (o fator deixa de contar no score, como na 044) ou 'duvida' (o fator CONTINUA no score:
-- dúvida não absolve; só marca o caso para decidir depois). A dúvida se encerra revogando a linha (Empresas::decidirDuvida);
-- se a decisão for falso positivo, nasce outra linha 'falso_positivo' que leva o parecer junto. Nada é apagado.
-- `parecer_*`: o parecer que o analista colou de uma ferramenta de IA, escrito POR ELE, nunca por chamada automática do portal.
-- O texto enviado à IA não tem nome de pessoa nem CPF (Empresas::pacoteIa); o parecer volta como texto livre e é só exibido, escapado.
ALTER TABLE risco_revisao
  ADD COLUMN decisao VARCHAR(20) NOT NULL DEFAULT 'falso_positivo' COMMENT 'falso_positivo ou duvida' AFTER fator,
  ADD COLUMN parecer_ia TEXT NULL COMMENT 'parecer da IA colado pelo analista (até 20.000 caracteres)',
  ADD COLUMN parecer_ferramenta VARCHAR(100) NULL COMMENT 'ferramenta de IA que deu o parecer',
  ADD COLUMN parecer_em DATETIME NULL,
  ADD COLUMN parecer_por VARCHAR(100) NULL COMMENT 'o usuário autenticado que guardou o parecer';
