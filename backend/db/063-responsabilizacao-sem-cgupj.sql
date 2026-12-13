-- 063: tira da responsabilizacao_pj as linhas do CGU-PJ (fonte 'cgu_pj'), gravadas pela carga da 062.
-- Motivo (conferido em producao em 09/12/2026): no CGUPJ.csv a coluna Entidade e o ORGAO PUBLICO que conduz o processo
-- (Ministerio da Fazenda, Correios, Banco do Brasil, universidades), nao a empresa investigada; o arquivo nao identifica a empresa.
-- A carga casou 927 linhas com 12 raizes, todas de orgaos publicos: a fonte nao serve como rotulo de fraude.
-- O valor 'cgu_pj' do ENUM da 062 fica sem uso (nao se altera o ENUM de uma migracao ja aplicada).
DELETE FROM responsabilizacao_pj WHERE fonte = 'cgu_pj';
