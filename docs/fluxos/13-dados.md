# 13 · Como os dados chegam ao painel (cron diário)

Código: `tools/doerj_cron.py` (`rodar_pipeline`). Cada `[DAD-nn]` está no [catálogo](regras.json).
Regra do projeto: **200 não é sucesso**. Cada coleta confere o conteúdo (tipo, tamanho, assinatura) e, se a fonte externa falhar, mantém os dados anteriores.

```mermaid
flowchart TD
    T(["Cron diário"]) --> TR["Trava exclusiva (uma execução por vez)"]
    TR --> DL["doerj_download.py: edições do Diário da janela [DAD-01]"]
    DL --> Q{"Algum PDF na janela?"}
    Q -- não --> FIM0["Encerra sem carregar"]
    Q -- sim --> EX["doerj_extrair.py: texto em matérias<br/>doerj_temas.py: classificação"]
    EX --> BK["Backup compactado do banco [DAD-02]"]
    BK --> CA["doerj_carregar.py: carga das matérias<br/>doerj_titulares.py: titulares das pastas"]
    CA --> SEQ["Em ordem [DAD-03]:<br/>1. relações<br/>2. prazos<br/>3. contratações (empresa e CNPJ dos extratos)<br/>4. SIGA (contratos e sanções do Estado)<br/>5. confirmação de CNPJ<br/>6. CGU (CEIS e CNEP) e responsabilização de empresas (Diário)<br/>7. PNCP compras (prazo de propostas)<br/>8. PNCP contratos (prazo de publicação)<br/>9. acordos<br/>10. entidade do cargo"]
    SEQ --> OUT["Créditos suplementares e pessoal<br/>(fora do escopo do painel; pessoal alimenta o fator servidor)"]
    OUT --> AQ["aquecer_interno.php: recálculo dos caches [DAD-04]"]
    AQ --> CNT["Contagens finais"]
```

Fora do cron (dependem de alguém): a busca de CNPJ pela razão social, a carga completa do cadastro da Receita, a tarefa semanal dos sócios e o TSE (ver `docs/manual-painel.md`, 6.5).
