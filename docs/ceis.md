# CEIS e CNEP — sanções federais por CNPJ

Duas bases da Controladoria-Geral da União (CGU), consultadas pela API do Portal da
Transparência. São as únicas fontes federais de sanção que o portal ainda não cruzava.

| Base | O que é | O que pesa |
|---|---|---|
| **CEIS** | Cadastro de Empresas Inidôneas e Suspensas | impede contratar com a Administração Pública enquanto vigente |
| **CNEP** | Cadastro Nacional de Empresas Punidas | registra a punição (inclusive multa), sem necessariamente impedir contratar |

Sanção **estadual** (SIGA, TCE-RJ) não aparece aqui — são registros diferentes. As
quatro sanções da Empresa P no SIGA não têm correspondência federal, e
isso não é contradição: é a mesma empresa em dois cadastros de entes distintos.

## Como acessar

A API exige o cabeçalho `chave-api-dados`. A chave é pessoal, obtida no Portal da
Transparência, e **não entra no repositório**: mora em `.env`, na raiz, que está no
`.gitignore`. A variável de ambiente `CEIS_API_KEY` tem precedência sobre o `.env`.

```
# .env (não versionado)
CEIS_API_KEY=...
```

## Como usar

```
python tools/doerj_ceis.py --cnpj 90.000.009/0001-95 90.000.012/0001-09
python tools/doerj_ceis.py --arquivo dados/cnpjs.txt --saida dados/ceis
```

Saída em `dados/ceis/` (também ignorado): `sancionados.jsonl` com um registro por
sanção, achatado para cruzar com outras bases, e `resumo.json` com a data da consulta,
quantos CNPJs foram consultados, recorte de alvos/bases, quais voltaram com
registros e quais não, timestamp UTC e SHA-256 do JSONL. Só um lote integral
gera os dois arquivos. Retorno 0 = consulta e saída completas; 1 = consulta
parcial, saída anterior mantida; 2 = falha/entrada inválida/saída não confirmada.
Não reutilizar resultado anterior como se fosse da rodada que falhou. A trava
local evita publicações simultâneas por duas execuções cooperativas; lock órfão
exige inspeção. As duas substituições de arquivo não são atomicidade do par.
A publicação por geração imutável e um leitor que valide recorte, timestamp,
geração esperada e hash antes de consumir são requisitos para integração futura.

## O que o resultado significa

- **Com registro**: a empresa consta no cadastro federal, com órgão sancionador,
  processo, tipo e vigência. Conferir se a sanção está **vigente** (`fim` vazio ou
  futuro) antes de usar.
- **Sem registro nas bases consultadas**: apenas quando todas as bases
  solicitadas foram consultadas integralmente para o CNPJ e o lote inteiro
  foi concluído. É uma observação com fonte, recorte e data, não uma certidão
  negativa, prova de idoneidade, vigência ou de ausência de sanções em outras
  fontes ou períodos. Lote incompleto é inconclusivo, nunca ausência.

## Armadilhas

- **200 não é sucesso.** O script só aceita resposta JSON que seja lista; chave recusada
  (401/403) e limite de requisições (429) viram erro, nunca "sem sanção".
- **Limite de requisições.** A API responde 429 acima de poucas chamadas por minuto; por
  isso a pausa padrão de 0,8 s entre consultas e a espera progressiva no 429. Pausa deve ser finita e não negativa. Arquivo de entrada ou credencial ausente/ilegível encerra antes das requisições (retorno 2, com diagnóstico e sem substituir a saída anterior).
- **CNPJ.** O filtro aceita somente 14 algarismos ASCII ou a máscara canônica XX.XXX.XXX/XXXX-XX, sem texto ou caracteres anexados; valida os dígitos
  verificadores antes de gastar requisição — qualquer CNPJ inválido retém o lote; não se omite silenciosamente. Respostas com identidade não canônica ou chave JSON repetida tornam a consulta inconclusiva.
- **Homônimo não existe aqui.** A consulta é por CNPJ, não por nome; o risco de falso
  positivo por nome não se aplica.

## Consulta de 30/11/2026

A lista de empresas de um processo foi consultada nas duas bases com `--arquivo`. A lista e o resultado ficam fora do
repositório, em `dados/` (ignorado pelo git).
