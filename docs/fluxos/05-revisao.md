# 05 · Revisão humana: dúvida, parecer de IA e falso positivo

Código: `app/Empresas.php` (`marcarDuvida`, `guardarParecer`, `marcarFalsoPositivo`, `decidirDuvida`, `marcarConferencia`, `revogarFalsoPositivo`, `descartar`, `pacoteIa`), tabela `risco_revisao` (migrações 044, 045 e 071).
Quem pode o quê: o link do painel só faz **dúvida** e **parecer** ([ACE-06]); falso positivo, decisão de dúvida e desfazer ficam em `/interno`.
Cada `[REV-nn]` está no [catálogo](regras.json).

## 5.1 Estados de um fator em um alvo (empresa ou contrato)

```mermaid
stateDiagram-v2
    [*] --> Valendo: fator calculado pelo score
    Valendo --> EmDuvida: marcarDuvida (painel ou interno) [REV-03]
    Valendo --> EmDuvida: guardarParecer sem dúvida ativa abre uma [REV-04]
    EmDuvida --> EmDuvida: guardarParecer substitui o parecer [REV-04]
    EmDuvida --> Valendo: decidirDuvida = manter (só interno) [REV-06]
    EmDuvida --> Conferido: decidirDuvida = confirmado ou inconclusivo (só interno), leva o parecer [REV-06]
    Valendo --> Conferido: marcarConferencia = confirmado ou inconclusivo (só interno) [REV-12]
    Conferido --> Valendo: nova marcação revoga a conferência [REV-12]
    Conferido --> FalsoPositivo: marcarFalsoPositivo revoga a conferência [REV-05]
    EmDuvida --> FalsoPositivo: decidirDuvida = falso_positivo (só interno), leva o parecer [REV-06]
    Valendo --> FalsoPositivo: marcarFalsoPositivo (só interno) [REV-05]
    FalsoPositivo --> Valendo: revogarFalsoPositivo (só interno) [REV-07]

    note right of Valendo
        soma pontos
    end note
    note right of EmDuvida
        continua somando pontos
        (dúvida não absolve)
    end note
    note right of Conferido
        continua somando pontos
        (selo confirmado ou inconclusivo)
    end note
    note right of FalsoPositivo
        sai da conta, aparece riscado
        com motivo, autor e data
    end note
```

Nenhuma linha de `risco_revisao` é apagada: decidir ou desfazer grava data, autor e motivo da revogação.
No máximo uma marcação ativa por alvo, chave e fator ([REV-03], [REV-05]). A conferência e a gravação correm sob uma trava por alvo, chave e fator, para dois pedidos simultâneos não gravarem dúvida e falso positivo ao mesmo tempo ([REV-10]); se ainda assim houver duas ativas (gravadas antes da trava), o falso positivo prevalece sobre qualquer outra ([REV-11]). Só o falso positivo tira o fator do score: confirmado e inconclusivo, como a dúvida, o mantêm ([REV-12]); cada linha nova grava a versão das regras vigente.

## 5.2 Validações comuns

```mermaid
flowchart TD
    A(["Pedido de marcação"]) --> B{"Alvo é empresa ou contrato?"}
    B -- não --> X["Erro: alvo inválido"]
    B -- sim --> C{"Chave: empresa = 8 dígitos;<br/>contrato = 1 a 191 caracteres"}
    C -- não --> X2["Erro: chave inválida"]
    C -- sim --> D{"O fator existe nos pesos do alvo? [REV-02]"}
    D -- não --> X3["Erro: fator inexistente"]
    D -- sim --> E{"Motivo com 15 a 1000 caracteres? [REV-01]"}
    E -- não --> X4["Erro mostrado na tela; nada gravado"]
    E -- sim --> F{"Autor não vazio (até 100)"}
    F -- sim --> OK["Segue para a ação"]
```

No painel, o autor é sempre `NOME (INSTITUIÇÃO) via link`, montado a partir do link, nunca do formulário ([ACE-07]).

## 5.3 Guardar o parecer de uma IA

```mermaid
flowchart TD
    P(["Analista cola o parecer de uma ferramenta de IA"]) --> V1{"Ferramenta com 1 a 100 caracteres<br/>e parecer com 1 a 20.000?"}
    V1 -- não --> X["Erro; nada gravado"]
    V1 -- sim --> T["Transação"]
    T --> AT{"Há marcação ativa no alvo e fator?"}
    AT -- "sim, dúvida" --> UP["Atualiza o parecer dessa dúvida"]
    AT -- "sim, falso positivo" --> X2["Erro: já é falso positivo"]
    AT -- não --> MD["Abre dúvida com o motivo informado<br/>(valida motivo) e grava o parecer [REV-04]"]
    UP --> FIM["Parecer só é exibido (escapado):<br/>ajuda, não decide"]
    MD --> FIM
```

## 5.4 Pacote de consulta à IA (`/painel/consulta-ia`)

```mermaid
flowchart TD
    Q(["alvo, chave, fator"]) --> V{"Alvo e fator válidos, caso está no score<br/>e o fator aparece nele (valendo ou descartado)?"}
    V -- não --> X["Erro"]
    V -- sim --> M["Monta o texto [REV-08]:<br/>1. pergunta fixa (a decisão é do analista)<br/>2. fator, peso, fonte, detalhe, situação no portal, fundamento<br/>3. o caso (empresa ou contrato) e o cadastro<br/>4. os outros fatores do caso<br/>5. fontes e datas dos dados<br/>6. até 5 casos parecidos já revisados:<br/>só decisão e data, sem o motivo (texto livre de outro caso)<br/>7. cautelas fixas (homônimos, atraso do Diário, alcance da sanção...)"]
    M --> PS["Troca nomes de pessoas por Pessoa A, Pessoa B...<br/>no texto e nos dados (mesmo pseudônimo nos dois)"]
    PS --> OUT["Texto para copiar e legenda dos pseudônimos"]
```

## 5.5 Efeito no score

```mermaid
flowchart LR
    F(["Fatores calculados do alvo"]) --> D{"Marcação ativa no fator? [EMP-31]"}
    D -- "falso positivo" --> R["Sai de fatores, vai para descartados<br/>com detalhe, motivo, autor, data e id"]
    D -- dúvida --> K["Fica em fatores e vai também para em_duvida"]
    D -- nenhuma --> K2["Fica em fatores"]
    R & K & K2 --> S["Grupos, pontos e nível<br/>(02 e 04)"]
    S --> C["Cache invalidado na hora pela<br/>versão das revisões [EMP-37]"]
```

## 5.6 Como o fator aparece na tela

Em `/painel/empresa/...` e `/painel/contrato` [REV-09]: cada fator que conta mostra nome, peso, detalhe calculado, fonte e fundamento. Se está em dúvida, mostra motivo, autor e data da dúvida; se não, o formulário para marcar dúvida. O falso positivo aparece riscado, com motivo, autor e data. Todos têm o link para o pacote de consulta à IA.
