# 24 · CADIM da ALERJ (sanções)

Código: `tools/doerj_alerj_cadim.py` (coleta), `Sancionados::cadim` e `Sancionados::cadimPorRaiz` (`app/Sancionados.php`). Tela: `/painel/sancionados?cadim=todos|alcanca|posterior`, seção "CADIM da ALERJ" depois da lista federal; bloco "CADIM da ALERJ" na etapa 03 da ficha da empresa.
**Leitura pura**: não cria fator nem muda score [CAD-08]. A página da ALERJ traz CPF de pessoa física sob o rótulo "CNPJ": só pessoa jurídica é gravada.

```mermaid
flowchart TD
    P(["Página da ALERJ: um pedido por tipo de sanção"]) --> OK{"Página do portal, sem aviso de erro,<br/>registros completos, total lido ≥ 30 e ≥ 80% da carga anterior? [CAD-03]"}
    OK -- não --> R["Recusa a carga inteira; a tabela fica como estava"]
    OK -- sim --> D{"Documento"}
    D -- "14 dígitos com DV válido [CAD-01]" --> G["grava em alerj_sancao"]
    D -- "11 dígitos (CPF) [CAD-02]" --> X["descarta o registro, só conta"]
    D -- outro --> I["descarta e conta como inválido"]
    G --> C{"Há contrato válido no SIGA com o mesmo CNPJ? [CAD-07]"}
    C -- não --> F["fora da lista (a ficha mostra o registro) [CAD-09]"]
    C -- sim --> A{"Tipo casa inidoneidade ou proibição? [CAD-04]"}
    A -- não --> N["alcanca = não: suspensão, advertência e multa valem para o órgão que puniu"]
    A -- sim --> V{"Contrato assinado depois do início<br/>e dentro da vigência? [CAD-05, CAD-06]"}
    V -- sim --> PS["posterior = sim"]
    V -- não --> PN["posterior = não"]
```

O resumo (empresas, quantas alcançam, quantas têm contrato durante a sanção, valor, total de registros PJ no CADIM, data da carga) é calculado antes do filtro. Sem a tabela (migração 077), a seção diz que a base não foi carregada, sem quebrar.
