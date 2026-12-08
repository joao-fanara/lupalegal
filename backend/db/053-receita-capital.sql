-- Capital social declarado de cada contratada, da base aberta da Receita (Empresas.zip, coluna 5; tools/receita_vinculos.py lê,
-- tools/doerj_vinculos.py grava, junto do resto de empresa_receita).
-- Serve à ficha da empresa (painel e área interna) como CONTEXTO, fora do score: capital social, porte declarado e a razão entre o
-- valor contratado no SIGA e o capital (docs/indicios/fontes.md, "Capital e porte"). NULL: arquivo de carga antigo, sem a chave.
ALTER TABLE empresa_receita
  ADD COLUMN capital_social DECIMAL(16,2) NULL COMMENT 'capital social declarado na Receita (Empresas.zip, coluna 5), R$';
