# 26 · Licitações da ALERJ

Código: `tools/doerj_alerj_licitacoes.py` (coleta), `AlerjLicitacoes::lista` (`app/AlerjLicitacoes.php`). Tela: `/painel/alerj-licitacoes?f=abertas|ativas|suspensas|todas`.
**Lista de acompanhamento**: a página da ALERJ não traz vencedor nem CNPJ, então não há ligação com as empresas, a ficha, o score nem os padrões [ALI-13]. O nome da modalidade (a letra que a ALERJ mostra) é inferido do prefixo dos documentos [ALI-12].

```mermaid
flowchart TD
    P(["Um pedido por letra: ?modalidade=C, E, L, O, P, R, T"]) --> E1{"Erro do SCL, seção ou filtro ausente?<br/>[ALI-01, ALI-02, ALI-03]"}
    E1 -- sim --> R["Recusa a carga inteira; a tabela fica como estava"]
    E1 -- não --> C1{"Cartão com id, letra e situação, título e data legíveis?<br/>[ALI-04]"}
    C1 -- não --> R
    C1 -- sim --> L1{"Letra do cartão = letra do filtro? [ALI-05]"}
    L1 -- não --> R
    L1 -- sim --> U["O mesmo id em duas letras conta uma vez [ALI-08]"]
    U --> M{"Distintas ≥ 50 [ALI-06] e ≥ 80% da carga anterior? [ALI-07]"}
    M -- não --> R
    M -- sim --> G["Grava ou atualiza por id_scl; visto_primeiro só na inserção [ALI-09]"]
    G --> F{"filtro ?f="}
    F -- abertas --> A["Ativa com sessão de hoje em diante, a mais próxima primeiro [ALI-10]"]
    F -- ativas --> A2["Ativa"]
    F -- suspensas --> A3["Suspensa ou Cancelada [ALI-11]"]
    F -- todas --> A4["todas"]
```

A página só deixa ler as 20 primeiras de cada modalidade (a paginação do site responde com erro): a licitação que sai da página fica no banco com o `visto_ultimo` antigo e a tela a marca "não aparece mais na página", sem afirmar encerramento [ALI-09]. O resumo (total, abertas, valor estimado das abertas, por modalidade, data da carga) é calculado antes do filtro. Sem a tabela (migração 079), a tela diz que a base não foi carregada, sem quebrar [ALI-13].
