# Gabaritos: o sistema teria identificado o fato? (desenho, 22/12/2026)

Pergunta: **com o que já era público numa data, o LupaLegal mostraria o fato que um órgão de controle documentou depois?**
Mede a ferramenta, não as pessoas nem as empresas. Um acerto quer dizer que o dado e o sinal existiam. Não quer dizer
irregularidade, dolo ou culpa.

Complementa o [teste retroativo](teste-retroativo.md), que mede a ordenação da fila no universo inteiro. Aqui a unidade é o caso
documentado, e o resultado diz **o que faltou**: dado, relação ou regra.

## 1. O que cada fonte pode provar

| Fonte | Serve de rótulo? | Serve de evidência? | Cuidado |
|---|---|---|---|
| TCE-RJ | sim: acórdão ou decisão, com a natureza lida no voto | sim | relatório técnico é achado, não decisão; decisão pode ter recurso |
| MPRJ | sim, quase sempre como **alegação** | sim | denúncia, ação e inquérito não são fato provado; acordo e arquivamento têm natureza própria |
| DOERJ | sim, quando publica o ato que decide (sanção, tomada de contas) | sim | extrato não é inteiro teor; o PDF do IOERJ não tem valor legal |
| PNCP, SIGA | **não** | sim | registram a contratação, não julgam; data e número podem divergir do Diário |

Natureza do rótulo, sempre copiada do documento: `decisao_definitiva`, `decisao_recorrivel`, `achado_tecnico`, `alegacao`,
`improcedente` e `controle`. Alegação tem conta própria e nunca soma com decisão. `improcedente` e `controle` medem alarme
falso; sem eles, um sistema que acusa todo mundo teria nota máxima.

## 2. Unidade, data e grupo

- **Fato**: uma afirmação do documento que dado público poderia mostrar ("dois concorrentes tinham o mesmo sócio"). O que só
  aparece em depoimento, perícia ou sigilo entra com `medido: false`; não conta contra nem a favor.
- **Corte**: dia escolhido antes de medir, anterior ao rótulo. O padrão é a véspera do primeiro ato público de apuração.
- **Disponível em**: dia em que a evidência ficou pública na fonte, não o dia em que o acervo a carregou. O teste responde se o
  sistema *poderia* ter mostrado; não afirma que alguém viu.
- **Grupo**: empresas, contratos ou processos do mesmo caso são **um** grupo, com uma única contagem. Caso com muitas empresas não
  vira muitos acertos. O grupo leva o melhor estado entre os seus fatos.

## 3. Quando uma evidência se liga ao fato

`confirmada` exige a mesma chave escrita nos dois documentos: número do processo, número de controle do PNCP, ou número do
instrumento com o órgão. Nome, valor, objeto e data parecidos dão `inconclusiva`. Chaves que se contradizem dão `divergente`, com os
dois valores anotados. Só a confirmada conta.

## 4. Estados

| Estado | Significado | O que pede |
|---|---|---|
| `identificavel` | havia dado e sinal até o corte | nada |
| `dado_sem_sinal` | havia dado, nenhum sinal | regra nova, a medir antes |
| `so_depois` | o dado só ficou público depois do corte | nada: não era possível |
| `fora_do_acervo` | sem evidência confirmada no acervo | coleta ou ligação entre bases |
| `nao_medido` | ainda não verificado, ou não verificável em fonte pública | sai do denominador |

Um disparo só vale se **todas** as evidências dele já existiam no corte. Uma única posterior é vazamento do futuro.

## 5. Contra o autoengano

1. Caso que inspirou um sinal vira **calibração** (`inspirado_em`) e nunca valida, nem esse sinal nem outro.
2. Fatos, corte e evidências são preenchidos antes de olhar se o sinal dispara.
3. Menos de 5 grupos medidos: sem taxa e sem detalhe. Acima disso, taxa com intervalo de Wilson de 95%.
4. Resultado ruim também é registrado. Os casos foram escolhidos, não sorteados: a taxa não vale para o universo.
5. Nada aqui muda score, peso ou fila. Mudança continua sendo decisão do usuário.

## 6. Privacidade e revisão

O arquivo de casos fica fora do git, em `dados/`. Usa identificadores neutros (G01, C1, F1, E1), sem nome de pessoa: pessoa não é
unidade de medida aqui. A ferramenta recusa campo a mais, não repete o valor recusado e só imprime agregados.

Cada caso precisa de alguém que abriu o documento de origem. Leitura por IA é apoio e não conta como revisão humana. Caso sem essa
conferência fica com `medido: false`.

## 7. Como preencher e rodar

```json
{"sinais": {"S1": {"inspirado_em": []}},
 "casos": [{"id": "C1", "grupo": "G1", "natureza": "decisao_recorrivel", "corte": "2020-12-31",
   "rotulo": {"fonte": "TCE-RJ", "referencia": "documento fictício", "data": "2021-06-01"},
   "fatos": [{"id": "F1", "medido": true,
     "evidencias": [{"id": "E1", "fonte": "DOERJ", "referencia": "SEI-999999/000001/2020", "disponivel_em": "2020-01-10",
                     "relacao": "confirmada", "no_acervo": true}],
     "disparos": [{"sinal": "S1", "evidencias": ["E1"]}]}]}]}
```

```
python3 tools/medir_gabaritos.py dados/gabaritos.json
```

O disparo é anotado por quem mede, olhando a ficha ou o teste retroativo no corte; a ferramenta não consulta o banco. Provas, só com
casos inventados: `tests/test_medir_gabaritos.py`.
