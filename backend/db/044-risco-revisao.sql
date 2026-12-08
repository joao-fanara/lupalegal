-- Registro de falsos positivos por caso (pedido do usuário em 25/11/2026: "registrar todos os falsos positivos para
-- termos um olhar especial sobre eles e evitar ao máximo que cometamos injustiça"). Quem usa a área interna marca um
-- fator de uma empresa ou de um contrato como falso positivo, com motivo: o fator deixa de contar no score daquele alvo,
-- mas continua visível, riscado, com motivo, autor e data (Empresas::riscos e Empresas::riscosContratos).
-- O HISTÓRICO NUNCA É APAGADO: desfazer só preenche `revogado`, e a linha fica para sempre. Marcar de novo cria outra linha.
-- alvo 'empresa': chave = raiz do CNPJ (8 dígitos). Alvo 'contrato': chave = entidade|identidade do contrato do Diário,
-- a mesma de Contratacoes::agruparContratos (processo normalizado|tipo|número, ou ato:ID:ORDEM), cortada a 191.
-- Autor = o usuário que o servidor autenticou, nunca um campo do formulário.
CREATE TABLE IF NOT EXISTS risco_revisao (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  alvo VARCHAR(10) NOT NULL COMMENT 'empresa ou contrato',
  chave VARCHAR(191) NOT NULL COMMENT 'empresa: raiz do CNPJ; contrato: chave estável do agrupamento',
  fator VARCHAR(40) NOT NULL COMMENT 'chave de Empresas::PESOS (empresa) ou PESOS_CONTRATO (contrato)',
  motivo VARCHAR(1000) NOT NULL,
  autor VARCHAR(100) NOT NULL,
  criado DATETIME NOT NULL,
  revogado DATETIME DEFAULT NULL,
  revogado_por VARCHAR(100) DEFAULT NULL,
  motivo_revogacao VARCHAR(1000) DEFAULT NULL,
  KEY risco_revisao_alvo (alvo, chave),
  KEY risco_revisao_fator (fator)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
