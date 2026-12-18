# 23 · Emendas parlamentares da ALERJ

Código: `Emendas::lista` e `Emendas::porRaiz` (`app/Emendas.php`). Tela: `/painel/emendas?f=todos|contrato|sancao|impedida`; bloco "Emendas parlamentares (ALERJ)" na etapa 03 da ficha da empresa.
**Leitura pura**: não cria fator nem muda score [EMD-05]. Receber emenda não é indício; o valor pago é o da emenda, não prova o repasse à entidade.

```mermaid
flowchart TD
    E(["Emenda da ALERJ com CNPJ válido (alerj_emenda)"]) --> R["Agrupa por raiz do CNPJ"]
    R --> P{"Entidade privada? [EMD-01]<br/>natureza 2xxx ou 3xxx na Receita,<br/>ou sem natureza e alguma emenda da modalidade 5 (OSC)"}
    P -- não --> X["fora (ente público, modalidade 3 sem cadastro)"]
    P -- sim --> C["Contratos válidos do SIGA na mesma raiz [EMD-02]"]
    C --> S["Sanção federal PJ ou do SIGA, qualquer vigência: a mais recente [EMD-03]"]
    S --> ORD["Ordena pelo valor das emendas; até 300 [EMD-04]"]
    ORD --> FI{"filtro ?f="}
    FI -- todos --> T["todas"]
    FI -- contrato --> T2["só com contrato"]
    FI -- sancao --> T3["só com sanção"]
    FI -- impedida --> T4["só com emenda 'Impedida'"]
```

O resumo (entidades, emendas, valor, com contrato, com sanção, sem cadastro da Receita, data da carga) é calculado antes do filtro.

Na ficha da empresa, `Emendas::porRaiz` traz as emendas da raiz, do exercício mais recente ao mais antigo [EMD-06]; sem emenda, o bloco não aparece. Entidade que só consta nas emendas também abre a ficha (não dá 404) [FIC-01].
