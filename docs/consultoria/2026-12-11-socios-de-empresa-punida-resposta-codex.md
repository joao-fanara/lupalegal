# Segundo parecer (Codex): sócios de empresa punida

Data: 2026-12-11. Parecer do Codex sobre o dossiê `2026-12-11-socios-de-empresa-punida.md`, recebido depois do placebo de grupo. Triagem em `2026-12-11-socios-de-empresa-punida-triagem-codex.md`. Opinião externa: nenhuma regra nem peso muda sem decisão do usuário. Texto resumido por tema; as marcas [certeza], [provável] e [palpite] são do parecerista.

## Sumário

1. [palpite] Manter o fator com zero pontos e usá-lo na ficha interna (vínculo, datas, ato a conferir). Somar aos 30 pontos de possível sucessão pode contar o mesmo fato duas vezes.
2. [certeza] S4 aceita pessoa que entrou em B depois da punição, que saiu de B antes dela, ou que já saíra de A no corte. Sustenta ligação histórica, não "administrava B na conduta e decide em A hoje".
3. [certeza] Placebo já rodado: R2 2,51 no original, 2,52 (1,62–3,93) no G; placebo 1,05 (0,82–1,34). O tamanho de grupo explica pouco; atribuir a uma pessoa exigiria outra evidência.
4. [certeza] Escala absoluta, corte de 2024, entre fornecedores com grupo: R2 em 12 de 70 ligados a punida (17,1%) contra 39 de 790 (4,9%). 58 das 70 sinalizadas passaram a janela sem R2.
5. [certeza] O cadastro não basta para dizer "grave" ou "aplicável ao RJ": o código trata toda sanção federal como grave; o CNEP registra multa; o impedimento da Lei 14.133 alcança só o ente que o aplicou, a inidoneidade alcança todos (arts. 156 e 161; Lei 12.846, arts. 6º e 22).
6. [certeza] Os 23 positivos de R2 são ocorrências empresa × corte; janelas se sobrepõem. O número de decisões independentes está em aberto.

## Por regra

- **S1** [certeza] Nome normalizado + 6 dígitos do CPF sem taxa de erro medida. [palpite] Conferir primeiro quem liga muitas empresas e os vínculos que mudam a posição de A.
- **S2** [certeza] Universo = fornecedores recentes, não "aptas a contratar". Sem fim da sanção, `sancaoVigente` usa o status atual para decidir vigência passada. [palpite] Contar quantas exclusões dependem disso.
- **S3** [certeza] "Nenhuma B" mistura sem ligação e ligação invisível. [palpite] Registrar cobertura; separar sanção antiga, vigente e com efeito no RJ.
- **S4** [certeza] Entrada pode anteceder a primeira fonte; infração pode anteceder a decisão em anos. [palpite] Três estados por data relevante: confirmada, incompatível, desconhecida.
- **S5** [certeza] "Sucessora" usa a primeira sanção de B, que pode ser multa antiga. [palpite] Para burla, olhar a primeira disputa ou contratação de A durante a restrição de B.
- **S6** [certeza] R2 inclui advertência e multa; R5 mistura motivo, fundamento e fase de processo. [palpite] R2 prevê *registro de sanção*; em R5, contar investigação, decisão e fraude confirmada à parte.
- **S7** [certeza] Faltam setor, órgão e histórico da própria A; 12 comparações por corte (36 + 12 somadas); o menor efeito detectável não é teto.
- **S8** [palpite] Medir quantas empresas entram e saem do topo; se um dia tiver peso, usar o maior peso do mesmo par e fato, sem somar.

## Lacunas

Fonte disponível em cada corte (data do fato e da primeira observação); decisões independentes (ler o dispositivo: conduta própria, extensão ou indeterminado); incerteza por empresa e grupo (únicos, retirar cada grupo positivo); proteção da pessoa (LGPD arts. 6º, 7º e 18: finalidade, acesso nominal restrito, revisão do vínculo, sem agregado público que identifique caso raro); benefício para o analista (comparar filas com o mesmo orçamento de leitura).

## Respostas às perguntas da seção 8 do dossiê

1. Grupo ou herança: "associação após ajuste pelo tamanho do grupo"; próximo controle, o histórico da própria A, depois órgão e setor.
2. Sobreposição: sim, com a data certa para a pergunta; adquirente posterior marcado à parte.
3. 2024: reconstruir 2024 só com a foto atual e só com edições até o corte; cruzar com os 12 positivos e com o órgão sancionador.
4. Variante confirmatória: sócio de outra punida com vínculo temporal e papel verificáveis, contra R2; manter o critério de V5/G; para pontos, segunda prova em período reservado com orçamento de fichas fixado antes.
5. Peso ou contexto: contexto interno com frase verificável; não escrever "sucessora" nem "burla" (art. 14, III e § 1º; art. 160 exigem prova e contraditório).
6. Extensões: dois desfechos (fato próprio de A; extensão de B); na medição do primeiro, retirar o **evento** de extensão, mantendo A no denominador.
7. Quem conta: medir propriedade e administração separadas; procurador só como contexto.

**Se só pudesse fazer uma coisa:** auditar as 23 ocorrências de R2 (empresa, grupo e decisão únicos; papel da pessoa nas datas; conduta própria ou extensão).

## Ações propostas

P0 auditar as 23 ocorrências; P0 rever "grave" e a disponibilidade histórica de vínculo e sanção; P1 rodar o desenho restrito já registrado, com análise por evento e por grupo; P2 comparar as duas filas em período reservado; P3 continuidade operacional nos pares com cronologia confirmada.

## Andamento informado pelo Codex (mesmo dia)

23 ocorrências confirmadas nos agregados (5, 6 e 12 por corte), nenhum ato examinado; decisões independentes, conduta própria, extensões e inconclusivas: indeterminadas. Escreveu o extrator `tools/extrair_ocorrencias_r2.php` (reusa as regras do teste, confere 5/6/12, lista os atos de A na janela e as sanções das B ligadas, sem nome nem CPF). Duas tentativas de conexão ao servidor expiraram; não rodou.
