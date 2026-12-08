-- Quantos documentos de pessoa (CPF, RG, ID funcional, endereço de autuado) o
-- `tools/lgpd.py` tirou desta matéria antes de ela chegar aqui (DP-17).
--
-- É a trilha de auditoria da LGPD: se alguém perguntar quanto dado pessoal
-- passou pelo portal, a resposta sai de um SUM, e não de "sei lá". O número
-- vem da extração; o documento em si nunca entra no banco.
ALTER TABLE atos
  ADD COLUMN documentos_ocultados SMALLINT UNSIGNED NOT NULL DEFAULT 0;
