-- Propostas e lances das licitações eletrônicas do SIGA, lidos da página de detalhe de cada licitação
-- (https://www.compras.rj.gov.br/EditaisLicitacoes/detalhar.action?idLic=N, sem login e sem CAPTCHA; o download dos anexos pede
-- reCAPTCHA e não é usado). Não há arquivo em massa. Coletor: tools/doerj_siga_lances.py. Medição que motivou a coleta:
-- docs/fluxos/18-medicoes.md, "Piloto dos lances do SIGA". Guarda só empresa e valor; nome de pregoeiro e de equipe de apoio da ata ficam fora.

-- Controle: uma linha por licitação já tentada. 'sem_dados' = página válida sem propostas (dispensa, formato antigo); 'falha' = página
-- inválida (200 com erro ou vazia), tentada de novo na próxima rodada. Falha nova não apaga o que já foi coletado.
CREATE TABLE IF NOT EXISTS siga_lance_coleta (
  id_lic INT UNSIGNED NOT NULL PRIMARY KEY COMMENT 'siga_licitacao.id',
  coletado_em DATETIME NOT NULL,
  situacao ENUM('ok','sem_dados','falha') NOT NULL,
  n_propostas INT UNSIGNED NOT NULL DEFAULT 0,
  n_lances INT UNSIGNED NOT NULL DEFAULT 0,
  status_licitacao VARCHAR(40) DEFAULT NULL COMMENT 'Status da licitação na página, no momento da coleta',
  KEY ix_siga_lance_coleta_situacao (situacao, coletado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Uma linha por proposta ou lance. ordem = posição na página (a ordem dos lances é a cronológica). As primeiras entradas da fase
-- 'lance' repetem a proposta de cada participante: "deu lance" = aparecer mais de uma vez na fase 'lance' do lote.
-- raiz: casamento exato do nome (normalizado) com os participantes da MESMA licitação; sem casamento (ou nome ambíguo) = NULL.
CREATE TABLE IF NOT EXISTS siga_lance (
  id_lic INT UNSIGNED NOT NULL,
  lote VARCHAR(20) NOT NULL COMMENT 'número do lote ou do item, como a página escreve',
  fase ENUM('proposta','lance') NOT NULL,
  ordem INT UNSIGNED NOT NULL,
  fornecedor VARCHAR(300) NOT NULL COMMENT 'nome como está na página',
  raiz CHAR(8) DEFAULT NULL,
  valor DECIMAL(18,2) NOT NULL,
  PRIMARY KEY (id_lic, lote, fase, ordem),
  KEY ix_siga_lance_raiz (raiz)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
