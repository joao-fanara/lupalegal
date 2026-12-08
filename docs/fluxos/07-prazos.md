# 07 · Prazos contratuais

Código: `app/Prazos.php` e `Contratacoes::agruparContratos` (`app/Contratacoes.php`).
Tela: `/painel/prazos`. O painel **não calcula saldo, medição nem pagamento**: o extrato publica valor contratado, não execução (cabeçalho de `Prazos`).
Cada `[PRZ-nn]` está no [catálogo](regras.json).

## 7.1 Cálculo da tela

```mermaid
flowchart TD
    F(["Filtros da URL [PRZ-06]"]) --> PA{"Pasta: sistema (SECTI e vinculadas),<br/>secti, uma pasta reconhecida ou todas"}
    PA --> Q["Instrumentos publicados até hoje com [PRZ-01]:<br/>fim entre hoje − 90 e hoje + 90,<br/>OU sem fim,<br/>OU fim antes da assinatura ou do início"]
    Q --> H["Traz também os outros instrumentos dos mesmos processos,<br/>de qualquer fim (aditivo que prorrogou) [PRZ-11]"]
    H --> G["Agrupa por contrato [CON-03];<br/>vigência = instrumento mais recente com fim [PRZ-02]"]
    G --> JF{"Vigência do grupo fora de hoje ± 90<br/>e datas coerentes? [PRZ-12]"}
    JF -- sim --> FORA["Sai da tela (o aditivo prorrogou)"]
    G --> S["Situação [CON-04]: rescindido, sem_prazo,<br/>vencido ou futuro; dias até o fim"]
    G --> CT["continuado: objeto diz 'serviço continuado/contínuo' [PRZ-04]"]
    G --> OB["obra: categoria do objeto = obras [PRZ-08]"]
    G --> IN{"No instrumento da vigência:<br/>fim antes da assinatura ou do início? [PRZ-03]"}
    IN -- sim --> LI["Lista de inconsistências"]
    S --> R["Contagens [PRZ-05]"]
```

## 7.2 Contagens e filtros

```mermaid
flowchart TD
    I(["Contrato"]) --> RS{"Rescindido?"}
    RS -- sim --> RC["rescindidos +1<br/>(fora do total e das listas)"]
    RS -- não --> T["total +1"]
    T --> SP{"Sem fim lido?"}
    SP -- sim --> SPC["sem_prazo +1"]
    SP -- não --> IC{"Data inconsistente? [PRZ-13]"}
    IC -- sim --> ICC["inconsistentes +1<br/>(fora das faixas e das listas de vencimento)"]
    IC -- não --> D{"Dias até o fim"}
    D -- "de −90 a −1" --> V["vencidos90 +1"]
    D -- "0 a 30" --> A30["ate30, ate60 e ate90 +1"]
    D -- "31 a 60" --> A60["ate60 e ate90 +1"]
    D -- "61 a 90" --> A90["ate90 +1"]
    D -- "de −90 a 90" --> CO["continuados90 / obras90 +1<br/>se continuado / obra"]
```

| Filtro `janela` | Entra |
|---|---|
| `90` (padrão) | dias de −90 a 90 |
| `30` / `60` | dias de 0 a 30 / 0 a 60 |
| `vencidos` | dias de −90 a −1 |
| `sem` | situação sem_prazo |

Contrato com data inconsistente não entra em nenhuma janela: só na lista de inconsistências [PRZ-13].

Gráfico por mês [PRZ-07]: meses de −2 a +3 a partir do atual; faixa vencido (dias negativos), alerta (até 30), médio (até 60), baixo (até 90); o resto fica em "fora".

Ordem da tabela [PRZ-09]: vencidos primeiro (o mais recente antes), depois os futuros (o mais próximo antes), depois os sem vigência (por número).

Também na tela [PRZ-10]: contratos (termo inicial) do PNCP com publicação antes da assinatura, até 20, com o total (inconsistentes na origem, ver [09](09-pncp.md)).

Cache da tela [PRZ-14]: a chave leva a pasta, o dia, a edição do Diário e as datas das cargas do SIGA, do PNCP e da Receita; carga nova de qualquer uma refaz o cálculo na próxima visita, e a gravação apaga as versões antigas da mesma pasta.
