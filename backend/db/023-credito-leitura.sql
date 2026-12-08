-- Como cada linha do anexo foi lida: 'texto' (do texto do PDF), 'ocr' (de figura embutida na página, por OCR) ou 'ocr_corrigida' (OCR com um dígito
-- trocado por outro parecido porque só essa troca fechava o total impresso). OCR nunca aprova sozinho: o anexo só vale se a soma bater, ao centavo,
-- com o total que ele imprime em texto. Ver `tools/doerj_creditos_ocr.py`.
ALTER TABLE credito_linha ADD COLUMN leitura ENUM('texto','ocr','ocr_corrigida') NOT NULL DEFAULT 'texto' AFTER valor;
