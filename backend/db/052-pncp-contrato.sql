-- Contratos publicados pelo Estado do RJ (CNPJ 42498600000171) no PNCP, Lei 14.133, art. 94: o contrato só tem eficácia depois da
-- divulgação, em até 10 dias úteis (contratação direta) ou 20 (licitação) da assinatura. Coletor: tools/doerj_pncp_contratos.py.
-- INDICADOR DO ÓRGÃO, fora do score (a obrigação de publicar é do órgão, não da empresa). Dado público de órgão e pessoa jurídica:
-- fornecedor de 11 dígitos (pessoa física) NÃO é gravado, nem o CPF nem o nome (LGPD): fornecedor_ni e fornecedor_nome ficam nulos.
CREATE TABLE IF NOT EXISTS pncp_contrato (
  numero_controle VARCHAR(60) NOT NULL PRIMARY KEY COMMENT 'numeroControlePNCP (CNPJ-2-sequencial/ano)',
  compra_controle VARCHAR(60) DEFAULT NULL COMMENT 'numeroControlePncpCompra',
  tipo VARCHAR(80) DEFAULT NULL COMMENT 'tipoContrato.nome: Contrato (termo inicial), Empenho, Termo de Adesão...',
  processo VARCHAR(120) DEFAULT NULL,
  processo_digitos VARCHAR(60) DEFAULT NULL COMMENT 'só os dígitos (até 40, como siga_contrato), para cruzar com o Diário',
  unidade_codigo VARCHAR(20) DEFAULT NULL,
  unidade_nome VARCHAR(200) DEFAULT NULL,
  fornecedor_ni VARCHAR(14) DEFAULT NULL COMMENT 'CNPJ; nulo se pessoa física',
  fornecedor_nome VARCHAR(200) DEFAULT NULL COMMENT 'nulo se pessoa física',
  objeto TEXT DEFAULT NULL,
  valor_inicial DECIMAL(16,2) DEFAULT NULL,
  assinatura DATE DEFAULT NULL,
  publicacao DATETIME DEFAULT NULL,
  vigencia_inicio DATE DEFAULT NULL,
  vigencia_fim DATE DEFAULT NULL,
  retificacao INT DEFAULT NULL,
  coletado DATETIME NOT NULL,
  KEY ix_pncpc_processo (processo_digitos),
  KEY ix_pncpc_unidade (unidade_nome(100), assinatura)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
