# #54 — filtro tipológico focal da seleção T1 (apenas homologação)

Base de leitura: branch codex/contratacoes-t1-gate-reversao-percona57-20261226, blob Git 31526ff8c390a4e567749a4d5ce78179e28a9ccf (tools/doerj_contratacoes.py:346–398); checkout isolado base cea4a01d684ab7905af083fb9d6d593978513c65, arquivo candidato SHA256 2da2e8d9de1c6d2bc49856ddae168c8049c73d244f4133f40860dacf276c13b7. O blob retornado pelo conector GitHub em leitura coincide com a cópia. Nada foi alterado na branch ou checkout.

## Achado
A classificação de instrumentos existente usa a ocorrência de contrato/ata no campo INSTRUMENTO, não a natureza jurídica do extrato. A retenção de retificação existente exige prefixo e os dois marcadores de correção. Não é correto trocar o tipo histórico por um novo rótulo sem migração/revisão. Para a seleção do canário, é suficiente um filtro separado, conservador, com estado HOLD.

A ficha privada da amostra dirigida de 21 casos (4 apostilamentos, 11 aditivos, 3 retificações/rerratificações e 3 originais sem termo inicial e/ou prazo suficiente) é a motivação metodológica. Nenhum dos registros, IDs, nomes, textos, datas, referências oficiais, labels reais ou dados pessoais foi incorporado ao patch. Não é gabarito de irregularidade ou mudança em score; não mede desempenho global.

## Encaixe proposto
Os 3 arquivos são adições isoladas em testes, sem alterar CI atual nem script pinado. O filtro usa o exato parser estrutural existente de blocos/campos, sem utilizar texto de OBJETO/PARTES como prova tipológica. Requer um ato, uma ocorrência de INSTRUMENTO, um bloco, um registro derivado tipo contrato ordem zero e título armazenado compatível. Cabeçalhos de retificação/errata/republicação precedem aditivo/apostilamento, convênio e outros tipos separados. Só cabeçalho explicitamente contratual + referência original estrita retorna original_pre_candidato; desconhecido, estrutura incoerente, múltiplos instrumentos ou fronteira duvidosa são HOLD. Ressalva: a regra privilegia abstinência e não substitui segmentação/revisão visual.

A integração futura seria imediatamente entre preview._read e preview._pure_plan, na chamada de sessão RO, depois de autorização de um ato e comprovação documental. O wrapper teste-only demonstra que o planner não é invocado sem atestação humana separada de tipologia e vigência. O retorno de pré-candidato nunca confirma vigência. Não usa data de assinatura, não faz aritmética temporal; não implementa DML, SQL, CLI, DB nem executor. Se autorizado integrar, vincular atestações de tipologia/temporal e hash do próprio filtro ao envelope de custódia, vazar nenhum conteúdo e exigir comparação manual das datas propostas com fonte oficial antes de considerar qualquer escrita. Não invocar este wrapper diretamente na hospedagem sem essa integração e revisão. O guard T1 e a política de zero CNPJ/empresa/licitacao/delta fora da vigência mantêm-se intactos. Papel do filtro é seleção adicional, não substituição.

## Teste focal
Executar offline, em cópia do checkout:
python tests/contratacoes_v3_fixtures/test_tipologia_t1_offline.py

10 testes unittest (um parametrizado com 12 cabeçalhos fictícios), todos aprovados contra candidato exato; inclui demonstração de que parser real rotula aditivo como contrato, precedência de retificação, distração no objeto, estrutura multibloco, título divergente, recusas de planejamento e ausência de mutação da imagem. Sem base real ou rede. Não é prova de funcionamento na hospedagem ou de cobertura de todas as variantes de OCR. Classificador perde originais com cabeçalho inexistente e sintaxes não allowlisted por design. A suite real completa e CI ainda não foram executadas; requer revisão antes da integração.
