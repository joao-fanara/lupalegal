# Conciliação do Git com a produção: 21 e 22/12/2026

O site era atualizado por envios seletivos de várias frentes, e nenhuma branch correspondia ao que estava no ar. Esta conciliação junta
tudo em uma versão só. Não há migração de banco, recarga nem mudança de score, peso, limiar ou controle de acesso.

## O que foi juntado

| Frente | Conteúdo |
|---|---|
| `main` | boletim-2, CADIM, contratos e licitações da ALERJ, busca por número de processo em qualquer grafia |
| T26 | benefício fiscal e doação a eleito, transição v1.6, redesign, extrator e recarga (só o código que já estava no ar) |
| Desempenho | caches do painel, etiquetas dos desenhos, grafo da empresa em coluna |
| Aquecimento | prazos aquecidos antes dos riscos, para o cron não passar do limite de memória |
| boletim-3 | contrato cancelado ou rejeitado fora da conta e das regras |
| Só no servidor | CNPJ alfanumérico, visual do portal público de 21/12, filtro por órgão em Pessoal, leitura de prazos por semestre, manual 1.80 |

## Decisões

- `/painel/` sem sessão continua em 403. A tela de entrada fica na home do `lupalegal.rio`.
- Cron: os passos de lances do SIGA e de responsabilização continuam fora, como no ar.
- TCE-RJ na ficha: vale a redação cautelosa ("possível" medida), que também reconhece a citação para defesa.
- Voltar da ficha da empresa preserva filtro, página e âncora.
- Há duas migrações com o número 078; as duas já estavam aplicadas, e os nomes foram mantidos.
- Fora desta versão: recarga histórica, o ajuste do extrator para edição sem `Id` e o módulo do radar, que têm frente própria.

## Publicação e reversão

Envio seletivo, só dos arquivos cujo conteúdo muda, depois de conferir que nenhum deles mudou desde a comparação. Antes da troca, cópia
de segurança com SHA-256 e, para cada arquivo, `php -l` ou compilação e conferência de hash. Reverter é restaurar essa cópia e apagar os
arquivos criados. O banco não entra na reversão.
