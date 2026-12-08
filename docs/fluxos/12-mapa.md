# 12 · Mapa do Estado

Código: `app/Mapa.php`. Telas: `/painel/mapa?camada=&municipio=` e o mapa da Visão geral (camada sedes).
Tudo no nível do **município**, sem endereço exato (protege MEI e empresário individual). O mapa é contexto e **não entra no score** [MAP-06].
Cada `[MAP-nn]` está no [catálogo](regras.json).

```mermaid
flowchart TD
    E(["Empresas e contratos dos caches de risco (02 e 04)"]) --> PU{"Natureza 1xxx (ente público)? [MAP-02]"}
    PU -- sim --> X["fora do mapa"]
    PU -- não --> CAM{"Camada [MAP-01]"}

    CAM -- sedes --> S1["Empresas de risco alto ou médio"] --> S2{"Município da sede na Receita<br/>é um dos 92 do RJ?"}
    S2 -- sim --> S3["conta no município"]
    S2 -- "não, outra UF" --> S4["Sede em outro estado"]
    S2 -- "não se sabe" --> S5["Sede sem município"]

    CAM -- execucao --> C1["Contratos de risco alto ou médio"] --> C2["Município citado na unidade do contrato<br/>do SIGA casado [MAP-03]"]
    C2 --> C3{"Achou?"}
    C3 -- não --> C4["Município citado no objeto [MAP-04]"]
    C4 --> C5{"Achou?"}
    C5 -- não --> C6["Contrato sem local (fora do mapa)"]
    C3 -- sim --> C7["conta em cada município citado"]
    C5 -- sim --> C7

    CAM -- longe --> L1["Contratos da camada execução cuja sede é<br/>um município do RJ diferente do local:<br/>liga sede → execução; mostra até 40 ligações,<br/>as de mais pontos primeiro"]

    CAM -- redes --> R1["Pares de empresas da fila (qualquer nível),<br/>as duas pontas no score,<br/>com vínculo de endereço [MAP-05]"]

    CAM -- fracionamento --> F1["Empresas da fila com o fator fracionamento [EMP-23]<br/>(qualquer nível), pela sede"]
```

Município no texto [MAP-03]: comparação sem acento e sem caixa, com fronteira de palavra, o nome mais longo primeiro (o trecho achado sai do texto); nunca "Rio de Janeiro" (é também o nome do Estado); nome logo depois de Rua, Av., Dr. e afins é logradouro ou homenagem e não conta.

Texto e tamanho: a frase "N municípios concentram X% ..." usa os até 3 municípios com mais casos [MAP-07]; o círculo tem 5 tamanhos, pela raiz quadrada da contagem sobre o maior município, com escala que nunca parte de menos de 10 [MAP-08].
