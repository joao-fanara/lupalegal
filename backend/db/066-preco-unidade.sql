-- Quantidade, unidade e valor lidos do despacho de dispensa ou inexigibilidade (RF-PU-1, AD-PU-1; tools/doerj_contratacoes.py, preco_unidade).
-- Os três juntos ou todos NULL: a extração prefere abster-se a errar. Preço por unidade = valor / quantidade, calculado no painel.
ALTER TABLE licitacao_publicacao
  ADD COLUMN quantidade INT UNSIGNED NULL COMMENT 'unidades compradas, lidas do despacho',
  ADD COLUMN unidade VARCHAR(20) NULL COMMENT 'vaga, inscricao, participante, aluno, licenca, assinatura, matricula, bolsa',
  ADD COLUMN valor DECIMAL(15,2) NULL COMMENT 'valor total do despacho (primeiro R$ da janela)';
-- RF-PU-5: o mesmo no extrato do contrato (objeto e VALOR), só compra de capacitação ou evento; a coluna `valor` (texto) não muda.
ALTER TABLE contratacao_instrumento
  ADD COLUMN quantidade INT UNSIGNED NULL COMMENT 'unidades compradas, lidas do objeto',
  ADD COLUMN unidade VARCHAR(20) NULL COMMENT 'vaga, inscricao, participante, aluno, matricula',
  ADD COLUMN valor_num DECIMAL(15,2) NULL COMMENT 'valor do extrato em número (campo VALOR)';
