# 16 · Pastas: como grafias do Diário viram um órgão

Código: `Empresas::chavePasta`, `agruparPastas`, `alvoCortado`, `canonico`, `pastaReconhecida`, `soPastas`, `periodosOrgao`, `gruposPastas` (`app/Empresas.php`) e `pn_orgaos_ordem` (`app/Views/painel/_orgaos.php`).
Isso decide **em qual órgão cada contrato conta**: os números de `/painel/orgaos`, `/painel/orgao/...`, os filtros de pasta e o casamento "servidor do mesmo órgão" dependem daqui.
Cada `[PAS-nn]` está no [catálogo](regras.json).

## 16.1 Da grafia ao grupo

```mermaid
flowchart TD
    A(["Órgãos fora da SECTI com empresa em contrato<br/>ou licitação lidos no Diário [PAS-08]"]) --> K["Chave do nome [PAS-01]: sem acento, sem conectivos,<br/>sem 'Rio', 'Janeiro', 'Estado'; palavras de 5+ letras<br/>perdem o 's' final"]
    K --> ORD["Da grafia mais usada para a menos usada"]
    ORD --> G{"Já existe grupo com a mesma chave, ou chave<br/>de 10+ letras a até 2 letras de diferença? [PAS-02]"}
    G -- sim --> J["Entra no grupo"]
    G -- não --> N["Grupo novo; o nome é a grafia mais usada"]
    J & N --> C{"Chave de 12+ letras, prefixo da chave de outro grupo,<br/>e o nome termina no meio de uma palavra<br/>do nome completo? [PAS-03]"}
    C -- sim --> FU["Funde no menor grupo que contém<br/>todos os candidatos"]
    C -- não --> FIM["Grupo final: slug canônico = o da grafia mais usada"]
```

Exemplos do próprio código: "Defesa Civil e Corpo de Bombeiro" e "... Bombeiros Militar" se juntam; "Energia" e "Emprego" ficam separados; "Defesa Civil" (nome inteiro) não funde em "Defesa Civil e Corpo de Bombeiros".

## 16.2 Pasta canônica e pasta reconhecida

```mermaid
flowchart TD
    S(["slug de um contrato"]) --> E{"É SECTI ou vinculada?"}
    E -- sim --> OK1["Passa direto [PAS-04]"]
    E -- não --> T{"Está na tabela de grupos?"}
    T -- sim --> OK2["Slug canônico do grupo"]
    T -- não --> CO["Tenta a regra do nome cortado [PAS-03];<br/>sem casamento, fica o próprio slug"]
    OK1 & OK2 & CO --> R{"Pasta reconhecida? [PAS-05]"}
    R -- "vazio, '?' ou 'várias'" --> NAO["Não"]
    R -- "não começa por secretaria, gabinete, procuradoria,<br/>controladoria, defensoria, governadoria,<br/>vice-governadoria, fundação ou instituto" --> NAO
    R -- "'secretaria de estado' repetido<br/>ou nome cortado de outra pasta" --> NAO
    R -- "senão" --> SIM["Sim: entra nos filtros e na tela de órgãos"]
    NAO --> FORA["Contratos saem da tela de órgãos;<br/>a quantidade é contada e mostrada [PAS-06]"]
```

## 16.3 Períodos e ordem na tela de órgãos

- Períodos oferecidos: `todos` e os blocos de 4 anos que existem nos dados, em ordem [PAS-07]; o bloco de cada contrato está em [ORG-04].
- Ordem da tabela [PAS-09]: proporção de contratos com sanção na assinatura (padrão), proporção com indício, ou contratos avaliados; empate por avaliados e nome.
