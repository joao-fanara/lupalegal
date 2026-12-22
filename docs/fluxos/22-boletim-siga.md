# 22 · Boletim diário do SIGA

Código: `carregar` e `registrar_visto` (`tools/doerj_siga.py`), `Boletim::separarTardios`, `Boletim::separarCancelados`, `Boletim::avaliar` e `Boletim::gerar` (`app/Boletim.php`), `tools/boletim_siga.php`. Tela: `/painel/boletim?dia=AAAA-MM-DD`.
**Leitura pura**: não cria fator nem muda score ou fila. Só regras fixas, sem IA e sem e-mail. Sinal é pista para verificação, nunca acusação.

```mermaid
flowchart TD
    C(["Carga do SIGA: siga_contrato regravada inteira"]) --> P{"data_extracao do zip é igual ou mais velha<br/>que a da carga anterior? [BOL-07]"}
    P -- sim --> PA["Zip parado: não chama registrar_visto<br/>(nada de novo, reaparição nem ultima_carga)"]
    PA --> SX["Boletim do dia: sem extração nova, sem regras [BOL-08]"]
    P -- não --> V{"siga_contrato_visto está vazia? [BOL-01]"}
    V -- sim --> SE["Semeia todos com primeira_carga NULL:<br/>já existiam, nunca são novos"]
    V -- não --> K{"Código já visto? [BOL-02]"}
    K -- nunca visto --> NO["NOVO: primeira_carga = hoje"]
    K -- visto na carga anterior --> RC["recarga: só atualiza ultima_carga"]
    K -- visto antes, ausente na carga anterior --> RE["reaparição: reapareceu_em = hoje<br/>(lista à parte, sem sinais)"]
    NO --> TD{"Data de contratação a mais de 30 dias do boletim? [BOL-09]"}
    TD -- sim --> TA["Entrada tardia: lista à parte, fora das regras"]
    TD -- não, nula ou inválida --> CA{"Já chegou cancelado ou rejeitado? [BOL-10]"}
    CA -- sim --> CF["Contado à parte, com os códigos, fora das regras"]
    CF --> G
    CA -- não --> B["boletim_siga.php: lê novos recentes, preços e reaparições do dia"]
    TA --> G
    B --> R1{"5 ou mais novos e um fornecedor com 50% ou mais<br/>do valor e pelo menos R$ 1 milhão? [BOL-03]"}
    B --> R2{"Mesma raiz, unidade e data com 3 ou mais novos? [BOL-04]"}
    R2 -- 2 ou mais processos --> S2["sinal de repetição"]
    R2 -- um processo --> L2["só listado: provável certame com vários itens"]
    B --> R3{"Item do contrato novo no critério do alerta<br/>acima da mediana do Estado? [BOL-05]"}
    R1 -- sim --> S1["sinal de concentração"]
    R3 -- sim --> S3["sinal de preço: confira a unidade de fornecimento"]
    S1 & S2 & L2 & S3 --> G["Grava com REPLACE só depois de calcular tudo [BOL-06]"]
    G --> T["/painel/boletim"]
```

O critério de preço é o mesmo texto do alerta de Alertas de contratação (`Empresas::SIGA_ACIMA_MEDIANA`): não há dois conjuntos de números. Contrato novo cujos itens ainda não foram carregados é dito como tal, sem concluir nada. Dia com carga e sem contratos novos grava o boletim "nenhum contrato novo"; dia sem carga não grava nada; dia em que o zip do SIGA não avançou grava "sem extração nova" e não avalia regra; falha deixa o boletim anterior intacto. "Novo" olha a data de contratação: contrato antigo que só agora entrou no arquivo do SIGA (mais de 30 dias antes do boletim) é entrada tardia e não conta sinal. Contrato novo que já chegou cancelado ou rejeitado também não conta: é o mesmo critério de `Empresas::sigaValido`.
