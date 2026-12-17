-- Padrão vigente x encerrado (RF-MET-5; app/Leitura.php, Leitura::padraoAte). `padrao_desde` é a primeira vez em que 3 famílias convergiram; `padrao_ate` é a última
-- data em que ainda valiam 3 ou mais, e fica NULL quando o padrão vale hoje (vigente). Preenchido pela execução diária (sobrescreve sempre com o valor do dia) e pela reconstrução.
ALTER TABLE caso_historico
  ADD COLUMN padrao_ate DATE NULL COMMENT 'NULL = padrão vigente hoje; senão a última data com 3 ou mais famílias valendo (padrão encerrado)' AFTER padrao_desde;
