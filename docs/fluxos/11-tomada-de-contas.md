# 11 · Tomada de contas no Diário

Código: `app/TomadasContas.php`. Tela: `/painel/tomada-de-contas?ano=&orgao=&categoria=&pagina=`. Também alimenta o grafo da ficha da empresa.
A classificação é **automática e heurística**; a tela a marca como tal e mostra o trecho da menção para conferência.
Cada `[TDC-nn]` está no [catálogo](regras.json).

```mermaid
flowchart TD
    M(["Matérias do Diário que citam<br/>'tomada de contas' ou 'tomadas de contas'<br/>(índice de texto completo) [TDC-01]"]) --> OR{"Órgão lido é cabeçalho de página ou seção<br/>(edições de 2008 a 2010)? [TDC-03]"}
    OR -- sim --> SO["Sem órgão no filtro e no rótulo"]
    OR -- não --> CO["Órgão normal"]
    SO & CO --> C1{"Texto sem acento [TDC-02]:<br/>'tomada(s) de contas especial(is)'?"}
    C1 -- sim --> E["especial"]
    C1 -- não --> C2{"'aviso' e (notific, intim ou convoc)?"}
    C2 -- sim --> AV["aviso"]
    C2 -- não --> C3{"revoga ou altera uma resolução,<br/>portaria, tomada ou deliberação?<br/>(não o fecho 'revogadas as disposições')"}
    C3 -- sim --> RV["revogacao"]
    C3 -- não --> C4{"formação, constituição, redesignação,<br/>recomposição ou composição + 'comissão'?"}
    C4 -- sim --> CM["comissao"]
    C4 -- não --> C5{"Assunto de outra norma: descentralização,<br/>regimento interno, suprimento de fundos,<br/>concurso público, estrutura organizacional...?"}
    C5 -- sim --> CX["contexto"]
    C5 -- não --> C6{"'instaur...'?"}
    C6 -- sim --> IN["instauracao"]
    C6 -- não --> CX
```

Ligação com empresa [TDC-04]: um CNPJ escrito no texto (com ou sem pontuação) cujos 8 primeiros dígitos são a raiz da empresa liga a matéria à ficha.
