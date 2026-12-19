# Licitações da ALERJ: coletor de editais

Especificado em 18/12/2026. Requisitos RF-ALI-1 a RF-ALI-6 no `REQUIREMENTS.md`. Decisão do usuário: coletor de editais, sem pedido por LAI.

## Por quê

Acompanhar as compras que a ALERJ abre: objeto, data da sessão, valor estimado e edital. A página não traz vencedor nem CNPJ, então
não há cruzamento com as empresas do Lupa: é uma lista de acompanhamento, fora do score e da ficha.

## O que foi verificado (18/12/2026, curl local, sem login)

- Página `https://transparencia.alerj.rj.gov.br/licitacoes`, HTML renderizado no servidor (sem Livewire), seção "Licitações publicadas"
  com "Dados oficiais do Sistema de Controle de Licitações (SCL)". 20 cartões por página.
- **A paginação não funciona**: `?licitacoes=2` em diante (a página anuncia 42) responde 200 com "Não foi possível consultar o SCL neste
  momento" e nenhum cartão, também combinada com o filtro. `page=`, `per_page=` e outros parâmetros são ignorados.
- O filtro `?modalidade=<letra>` (C, E, L, O, P, R, T; o formulário só mostra as letras) funciona e traz **as 20 primeiras** de cada
  modalidade: C 20, E 20, L 5, O 2, P 20, R 20, T 20 = **107 licitações distintas**, de umas 840. Recentes em E (2025-2026), L e O;
  antigas em C, P, R e T (2013-2024).
- Cada cartão é um `<article>`: `<p>` "<letra> · <situação>" (Ativa, Suspensa, Cancelada), `<h3 id="licitacao-<id SCL>">` com o título
  ("Licitação 012/2026", "Licitação 08A/2018", "Processo 11637/2024"...), `<p>` "Processo <n>/<ano>", `<p>` "Data: dd/mm/aaaa hh:mm",
  `<p>` objeto, `<dl>` com `Valor estimado` (100 de 107) e, quando há, `<h4>Documentos</h4>` com links
  `https://transparencia.alerj.rj.gov.br/licitacoes/scl/arquivos/<n>` (73 de 107). Os 107 têm id, processo e data.
- Os arquivos são ZIP (edital e anexos, termo de referência, planta). Não são baixados: o painel liga para eles.
- O significado das letras **não está na página**. Pelo prefixo dos nomes dos documentos, provável: C convite (CV), E pregão eletrônico
  (PE), P concorrência (CP, CC), R pregão presencial (PP), T tomada de preços (TP), O chamamento público; L sem prefixo conclusivo (traz
  termos de referência e título "Processo"). O painel mostra a letra e diz que o nome é inferido.

## Desenho

### 1. Migração `079-alerj-licitacao.sql` (e `instalar.sql` regenerado)

Confira antes se 079 está livre no `origin/main`; se não, use o próximo livre e corrija as referências.

```sql
CREATE TABLE IF NOT EXISTS alerj_licitacao (
  id_scl INT UNSIGNED NOT NULL PRIMARY KEY COMMENT 'id do cartão no SCL (licitacao-<id>)',
  modalidade CHAR(1) NOT NULL COMMENT 'letra que a ALERJ mostra; o nome é inferido',
  situacao VARCHAR(40) NOT NULL,
  titulo VARCHAR(120) NOT NULL,
  processo VARCHAR(40) DEFAULT NULL,
  sessao DATETIME DEFAULT NULL COMMENT 'o "Data:" do cartão',
  objeto TEXT,
  valor_estimado DECIMAL(16,2) DEFAULT NULL,
  documentos TEXT COMMENT 'JSON: [{"arquivo": <n>, "nome": "..."}], na ordem da página',
  visto_primeiro DATE NOT NULL, visto_ultimo DATE NOT NULL COMMENT 'a página só mostra as 20 primeiras de cada modalidade',
  KEY ix_alerj_licitacao_sessao (sessao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 2. Coletor `tools/doerj_alerj_licitacoes.py --carregar | --ler [--arquivos PASTA]`

- Molde de `tools/doerj_alerj_contratos.py` (o mais recente): `ligar()`, só stdlib, `_baixar` com timeout de 15 s, pausa de 2 s entre
  pedidos, User-Agent `portal-normas-doerj (carga diaria)`, `--ler` sem banco, `--arquivos` com `modalidade-<letra>.html`.
- Um pedido por letra de `MODALIDADES = 'CELOPRT'`. Letra nova no `<select name="modalidade">` da página: aviso impresso (não recusa).
- **200 não é sucesso.** A carga inteira é recusada (nada gravado, motivo impresso, saída 0) se: alguma página traz "Não foi possível
  consultar o SCL"; falta a seção "Licitações publicadas" ou o `<select name="modalidade">`; um cartão sai do formato (sem id, sem letra e
  situação, sem título, data ilegível); um cartão tem letra diferente da do filtro; o total distinto é menor que 50 ou que 80% da carga
  anterior (`siga_extracao.linhas`).
- Valor "R$ 1.234,56" → decimal; sem valor → NULL. Data "dd/mm/aaaa hh:mm" → DATETIME. Documento: número do arquivo e nome sem o
  "(abre em nova aba)".
- Gravação numa transação: `INSERT ... ON DUPLICATE KEY UPDATE` por `id_scl`, atualizando os campos e `visto_ultimo`; `visto_primeiro` só
  na inserção. `REPLACE INTO siga_extracao ('ALERJ-LICITACOES', hoje, <distintas>, agora)`.
- Resumo impresso: por modalidade, distintas, novas, com valor, com documento.

### 3. Cron

`tools/doerj_cron.py`: passo `("doerj_alerj_licitacoes.py", ["--carregar"])` depois do passo dos contratos da ALERJ, com comentário no
padrão. **Atenção:** o `doerj_cron.py` de produção difere do repositório (outra sessão pôs um `try/finally` no cron); a publicação faz
merge, o programador só mexe no do repositório.

### 4. `app/AlerjLicitacoes.php` (classe final, estática, molde de `AlerjContratos`)

- `MODALIDADES` = letra → [nome provável, prefixo observado], com o comentário de que é inferência.
- `lista(string $filtro = 'abertas'): array{linhas, resumo}` — filtros: `abertas` (situação "Ativa" e sessão de hoje em diante),
  `ativas`, `suspensas` (Suspensa ou Cancelada), `todas`. Ordem: sessão, as mais próximas primeiro em `abertas`, as mais recentes
  primeiro nos outros. Cada linha: id, letra e nome provável, situação, título, processo, sessão, objeto, valor estimado, documentos
  (links absolutos para `https://transparencia.alerj.rj.gov.br/licitacoes/scl/arquivos/<n>`), se ainda aparece na página.
- `resumo`: total, abertas, valor estimado das abertas, por modalidade, data da carga, aviso de cobertura.
- `aviso(?string $carga)`: "Licitações publicadas pela ALERJ no Sistema de Controle de Licitações, lidas em <data>. A página só deixa ler
  as 20 primeiras de cada modalidade (a paginação do site responde com erro); o Lupa guarda o que já viu. Não traz vencedor nem CNPJ:
  é acompanhamento, sem ligação com as empresas nem com o score. O nome da modalidade é inferido do prefixo dos documentos."
- Tabela ausente: vazio, sem quebrar.

### 5. Painel (área restrita)

- Rota `/painel/alerj-licitacoes` (`app/Views/painel/alerj-licitacoes.php`): título "Licitações da ALERJ", aviso, resumo, filtros como
  `<a href>` com `?f=`, tabela; documentos como links que abrem na ALERJ, com `rel="noopener"`. Lista vazia diz por quê. Menu do painel
  logo depois de "Contratos da ALERJ".
- Manual: capítulo 35 "Fonte: licitações da ALERJ" (depois do 34), com o aviso, a tabela de letras e o que cada coluna quer dizer; versão
  do manual +1. Catálogo de fluxos `26-licitacoes-alerj.md` com as regras (ALI-01...); regerar os gerados (menos o archify).

### 6. Provas

- `tests/test_alerj_licitacoes.py` com fixtures **fictícias** em `tests/fixtures/alerj-licitacoes/` (uma página por letra, mínimas, objetos
  e processos inventados): lê os campos; data e valor; documento com nome limpo; recusa a mensagem de erro do SCL, a falta do select,
  cartão sem id, letra trocada e queda abaixo de 80%; a segunda carga mantém `visto_primeiro`; o mesmo id em duas letras conta uma vez.
- `tests/provar_alerj_licitacoes.php`: filtros, ordem, `abertas` com data fixa, tabela ausente.
- `tests/provar_painel_http.php` (403 sem sessão, 200 com sessão e tabela no HTML cru) e `tests/provar_menu_painel.php`.

### Aceite

Testes verdes. Em produção: migração aplicada, uma carga com 107 distintas (ou o que o site disser no dia), página lida com sessão.

## Limites e depois

- Só as 20 primeiras de cada modalidade; o histórico cresce pelo que o Lupa vai vendo. Se a paginação do site voltar a funcionar, o
  coletor passa a seguir as páginas (o mesmo formato de cartão).
- Sem vencedor: o contrato que resulta de uma licitação aparece, se aparecer, na lista de contratos da ALERJ, sem ligação explícita.
