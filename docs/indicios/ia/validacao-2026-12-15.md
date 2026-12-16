# Validação da IA redatora e contraditora (RF-MET-7), 15/12/2026

Script: `validacao-2026-12-15.py` (os prompts e as travas usados). Rodou no servidor, com a chave fora do git, sobre os achados de
produção de 10 casos: 4 conhecidos (Empresa A, Empresa B, Empresa C, Empresa D) e 6 padrões sem apuração conhecida (Empresa J,
Construtora Zyndomar, Empresa L, Empresa M, Empresa N, Empresa O). Nada foi gravado no banco.

Modelo `claude-opus-5-5`, esforço `medium`, saída estruturada (JSON schema). Uso: 43.334 tokens de entrada e 28.903 de saída, cerca de
US$ 0,75 nos 10 casos (US$ 0,075 por caso, duas chamadas).

## Resultado das travas automáticas

| Papel | Itens | Descartados pelas travas | Publicados |
|---|---|---|---|
| Redatora | 55 frases | 0 | 10 de 10 resumos |
| Contraditora | 45 explicações | 0 | 45 |

Travas: citação de achado válido por frase; todo número da frase presente no texto dos achados citados; vocabulário proibido;
resumo descartado se sobrar menos da metade das frases.

## Revisão humana (sessão principal, 15/12/2026)

- Tom adequado: afirma fato e raridade, admite explicação legítima ("o valor indica porte, não indício"; "pode ser coincidência").
- Contraditora cita a Lei 14.133 corretamente nos casos conferidos (art. 79 credenciamento; art. 74, II, artista por empresário
  exclusivo; art. 23, §§ 1º e 4º, pesquisa de preço; art. 96, garantia). Hipóteses úteis, por exemplo credenciamento com tabela de
  preço fixada pelo órgão para o preço igual entre Empresa M e Empresa O.
- Ajuste 1: na Empresa C a redatora citou uma anotação (sócio que entrou a 15 dias de um contrato) sem dizer que, sozinha, não é
  indício. Regra nova no prompt: achado de grau anotação só pode ser citado com essa ressalva.
- Ajuste 2: afirmação sem número não é conferida pelas travas (ex.: "sede fora do RJ", que estava certa, vinda do reforço do achado).
  Por isso o relatório semanal traz uma amostra de resumos para revisão humana registrada.

Decisão: ligar no cron, Opus 5.5, esforço médio, com o ajuste 1, teto de chamadas por execução e a amostra de revisão no relatório.
