# CEIS e CNEP — sanções federais por CNPJ

Duas bases da Controladoria-Geral da União (CGU), consultadas pela API do Portal da
Transparência. São as únicas fontes federais de sanção que o portal ainda não cruzava.

| Base | O que é | O que pesa |
|---|---|---|
| **CEIS** | Cadastro de Empresas Inidôneas e Suspensas | impede contratar com a Administração Pública enquanto vigente |
| **CNEP** | Cadastro Nacional de Empresas Punidas | registra a punição (inclusive multa), sem necessariamente impedir contratar |

Sanção **estadual** (SIGA, TCE-RJ) não aparece aqui — são registros diferentes. As
quatro sanções da Construtora Metropolitana no SIGA não têm correspondência federal, e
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
python tools/doerj_ceis.py --empresas-do-dossie
python tools/doerj_ceis.py --cnpj 33.049.503/0001-00 19.024.253/0001-23
python tools/doerj_ceis.py --arquivo dados/cnpjs.txt --saida dados/ceis
```

Saída em `dados/ceis/` (também ignorado): `sancionados.jsonl` com um registro por
sanção, achatado para cruzar com outras bases, e `resumo.json` com a data da consulta,
quantos CNPJs foram consultados e quais voltaram com sanção.

## O que o resultado significa

- **Com registro**: a empresa consta no cadastro federal, com órgão sancionador,
  processo, tipo e vigência. Conferir se a sanção está **vigente** (`fim` vazio ou
  futuro) antes de usar.
- **Sem registro**: "não consta no CEIS/CNEP nesta data". Isso é uma **certidão negativa
  com fonte e data** — vale para o dossiê, desde que acompanhada da data da consulta.
  Não vale como "empresa idônea".

## Armadilhas

- **200 não é sucesso.** O script só aceita resposta JSON que seja lista; chave recusada
  (401/403) e limite de requisições (429) viram erro, nunca "sem sanção".
- **Limite de requisições.** A API responde 429 acima de poucas chamadas por minuto; por
  isso a pausa padrão de 0,8 s entre consultas e a espera progressiva no 429.
- **CNPJ.** O filtro aceita com ou sem pontuação, mas o script valida os dígitos
  verificadores antes de gastar requisição — CNPJ inválido não vira "sem sanção".
- **Homônimo não existe aqui.** A consulta é por CNPJ, não por nome; o risco de falso
  positivo por nome não se aplica.

## Consulta de 30/11/2026

As 17 empresas do SEI-260001/000580/2026 foram consultadas nas duas bases e **nenhuma
consta**. O resultado está em `dados/ceis/` e alimenta a seção de sanções do dossiê.
