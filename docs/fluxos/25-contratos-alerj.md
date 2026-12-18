# 25 · Contratos da ALERJ

Código: `tools/doerj_alerj_contratos.py` (coleta), `AlerjContratos::lista` e `AlerjContratos::porRaiz` (`app/AlerjContratos.php`). Tela: `/painel/alerj-contratos?f=todos|executivo|sancao|vinculo|fora`; bloco "Contratos com a ALERJ" na etapa 03 da ficha da empresa.
**Leitura pura**: não cria fator nem muda score [ACT-12]. A ALERJ é o Poder Legislativo: contratar com ela não é indício. A página da ALERJ não traz data de início nem de fim, por isso não dá para saber se um contrato foi assinado durante uma sanção.

```mermaid
flowchart TD
    P(["Páginas da ALERJ: ?contratos=1, 2, 3..."]) --> OK{"Total declarado presente, páginas com cartão,<br/>soma dos cartões = total, total ≥ 20<br/>e ≥ 80% da carga anterior? [ACT-02, ACT-03, ACT-04]"}
    OK -- não --> R["Recusa a carga inteira; a tabela fica como estava"]
    OK -- sim --> D{"Documento do contratado"}
    D -- "14 dígitos com DV válido [ACT-01]" --> G["grava ou atualiza em alerj_contrato [ACT-05]"]
    D -- "outro (CPF, curto, ausente) [ACT-01]" --> X["descarta, só conta"]
    G --> RZ["Agrupa por raiz do CNPJ"]
    RZ --> C["Contratos válidos do SIGA na mesma raiz [ACT-06]"]
    C --> S["Sanções de qualquer fonte e vigência [ACT-07]"]
    S --> V["Pares de vínculo [ACT-08]"]
    V --> N["Nível no score, só se já estava em cache [ACT-09]"]
    N --> ORD["Ordena pelo valor; filtro ?f= [ACT-10]"]
    ORD --> FI{"filtro"}
    FI -- todos --> T["todas"]
    FI -- executivo --> T2["com contrato no SIGA"]
    FI -- sancao --> T3["com sanção"]
    FI -- vinculo --> T4["com par de vínculo"]
    FI -- fora --> T5["nenhum contrato visto na última carga"]
```

A página só mostra os contratos em vigor: o contrato que sai da lista fica no banco com o `visto_ultimo` antigo e a tela o chama de "fora da última carga", não de encerrado [ACT-05]. O resumo (empresas, contratos, valor, com contrato no SIGA e valor, com sanção, com vínculo, data da carga, descartados) é calculado antes do filtro. Sem a tabela (migração 078), a tela diz que a base não foi carregada, sem quebrar.

Na ficha da empresa, `AlerjContratos::porRaiz` traz os contratos da raiz, os vistos na última carga primeiro [ACT-11]; sem contrato, o bloco não aparece. Empresa que só consta nos contratos da ALERJ também abre a ficha (não dá 404) [FIC-01].
