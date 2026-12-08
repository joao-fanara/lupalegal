# Instruções do projeto

## Padrão de trabalho: UFFdevPatterns

Em qualquer trabalho de software, siga a skill **UFFdevPatterns**: documentar
antes de mexer, provar com teste e pipeline depois de mexer.

Leia o `SKILL.md` da skill instalada ao iniciar ou retomar o projeto, antes de
funcionalidade nova ou mudança estrutural, ao planejar fases, ao escrever ou
corrigir testes, ao mexer em lint, tipagem, análise estática ou CI, e antes de
declarar qualquer tarefa concluída. As referências detalhadas ficam na pasta da
skill: `referencias/documentacao.md` e `referencias/qualidade.md`.

Mantenha `REQUIREMENTS.md`, `ARCHITECTURE.md` e `STEPS.md` coerentes com o estado
real. Preserve trabalho de outras sessões e não inclua credenciais ou dados
sensíveis no repositório. Os comandos e o workflow de qualidade estão no
[README](README.md) e em [.github/workflows/quality.yml](.github/workflows/quality.yml).

## Regra: falsos positivos (empresas, vínculos, sanções, scores)

Os alertas e scores apontam indício para verificação, nunca culpa; um falso positivo é uma acusação injusta. Antes de mudar peso,
fator, limite ou regra de casamento (CNPJ, sócio, vínculo, sanção), leia [docs/falsos-positivos.md](docs/falsos-positivos.md) e
confira que a mudança não reabre nenhum caso. Todo fator novo passa pela conferência do topo da fila em produção antes de ser dado
por pronto, e todo falso positivo encontrado entra no registro no mesmo dia, com a prova que o protege.

## Regra: manual do Painel de Indícios RJ

O manual conceitual do painel vive em [docs/manual-painel.md](docs/manual-painel.md) e aparece em `/painel/manual`. Toda tela, fator,
peso, limiar, fonte ou indicador novo ou alterado no painel atualiza o manual **no mesmo commit**: o capítulo do assunto, a tabela de
telas (2.1), o Apêndice A e o glossário quando couber, sempre com o número medido e a data, sem inventar o que não está registrado.
Suba a versão no topo do manual (1.1 → 1.2 para mudança de conteúdo) e rode `python tools/manual_painel.py` para regerar o HTML.
O teste `tests/test_manual_painel.py` falha se uma rota do painel ou um fator do score não aparece no manual, ou se o HTML está
desatualizado.

Todo capítulo do manual segue o método [`docs/metodo-manual-leigo.md`](docs/metodo-manual-leigo.md) (skill `manual-leigo` no Claude Code) (decisão do usuário, 04/12/2026): abre com
uma seção "Em palavras simples" para leigos, com analogia, vocabulário, exemplos fictícios, roteiro de uso e ilustração em SVG, e
mantém a parte técnica embaixo. Capítulo novo ou alterado sem essa seção não está pronto.

## Regra: pesquisa e inspiração antes da implementação

### Princípio

**Nunca implemente uma funcionalidade desconhecida do zero imediatamente.**
Antes de escrever código para um domínio ou problema que você não domina
completamente, siga o fluxo de pesquisa abaixo.

### Fluxo obrigatório

1. **Pesquise no GitHub:** busque projetos open-source ativamente mantidos que
   resolvam um problema semelhante. Priorize aqueles com licenças claras, como
   MIT e Apache 2.0.
2. **Compare abordagens:** analise como projetos diferentes implementam a
   solução. Compare design da API e arquitetura, dependências e complexidade,
   problemas conhecidos, issues abertas e discussões.
3. **Sintetize e decida:** use o que aprendeu para embasar a implementação.
   O objetivo é **se inspirar em designs já validados**, não copiar cegamente.
   Registre as fontes consultadas, as alternativas e a decisão na documentação
   pertinente antes de implementar.

### Restrições

- **Não copie código** de fontes desconhecidas ou com licenças incompatíveis
  com o projeto.
- Se a pesquisa não for conclusiva, **apresente as opções e os trade-offs**
  antes de prosseguir com a implementação.

### Ferramenta de apoio

Utilize a skill **Agent-reach**, quando disponível, para buscar e ler conteúdo
em plataformas como GitHub, Reddit e Twitter de forma estruturada, reduzindo o
custo de pesquisa manual. A obrigação de pesquisar permanece quando essa skill
não estiver disponível; use as ferramentas de pesquisa acessíveis no ambiente.
