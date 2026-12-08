-- O CNPJ escrito no Diário nem sempre é o da empresa. Conferência de 25/11/2026: a Polícia Militar publicou o
-- próprio CNPJ depois do nome de várias contratadas (Clínica da Gávea, Pães do Léo...); a FUSPOM escreveu para a
-- Hospinova o CNPJ da Avante Brasil; a SEAP escreveu para a Strella o CNPJ da Verona. Agrupar por esse número
-- juntava empresas diferentes na mesma ficha.
--
-- tools/doerj_siga.py (cron diário) e tools/doerj_vinculos.py conferem o CNPJ do texto contra o titular na
-- Receita (empresa_receita) e os nomes do SIGA. Se o nome não bate com nenhum, o número sai de `cnpj` (a empresa
-- não é juntada a ele) e fica aqui, com o titular, para a ficha avisar: erro de publicação ou troca de nome.
ALTER TABLE contratacao_empresa
  ADD COLUMN cnpj_divergente CHAR(14) DEFAULT NULL COMMENT 'CNPJ publicado no Diário que na Receita é de outro titular',
  ADD COLUMN razao_do_cnpj VARCHAR(300) DEFAULT NULL COMMENT 'titular desse CNPJ na Receita (ou no SIGA)',
  ADD KEY ix_empresa_divergente (cnpj_divergente);
