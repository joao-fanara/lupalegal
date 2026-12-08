# Roadmap do observatório de decisões públicas de CT&I

Data: 23/10/2026. Proposta aprovada pelo usuário nesta conversa, com autorização
para implementar todas as frentes incrementalmente. DOERJ Parte I é a base
documental; publicação não comprova execução, pagamento ou impacto científico.

## Diagnóstico e decisões

Existem busca, API v1 de atos, histórico SECTI, prazos, contratos, licitações,
créditos e observatório interno de pessoal. Preservar PHP 8.3, MySQL, extração
Python, interface existente, URLs e autenticação interna. Não reescrever a stack.
O acervo e os derivados têm coberturas diferentes. Duzentos dias com matérias
não demonstram completude anual. Última observação de titular não é exoneração.
Relação automática não certifica vigência jurídica. Tratar ausência como
desconhecida, jamais zero ou prova negativa.

## Fases e critérios de aceite

| Fase | Entrega | Estado inicial | Aceite |
|---|---|---|---|
| 1 | Cobertura e qualidade `/cobertura` | pendente | Edições e matérias por ano, intervalo observado, extração pendente, fonte; nenhuma alegação de completude sem inventário oficial |
| 1 | Metodologia `/metodologia` | parcial em Sobre | Definições, limites, níveis de evidência, documentação da API e critérios de revisão |
| 1 | Rótulos de vigência e atualização | parcial | Distinguir relação registrada, conclusão revisada e última publicação observada |
| 1 | Correção rastreável | pendente | Registro interno com evidência, autor, motivo, antes/depois e controle de versão |
| 2 | Dossiê `/processo` | parcial nos contratos/licitações | Processo exato, histórico entre anos, escopo por entidade, evidências e exportação; sem mistura por coincidência textual |
| 2 | Fomento `/fomento` | parcial como categoria | Busca filtrada de fomento, fonte por item, filtros preservados; não chamar ocorrência de bolsa ou edital aberto |
| 2 | Acompanhamento | pendente | Buscas salvas, novidades e mudanças; notificações apenas com adesão e canal configurado |
| 2 | Comparação de versões | pendente | Comparação entre publicações vinculadas, origem preservada, diferenças automáticas identificadas |
| 2 | Exportação de dossiê | pendente | Mesmos filtros e resultados, data de geração, fontes e ressalvas; proteção contra fórmula em planilha |
| 3 | Programas e políticas `/programas` | pendente | Identidade curada, ato instituidor, objetivos publicados e instrumentos relacionados |
| 3 | Entidades `/entidades` | parcial em filtros | Panorama por entidade, indicadores documentais, vínculos com vigência temporal |
| 3 | Parcerias `/parcerias` | parcial como categoria | Separar convênios, acordos e contratos; partes, objeto e evidências conferíveis |
| 3 | Território `/territorio` | pendente | Local de execução separado de sede e abrangência; desconhecido explícito; sem mapa inferido do endereço da instituição |
| 3 | Painel interno | parcial | Revisões, compromissos e atribuições com autorização, CSRF e trilha de auditoria |
| 3 | Vocabulário histórico | parcial | Denominações e siglas com períodos e evidências, sem fundir pessoas jurídicas distintas |
| 4 | Indicadores científicos validados | pendente | Amostra revisada por período/entidade/tipo, precisão e recuperação medidas, denominador e cobertura publicados |
| 4 | Dados reproduzíveis | parcial em API | Versão de extração/vocabulário, dicionário, recortes exportáveis e identificação das fontes |
| 4 | Assistente com fontes | pendente | Respostas com citações verificáveis, recusa por insuficiência de evidência, avaliação e proteção contra instruções contidas no acervo |

## Modelo de evidência

Cada informação deve identificar se é texto publicado, dado extraído, relação
inferida ou conclusão revisada. Indicadores trazem unidade de contagem, filtros,
período, cobertura, exclusões e atualização. Nunca somar valor de contrato,
aditivo e crédito como despesa executada. Não inferir resultado de pesquisa do
número de publicações. Comparações de períodos exigem cobertura equivalente.

## Plano de execução inicial

- [ ] Implementar consulta e página de cobertura usando edicoes/atos existentes.
- [ ] Publicar metodologia e ajustar linguagem de completude/vigência/observação.
- [ ] Implementar dossiê de processo com correspondência normalizada exata.
- [ ] Implementar primeira consulta especializada de fomento, sem inventar estados.
- [ ] Integrar navegação por um ponto de entrada para o observatório.
- [ ] Provar consultas em MySQL descartável, rotas HTTP, entradas malformadas,
  escape HTML, fonte, estados vazios e regressões; integrar ao quality.yml.
- [ ] Registrar resultados reais e limites antes de avançar para persistência nova.

## Estratégia de qualidade

Teste antes da implementação para regras novas. Fixtures fictícias, banco local
descartável na porta 3307, nunca configuração de produção. Usar os testes PHP,
unittest Python e GitHub Actions existentes. Novas rotas exigem integração HTTP,
validação de parâmetros, escape de conteúdo e inspeção visual. Executar o
pipeline existente, sem reduzir gates; CI remoto só pode ser chamado de verde
após execução observada. Cobertura de código e cobertura documental são medidas
diferentes. Não publicar automaticamente nem modificar banco de produção.

## Dependências e decisões pendentes

- Inventário oficial de edições esperadas: necessário para afirmar lacunas e
  completude; até lá mostrar presença observada, não ausência de publicação.
- Programas, relações institucionais e geografia: precisam de evidência e revisão;
  extratores podem propor candidatos, sem promover candidatos a fato.
- Notificações externas: canal, remetente, retenção e adesão ainda não definidos;
  acompanhamento local pode preceder integração externa.
- Assistente: provedor, orçamento, tratamento de dados e avaliação ainda não
  definidos; manter implementação desacoplada e sem enviar acervo a terceiros.
- Indicadores de impacto: dependem de fontes complementares autorizadas e
  metodologia própria; não confundir com indicadores documentais do DOERJ.
- Publicação institucional: responsável, contato e política de correção precisam
  ser fornecidos; não inventar identidade institucional ou nome de encarregado.

## Registro de execução

23/10/2026: roadmap documentado; implementação inicial em andamento. Nenhuma
frente nova declarada concluída ou publicada nesta etapa de planejamento.
