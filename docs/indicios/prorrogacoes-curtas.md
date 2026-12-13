# Sinal: prorrogações curtas em série (desenho, 08/12/2026)

Origem: caso IDEAS no Fundo Estadual de Saúde (`docs/indicios/casos/ideas-fes.md`). Ainda não está implementado: o peso depende da decisão do usuário.

## O que o sinal procura

Prorrogar contrato é lícito. A Lei 14.133 admite serviço continuado por até dez anos (arts. 106 e 107). O que chama atenção é prorrogar **várias vezes seguidas, por pouco tempo cada vez**. O padrão costuma indicar que a nova licitação ou seleção não ficou pronta a tempo e que o contrato vai sendo esticado mês a mês. Isso é um sinal de planejamento (pergunta C, execução), e não de ilegalidade.

## Regra proposta

- **Unidade:** o contrato, com o histórico que o score por contrato já monta (`Contratacoes::agruparContratos` + `juntarAditivosSemNumero`).
- **Extensão de cada instrumento:** o novo fim menos o maior fim conhecido antes dele, em dias. Rescisão e instrumento sem data de fim não contam.
- **Prorrogação curta:** extensão de **7 a 90 dias**. Abaixo de 7 dias, a data lida do texto costuma ser ruído (falso positivo #9). Acima de 90 dias, a sequência termina.
- **Dispara com:** **três ou mais** prorrogações curtas seguidas.
- **Detalhe na ficha:** a quantidade e as extensões ("4 prorrogações seguidas de 29, 31, 30 e 31 dias").
- **Fora da soma dupla:** ficar no mesmo grupo de `muitos_aditivos` (vale só o de maior peso). Na medição, 8 dos 17 contratos também tinham cinco ou mais aditivos.
- **Não é violação objetiva** e não entra no score por empresa.

## Peso proposto

**10 pontos** no score por contrato, um pouco acima de `muitos_aditivos` (8) e abaixo de `aditivo_apos_fim` (15). Sozinho, o sinal não leva o contrato ao nível médio. Ele soma com outros sinais.

## Medição em produção (cópia isolada do código, banco real, 08/12/2026)

- **17 contratos** de 15 empresas, em 8 órgãos: FAETEC, Cidades, Agricultura, Cultura, Fazenda, Infraestrutura, Polícia e Saúde.
- 7 já tinham outro fator; 10 seriam novos na fila de contratos.
- Extensões típicas: de 30 em 30 ou de 60 em 60 dias, com até sete seguidas (FAETEC: 61, 45, 30, 31, 60, 30 e 45 dias).
- Sem o piso de 7 dias seriam 20, e três deles tinham extensões de 1 a 12 dias, que parecem erro de leitura de data.

## Explicações legítimas (vão para o roteiro)

- Contrato-ponte enquanto a nova licitação termina. É lícito, mas o atraso merece pergunta.
- Retomada de contrato suspenso. Um caso medido diz isso no objeto.
- Obra com atraso por chuva ou por desapropriação.
- **Documento que resolve:** a justificativa de cada prorrogação e o andamento da nova licitação no processo (SEI).

## Lacuna achada no caminho: o IDEAS não aparece

O Contrato de Gestão 007 (SEI-080001/023994/2021) tem seis prorrogações curtas seguidas no Diário: do 4º ao 9º aditivo, de 30, 30, 60, 23, 31 e 61 dias. O sinal não o pega porque o Diário não traz o CNPJ. O nome gravado é "Organização Social de Saúde Instituto de Desenvolvimento, Ensino e Assistência à Saúde", e o prefixo "Organização Social de Saúde" impede o casamento com a razão social da Receita.

- 38 nomes, em 203 registros de contratada sem CNPJ, começam com "Organização Social" ou "OS".
- Sem o prefixo, **10** casariam com uma única raiz, entre eles o **Iebas**, que o teste retroativo F5 não alcançava com os dados atuais.
- **Proposta separada:** tirar o prefixo antes do casamento por nome (`tools/doerj_cnpj_razao.py`), com o mesmo critério de hoje (nome exato, palavra distintiva) e sem casamento aproximado. A mudança mexe na identidade da empresa, que é a área dos falsos positivos #1, #2 e #21. Por isso precisa de conferência própria antes de publicar.
