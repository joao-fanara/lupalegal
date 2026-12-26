-- Instalação completa do Portal de Normas DOERJ.
--
-- **Gerado de `backend/db/*.sql` por `tools/gerar_instalador.py`.** Não edite
-- à mão: mexa nas migrações e gere de novo, senão os dois divergem.
--
-- Para **banco vazio**, num arquivo só — é o que o phpMyAdmin da hospedagem
-- compartilhada aceita sem drama. Quem já tem o banco de pé aplica as
-- migrações uma a uma, na ordem do nome: o instalador cria tabela, e
-- `CREATE TABLE` em banco que já tem a tabela falha.
--
-- **Não cria o banco e não escolhe o banco.** Isso é do painel da hospedagem:
-- um `CREATE DATABASE` aqui falharia por falta de permissão ou, pior,
-- acertaria no banco errado.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;


-- ========================================================================
-- 001-esquema.sql
-- ========================================================================
-- Esquema do Portal de Normas DOERJ.
--
-- Decalcado do Portal de Normas e Atos da UFF, para quem cuida dos dois não ter
-- que aprender duas modelagens. Os nomes de tabela e de coluna seguem os de lá
-- onde o sentido é o mesmo, e só divergem onde o DOERJ é diferente de verdade.
--
-- MySQL 5.7 ou mais novo. InnoDB, utf8mb4.
--
--
-- O QUE FICA GUARDADO, E O QUE NÃO FICA
--
-- O PDF **não** fica. Fica o texto extraído e o endereço do PDF na origem.
--
-- Isso só é possível porque a chave do IOERJ é permanente: a chave da edição de
-- 15/01/2010 continuava servindo o arquivo em 22/09/2026, o mesmo dia em que foi
-- capturada a de hoje. O endereço é durável, não é link de sessão.
--
-- Em compensação, o endereço aponta para servidor de terceiro, e não para o
-- nosso. Se o IOERJ mudar o esquema, todos os links quebram de uma vez e não há
-- cópia para onde correr. Duas defesas baratas, e as duas estão aqui:
--
--   1. `edicoes.guid` guarda o identificador cru. Se a forma de montar a URL
--      mudar, a URL se remonta de uma vez só, com um UPDATE.
--   2. `edicoes.sha256` guarda a impressão digital do arquivo lido.
--
--      **ATENÇÃO: a frase que estava aqui estava errada.** Ela dizia que este
--      hash permitiria provar depois que o texto veio daqueles bytes. Não
--      permite: o IOERJ gera um PDF novo a cada requisição, e o mesmo Diário
--      baixado duas vezes dá hashes diferentes. Quem serve para isso é o
--      `sha256_texto`, criado na migração `006`. Leia-a antes de confiar neste
--      campo.
--
-- Nenhuma das duas devolve o arquivo. Se o acervo de origem sumir, o portal
-- continua funcionando como texto e perde a prova. É a troca que a decisão de
-- não guardar PDF implica, e está escrita aqui para não ser redescoberta com
-- espanto daqui a dois anos.

SET NAMES utf8mb4;
SET time_zone = '-03:00';


-- ---------------------------------------------------------------------------
-- edicoes — um caderno do Diário, de um dia
-- ---------------------------------------------------------------------------
-- Equivale ao `boletins` da UFF. Mudou de nome porque no DOERJ a unidade
-- publicada é a edição de um caderno, e o mesmo dia tem vários cadernos.

CREATE TABLE edicoes (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,

  data_pub       DATE         NOT NULL,
  caderno        VARCHAR(80)  NOT NULL COMMENT 'Parte I (Poder Executivo), Parte IB..., como o IOERJ escreve',
  caderno_slug   VARCHAR(80)  NOT NULL COMMENT 'parte-i-poder-executivo. O mesmo que o downloader usa no nome do arquivo',

  -- Dia com edição extra repete o caderno. 15/01/2024 tem duas "Parte I".
  sequencia      TINYINT UNSIGNED NOT NULL DEFAULT 1,

  -- O que aparece na capa: ANO LII - Nº 173.
  ano_romano     VARCHAR(12)  DEFAULT NULL,
  numero         VARCHAR(12)  DEFAULT NULL,

  guid           CHAR(36)     NOT NULL COMMENT 'identificador do IOERJ. A URL se monta a partir dele',
  url_pdf        VARCHAR(255) NOT NULL COMMENT 'endereço do PDF na origem. O arquivo não fica aqui',

  paginas        SMALLINT UNSIGNED DEFAULT NULL,
  bytes          INT UNSIGNED      DEFAULT NULL,
  sha256         CHAR(64)          DEFAULT NULL COMMENT 'do PDF de onde o texto saiu. Ver o cabeçalho',

  coletado_em    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  extraido_em    TIMESTAMP    NULL DEFAULT NULL COMMENT 'nulo enquanto o texto não foi separado em atos',

  PRIMARY KEY (id),
  UNIQUE KEY uq_edicao (data_pub, caderno_slug, sequencia),
  UNIQUE KEY uq_guid (guid),
  KEY ix_data (data_pub),
  KEY ix_pendente (extraido_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- atos — cada norma, individualmente
-- ---------------------------------------------------------------------------

CREATE TABLE atos (
  -- Id legível, como na UFF: entra na URL pública e sobrevive a reimportação.
  -- Ex.: 2026-09-22-decreto-49123.
  id             VARCHAR(191) NOT NULL,
  edicao_id      INT UNSIGNED DEFAULT NULL,

  tipo           VARCHAR(60)  NOT NULL COMMENT 'Decreto, Resolução, Portaria, Deliberação...',
  numero         VARCHAR(32)  NOT NULL,
  ano            SMALLINT UNSIGNED DEFAULT NULL,
  data_ato       DATE         DEFAULT NULL COMMENT 'a data da assinatura, que não é sempre a da publicação',
  data_pub       DATE         NOT NULL,

  -- No DOERJ o que organiza é a estrutura do Executivo estadual, não unidades
  -- de universidade. `orgao` é o que vem escrito; `orgao_slug` é o normalizado,
  -- porque a mesma secretaria aparece com grafias diferentes ao longo dos anos.
  orgao          VARCHAR(200) DEFAULT NULL,
  orgao_slug     VARCHAR(120) DEFAULT NULL,

  ementa         TEXT         DEFAULT NULL,

  -- A UFF aprendeu isto na marra e vale repetir: ementa deduzida não é ementa
  -- publicada, e misturar as duas faz o portal afirmar o que ninguém escreveu.
  ementa_inferida TINYINT(1)  NOT NULL DEFAULT 0,

  signatario     VARCHAR(200) DEFAULT NULL,
  pagina         VARCHAR(8)   DEFAULT NULL,

  status         ENUM('Ativo','Alterado','Revogado') NOT NULL DEFAULT 'Ativo',

  -- Quem disse que o status é esse. Enquanto a cadeia de alterações for
  -- detectada por regra automática, quem lê tem direito de saber disso.
  status_origem  ENUM('automatico','conferido') NOT NULL DEFAULT 'automatico',

  criado_em      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  PRIMARY KEY (id),
  KEY ix_tipo (tipo),
  KEY ix_numero (numero),
  KEY ix_ano (ano),
  KEY ix_data_pub (data_pub),
  KEY ix_orgao (orgao_slug),
  KEY ix_status (status),
  KEY ix_edicao (edicao_id),
  FULLTEXT KEY ft_ementa (ementa),
  CONSTRAINT fk_ato_edicao FOREIGN KEY (edicao_id)
    REFERENCES edicoes (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- ato_corpo — o texto inteiro, separado
-- ---------------------------------------------------------------------------
-- Tabela à parte, como na UFF. O texto é grande e quase nunca é lido junto com
-- a listagem: deixá-lo na mesma tabela faria toda consulta de busca arrastar
-- megabytes que ninguém pediu.

CREATE TABLE ato_corpo (
  ato_id  VARCHAR(191) NOT NULL,
  texto   MEDIUMTEXT   DEFAULT NULL,

  PRIMARY KEY (ato_id),
  FULLTEXT KEY ft_texto (texto),
  CONSTRAINT fk_corpo_ato FOREIGN KEY (ato_id)
    REFERENCES atos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- ato_relacoes — o que altera o quê
-- ---------------------------------------------------------------------------
-- É isto que responde "essa norma ainda vale?", que é a pergunta que as pessoas
-- realmente fazem. A relação está escrita em prosa dentro do ato, não num
-- campo, então quase sempre começa como texto solto e só depois vira ligação.
--
-- Por isso `ato_destino_texto` é obrigatório e `ato_destino_id` não é: dá para
-- registrar "altera a Resolução nº 123" antes de saber qual registro é esse.

CREATE TABLE ato_relacoes (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ato_id            VARCHAR(191) NOT NULL,

  tipo_relacao      ENUM('Altera','Revoga','Retifica','Republica','Regulamenta','Cita')
                    NOT NULL,

  ato_destino_texto VARCHAR(200) NOT NULL COMMENT 'como o ato se refere ao outro, em prosa',
  ato_destino_id    VARCHAR(191) DEFAULT NULL COMMENT 'nulo enquanto não se sabe qual é',
  externo           TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'aponta para norma que não é do DOERJ',

  origem            ENUM('automatico','conferido') NOT NULL DEFAULT 'automatico',
  detalhes          VARCHAR(255) DEFAULT NULL,

  PRIMARY KEY (id),
  KEY ix_ato (ato_id),
  KEY ix_destino (ato_destino_id),
  KEY ix_tipo (tipo_relacao),
  CONSTRAINT fk_rel_ato FOREIGN KEY (ato_id)
    REFERENCES atos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 002-materias-sem-numero.sql
-- ========================================================================
-- Ajusta `atos` ao que o Diário realmente publica.
--
-- Rodar depois de `001-esquema.sql`.
--
--
-- POR QUE ESTA MIGRAÇÃO EXISTE
--
-- O `001-esquema.sql` foi escrito antes de eu ter lido um Diário inteiro. Ele
-- supunha que todo ato tem número, como no portal da UFF. A Fase 4 mediu, e a
-- suposição estava errada:
--
--   **entre 77% e 87% das matérias publicadas não têm número.**
--
-- São "ATOS DO SECRETÁRIO", "DESPACHOS DO SECRETÁRIO", "RETIFICAÇÃO" e,
-- sobretudo, movimentação de pessoal. Com `numero NOT NULL`, carregar o Diário
-- de um dia significaria jogar fora quatro quintos dele, ou inventar número
-- para o que não tem. As duas saídas são piores que a coluna aceitar nulo.
--
-- A outra mudança é a chave natural da edição. O IOERJ fecha cada matéria
-- publicada com um `Id: 2765345`, e esse número é dele, não nosso. Ele pode
-- reaparecer numa republicação, portanto a identidade completa é a edição mais
-- esse ID. Recarregar a mesma edição atualiza as mesmas linhas.

ALTER TABLE atos
  -- O identificador da própria Imprensa Oficial. É único na edição: o Diário
  -- pode republicar a mesma matéria, preservando o número editorial.
  ADD COLUMN id_ioerj VARCHAR(16) DEFAULT NULL
      COMMENT 'o "Id:" que fecha a matéria no PDF. Chave natural da origem'
      AFTER edicao_id,

  -- A linha de cabeçalho como o Diário escreveu, sem normalizar. Quando o
  -- reconhecimento errar, é por aqui que se descobre o que ele viu.
  ADD COLUMN cabecalho VARCHAR(255) DEFAULT NULL AFTER ementa_inferida,

  -- Falso quando não há ato numerado na matéria. Não é o mesmo que "numero IS
  -- NULL": uma matéria pode trazer ato numerado e o número falhar na leitura, e
  -- essas duas situações pedem tratamento diferente na curadoria.
  ADD COLUMN reconhecido TINYINT(1) NOT NULL DEFAULT 0 AFTER cabecalho,

  -- Quantos cabeçalhos de ato a matéria traz. Maior que 1 é fila de trabalho:
  -- são vários atos guardados numa linha só, ainda por separar.
  ADD COLUMN atos_no_texto SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER reconhecido,

  MODIFY COLUMN tipo   VARCHAR(60) DEFAULT NULL,
  MODIFY COLUMN numero VARCHAR(32) DEFAULT NULL,

  ADD UNIQUE KEY uq_ioerj (id_ioerj),
  ADD KEY ix_reconhecido (reconhecido);


-- ========================================================================
-- 003-relacao-parcial.sql
-- ========================================================================
-- Distingue "revoga a norma" de "revoga um artigo da norma".
--
-- Rodar depois de `002-materias-sem-numero.sql`.
--
--
-- O CASO QUE OBRIGOU ESTA COLUNA
--
-- A Resolução SES/SMS 4.281, de 17/09/2026, faz duas coisas com a Resolução
-- Conjunta SES/SMS/RJ nº 564, de 2018:
--
--     "Fica alterado o art. 1º da Resolução Conjunta ... nº 564"
--     "Fica revogado  o art. 2º da Resolução Conjunta ... nº 564"
--
-- As duas relações são verdadeiras. Mas **a Resolução 564 continua em vigor**:
-- o que caiu foi um artigo dela.
--
-- Sem esta coluna, um portal que lesse `tipo_relacao = 'Revoga'` marcaria a
-- Resolução 564 como revogada e diria a quem consulta que uma norma viva está
-- morta. Esse é exatamente o erro que este projeto existe para não cometer.
--
-- Regra que vale para quem for escrever a tela: **só revogação com
-- `parcial = 0` derruba o status da norma alvo.**

ALTER TABLE ato_relacoes
  ADD COLUMN parcial TINYINT(1) NOT NULL DEFAULT 0
      COMMENT 'atinge só um artigo ou dispositivo, e não a norma inteira'
      AFTER externo,
  ADD COLUMN dispositivo VARCHAR(60) DEFAULT NULL
      COMMENT 'qual artigo ou anexo, como o ato escreveu'
      AFTER parcial;


-- ========================================================================
-- 004-vinculada.sql
-- ========================================================================
-- A vinculada que publicou, dentro do sistema da secretaria.
--
-- Rodar depois de `003-relacao-parcial.sql`.
--
--
-- POR QUE ISTO É UMA COLUNA, E NÃO UM DETALHE
--
-- No Diário, FAPERJ, UERJ, UENF, CECIERJ e FAETEC publicam sob o nome da
-- secretaria a que estão vinculadas. Quem lê o cabeçalho vê sempre "Secretaria
-- de Estado de Ciência, Tecnologia e Inovação", e o nome de quem de fato
-- publicou fica escondido nas primeiras linhas da matéria.
--
-- Sem separar as duas coisas, o sistema inteiro de CT&I do Estado vira um
-- balaio só, e não há como dar a cada vinculada o seu espaço organizado e
-- pesquisável.
--
-- `unidade` guarda o nome como o Diário escreveu. `unidade_slug` é o
-- normalizado, para agrupar — porque a mesma entidade aparece com grafias
-- diferentes, inclusive "EDUCAÇÃO SUPERIOR A DISTÂNCIA" e "À DISTÂNCIA" na
-- mesma semana.

ALTER TABLE atos
  ADD COLUMN unidade VARCHAR(200) DEFAULT NULL
      COMMENT 'a vinculada que publicou, como o Diário escreveu'
      AFTER orgao_slug,
  ADD COLUMN unidade_slug VARCHAR(120) DEFAULT NULL
      COMMENT 'normalizado, para agrupar grafias diferentes da mesma entidade'
      AFTER unidade,
  ADD KEY ix_unidade (unidade_slug);


-- ========================================================================
-- 005-classificacao.sql
-- ========================================================================
-- Os dois eixos de classificação.
--
-- Rodar depois de `004-vinculada.sql`.
--
--
-- POR QUE SÃO DUAS TABELAS, E NÃO DUAS COLUNAS
--
-- Uma matéria faz mais de uma coisa ao mesmo tempo, e isso não é exceção: um
-- despacho que autoriza a celebração de um contrato é despacho **e** contrato;
-- um edital de pregão para equipar laboratório é compra **e** contrato.
--
-- Medido em 2.012 matérias: a maioria das classificadas recebe duas ou três
-- categorias. Uma coluna só obrigaria a escolher uma, e a escolha seria
-- arbitrária — a tela mostraria "Contratos" para um ato que a pessoa procurava
-- em "Compras", e ela concluiria que o acervo não tem.
--
--
-- POR QUE A ORIGEM VIAJA JUNTO COM CADA LINHA
--
-- Nada disto foi conferido por pessoa. A classificação sai de vocabulário, e
-- vocabulário erra. `origem` começa em 'automatico' e vira 'conferido' quando
-- alguém olhar — e a tela tem que mostrar a diferença a quem lê, do mesmo jeito
-- que `ementa_inferida` faz com a ementa.
--
-- Sem isso, o portal afirma com a mesma cara o que a máquina supôs e o que a
-- pessoa confirmou.

ALTER TABLE atos
  ADD COLUMN e_cti TINYINT(1) NOT NULL DEFAULT 0
      COMMENT 'passou no recorte de ciência, tecnologia e inovação'
      AFTER unidade_slug,
  ADD COLUMN confianca ENUM('alta','media','baixa') DEFAULT NULL
      COMMENT 'alta: âncora legal ou entidade do sistema. baixa: só termo genérico'
      AFTER e_cti,
  ADD COLUMN porque_cti VARCHAR(80) DEFAULT NULL
      COMMENT 'o que fez a matéria entrar no recorte, para poder ser contestado'
      AFTER confianca,
  ADD COLUMN entidade_sistema VARCHAR(20) DEFAULT NULL
      COMMENT 'faperj, uerj, uenf, cecierj, faetec, secti'
      AFTER porque_cti,
  ADD KEY ix_cti (e_cti, confianca),
  ADD KEY ix_entidade_sistema (entidade_sistema);


-- ---------------------------------------------------------------------------
-- Eixo 1 — o que o ato faz. Onze categorias, derivadas dos rótulos que o
-- próprio Diário usa e medidas antes de virarem código.
-- ---------------------------------------------------------------------------

CREATE TABLE ato_natureza (
  ato_id    VARCHAR(191) NOT NULL,
  natureza  VARCHAR(20)  NOT NULL
            COMMENT 'contratos, academico, compras, pessoal, governanca, comissoes, orcamento, fomento, despachos, contencioso, retificacoes',
  origem    ENUM('automatico','conferido') NOT NULL DEFAULT 'automatico',

  PRIMARY KEY (ato_id, natureza),
  KEY ix_natureza (natureza, origem),
  CONSTRAINT fk_natureza_ato FOREIGN KEY (ato_id)
    REFERENCES atos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
-- Eixo 2 — o ramo de CT&I, que são as três subsecretarias da SECTI.
--
-- Só as matérias com conteúdo temático recebem ramo, e são poucas: o sistema
-- publica sobretudo ato administrativo. Matéria da FAPERJ sem ramo continua
-- sendo da FAPERJ, pela coluna `entidade_sistema`.
-- ---------------------------------------------------------------------------

CREATE TABLE ato_ramo (
  ato_id  VARCHAR(191) NOT NULL,
  ramo    VARCHAR(20)  NOT NULL
          COMMENT 'governanca (SUBSIS), conhecimento (SUBCON), inovacao (SUBINOV)',
  origem  ENUM('automatico','conferido') NOT NULL DEFAULT 'automatico',

  PRIMARY KEY (ato_id, ramo),
  KEY ix_ramo (ramo, origem),
  CONSTRAINT fk_ramo_ato FOREIGN KEY (ato_id)
    REFERENCES atos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 006-impressao-do-texto.sql
-- ========================================================================
-- Uma impressão digital que sobrevive ao download.
--
-- Rodar depois de `005-classificacao.sql`.
--
--
-- CORREÇÃO DE UMA AFIRMAÇÃO ERRADA
--
-- A `001` diz, num comentário, que `edicoes.sha256` "permite provar depois que
-- o texto publicado aqui veio daqueles bytes". **Isso não se sustenta**, e só
-- apareceu quando o mesmo Diário foi baixado duas vezes:
--
--     baixada 1: 2.685.461 bytes, sha 3486f7fd...
--     baixada 2: 2.685.457 bytes, sha 8dd77124...
--
-- O IOERJ **gera um PDF novo a cada requisição**. O conteúdo é idêntico — 41
-- páginas, mesma data de criação interna, mesmo texto — mas o envelope muda.
-- O hash dos bytes identifica a cópia que nós lemos, e nada mais: ninguém
-- consegue rebaixar o arquivo e chegar ao mesmo número.
--
-- Como a promessa era justamente permitir conferência por terceiro, ela estava
-- vazia. Pior que vazia: um órgão de controle que tentasse usá-la concluiria
-- que o acervo foi adulterado, quando o que mudou foi o envelope.
--
--
-- O QUE FUNCIONA
--
-- O hash do **texto extraído e normalizado** é estável. As duas cópias acima
-- dão `2eb68d274928f0e3...`, com os mesmos 662.100 caracteres.
--
-- Esse é o número que serve de âncora: quem quiser conferir baixa o Diário da
-- data, extrai o texto, normaliza o espaço em branco e compara. O `sha256` dos
-- bytes continua guardado, porque registra o que foi lido naquele dia — mas
-- agora com o nome certo do que ele é.

ALTER TABLE edicoes
  ADD COLUMN sha256_texto CHAR(64) DEFAULT NULL
      COMMENT 'do texto extraído e normalizado. Estável entre downloads, ao contrário do sha256 dos bytes'
      AFTER sha256,
  ADD COLUMN caracteres INT UNSIGNED DEFAULT NULL
      COMMENT 'tamanho do texto normalizado, para conferência rápida'
      AFTER sha256_texto;

ALTER TABLE edicoes
  MODIFY COLUMN sha256 CHAR(64) DEFAULT NULL
      COMMENT 'dos bytes da cópia lida naquele dia. NÃO se reproduz: o IOERJ gera um PDF novo a cada requisição';


-- ========================================================================
-- 007-processo.sql
-- ========================================================================
-- O número do processo, e um índice para a vigência.
--
-- Rodar depois de `006-impressao-do-texto.sql`.
--
-- `processo` aparece em **91% das matérias**, e é a chave que liga edital,
-- contrato, aditivo e pagamento do mesmo objeto. Sem ele, cada ato é um ponto
-- solto; com ele, dá para seguir uma decisão do começo ao fim.
--
-- Dois formatos convivem: o SEI atual (`SEI-260003/010809/2024`) e o antigo
-- (`E-26/003.123/2010`), que ainda aparece nas edições de 2010 e 2013. A coluna
-- guarda como o ato escreveu, sem normalizar — normalizar formato de processo é
-- palpite sobre uma numeração que não é nossa.

ALTER TABLE atos
  ADD COLUMN processo VARCHAR(40) DEFAULT NULL
      COMMENT 'número do processo, como o ato escreve. Liga os atos do mesmo objeto'
      AFTER entidade_sistema,
  ADD KEY ix_processo (processo);


-- ========================================================================
-- 008-rotulo.sql
-- ========================================================================
-- O rótulo com que o Diário abre a matéria.
--
-- Rodar depois de `007-processo.sql`.
--
-- 84% das matérias não têm ato numerado. Sem esta coluna, a lista mostra
-- "Matéria de 22/09/2026" em linha após linha — informação nenhuma, repetida
-- vinte vezes por página.
--
-- O Diário já resolve isso sozinho: abre cada matéria com uma etiqueta —
-- "EXTRATO DE TERMO ADITIVO", "DESPACHO DO ORDENADOR DE DESPESAS",
-- "RETIFICAÇÃO". É a etiqueta dele, não uma inventada aqui.

ALTER TABLE atos
  ADD COLUMN rotulo VARCHAR(80) DEFAULT NULL
      COMMENT 'a etiqueta com que o Diário abre a matéria, quando não há ato numerado'
      AFTER cabecalho;


-- ========================================================================
-- 009-cabecalho-mais-longo.sql
-- ========================================================================
-- O cabeçalho cabia em 255 caracteres até uma instrução normativa de 378.
--
-- Não é caso raro que dá para ignorar: uma edição inteira, com 352 matérias,
-- deixou de carregar por causa de uma linha. O carregador grava cada edição numa
-- transação, o que é certo — meia edição no banco seria pior —, mas significa
-- que um campo apertado derruba tudo o que vem junto.
--
-- O extrator agora corta em 400. A coluna vai a 500 para que o corte dele seja
-- a única regra que decide, e não a largura da coluna: quando os dois limites
-- são iguais, quem bate primeiro é sorte.
--
-- O texto completo nunca esteve em risco. Vive em `ato_corpo`, e o cabeçalho é
-- derivado dele para efeito de título e de busca.

ALTER TABLE atos MODIFY COLUMN cabecalho VARCHAR(500) NULL
    COMMENT 'Bloco em caixa alta que abre a matéria. Cortado em 400 na extração.';


-- ========================================================================
-- 010-prazos.sql
-- ========================================================================
-- Os prazos dos instrumentos: contratos, convênios, acordos, termos aditivos.
--
-- Pedido do João em 2026-09-23: acordos e metas da SECTI têm data, a gestão
-- atual pode não saber o que foi combinado antes dela, e perder o prazo. O
-- Diário publica o extrato de cada instrumento com a vigência — é daí que sai
-- esta tabela, lida pelo `tools/doerj_prazos.py`.
--
-- Uma linha por INSTRUMENTO, e não por matéria: um único "EXTRATOS DE TERMOS"
-- empilha vários instrumentos, cada um com partes, objeto e prazo próprios.
--
-- O dado é público — é o extrato publicado. O painel que mostra os prazos é que
-- fica na área interna, porque o objetivo dele é avisar a gestão.

CREATE TABLE IF NOT EXISTS ato_prazo (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ato_id       VARCHAR(191) NOT NULL,
  ordem        SMALLINT UNSIGNED NOT NULL COMMENT 'Posição do instrumento dentro da matéria',
  instrumento  VARCHAR(300) DEFAULT NULL COMMENT 'Como o extrato o nomeia: "2º Termo Aditivo ao Contrato nº 001/2024"',
  partes       VARCHAR(500) DEFAULT NULL,
  objeto       VARCHAR(700) DEFAULT NULL,
  valor        VARCHAR(160) DEFAULT NULL COMMENT 'Como publicado. Texto, e não número: "Sem acréscimo de valores" também é valor',
  processo     VARCHAR(60)  DEFAULT NULL,
  assinatura   DATE DEFAULT NULL,
  inicio       DATE DEFAULT NULL,
  fim          DATE DEFAULT NULL,
  como         VARCHAR(40)  NOT NULL COMMENT 'De onde saiu o fim: datas explícitas, ou duração somada a qual início',
  PRIMARY KEY (id),
  KEY ix_ato (ato_id),
  KEY ix_fim (fim),
  CONSTRAINT fk_prazo_ato FOREIGN KEY (ato_id) REFERENCES atos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 011-identidade-da-publicacao.sql
-- ========================================================================
-- Uma republicação conserva o Id editorial do IOERJ, mas pertence a outra
-- edição. O Id é único dentro da edição, não no acervo inteiro.

ALTER TABLE atos
  DROP INDEX uq_ioerj,
  ADD UNIQUE KEY uq_edicao_ioerj (edicao_id, id_ioerj);


-- ========================================================================
-- 012-documentos-ocultados.sql
-- ========================================================================
-- Quantos documentos de pessoa (CPF, RG, ID funcional, endereço de autuado) o
-- `tools/lgpd.py` tirou desta matéria antes de ela chegar aqui (DP-17).
--
-- É a trilha de auditoria da LGPD: se alguém perguntar quanto dado pessoal
-- passou pelo portal, a resposta sai de um SUM, e não de "sei lá". O número
-- vem da extração; o documento em si nunca entra no banco.
ALTER TABLE atos
  ADD COLUMN documentos_ocultados SMALLINT UNSIGNED NOT NULL DEFAULT 0;


-- ========================================================================
-- 013-credito-linha.sql
-- ========================================================================
-- As linhas dos anexos de crédito suplementar (Fase 8), lidas pelo
-- `tools/doerj_creditos.py` pela geometria da página.
--
-- Uma linha por (programa de trabalho, natureza, fonte, valor) de um anexo.
-- `verificado` = a soma do anexo bateu ao centavo com o TOTAL impresso E o
-- anexo foi ligado ao decreto que declara esse total. Conta só o verificado:
-- anexo parcialmente publicado como imagem não bate, e número parcial com cara
-- de total é o pior resultado possível.
CREATE TABLE IF NOT EXISTS credito_linha (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  edicao_id   INT UNSIGNED NOT NULL,
  ato_id      VARCHAR(191) DEFAULT NULL COMMENT 'o decreto; nulo se não achou quem declara o total',
  anexo       TINYINT UNSIGNED NOT NULL COMMENT 'ordem do anexo na edição',
  tipo        ENUM('credito','modalidade','outro') NOT NULL,
  verificado  TINYINT(1) NOT NULL DEFAULT 0,
  pagina      SMALLINT UNSIGNED NOT NULL,
  programa    CHAR(22) NOT NULL COMMENT 'UO.função.subfunção.programa.ação',
  uo          CHAR(5) NOT NULL COMMENT 'unidade orçamentária; 40xxx é o sistema da SECTI',
  esfera      CHAR(1) DEFAULT NULL COMMENT 'F fiscal, S seguridade, I investimento',
  natureza    CHAR(4) NOT NULL COMMENT '3190 folha, 3390 custeio, 4490 investimento...',
  fonte       VARCHAR(12) DEFAULT NULL,
  sentido     ENUM('acrescimo','reducao') NOT NULL,
  valor       DECIMAL(15,2) NOT NULL,
  PRIMARY KEY (id),
  KEY k_edicao (edicao_id),
  KEY k_uo (uo, verificado),
  KEY k_ato (ato_id),
  CONSTRAINT fk_credito_edicao FOREIGN KEY (edicao_id) REFERENCES edicoes (id) ON DELETE CASCADE,
  CONSTRAINT fk_credito_ato FOREIGN KEY (ato_id) REFERENCES atos (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 014-pasta-titular.sql
-- ========================================================================
-- Quem estava à frente de cada pasta, e com que nome a pasta aparecia, lido da
-- capa do Diário pelo `tools/doerj_titulares.py --gravar` (lente 2).
--
-- Uma linha por (edição lida, pasta). Não é período: a capa diz "neste dia,
-- esta pasta tinha este titular", e juntar dias em períodos é trabalho da
-- página, que mostra também os meses em que a pasta não aparece na capa.
CREATE TABLE IF NOT EXISTS pasta_titular (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  data_pub  DATE NOT NULL,
  pasta     VARCHAR(255) NOT NULL COMMENT 'como a capa escreve',
  titular   VARCHAR(255) NOT NULL,
  interino  TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY k_data (data_pub),
  KEY k_pasta (pasta(60))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A lente 2 conta atos por vinculada, ano e tipo. Sem este índice a contagem
-- varre 447 mil linhas (3,5 s); com ele, lê só o índice.
ALTER TABLE atos ADD KEY ix_entidade_data (entidade_sistema, data_pub, tipo);


-- ========================================================================
-- 015-pessoal.sql
-- ========================================================================
-- Observatório de nomeações e exonerações (Fase 1: candidatos).
-- Spec: docs/superpowers/specs/2026-10-19-observatorio-pessoal-design.md
--
-- Uma linha por DECISÃO dentro de uma matéria, não por matéria: a mesma matéria
-- reúne decisões de vários órgãos. `tools/doerj_pessoal.py` gera os candidatos;
-- ninguém é "conferido" sem revisão humana (Fase 2).
--
-- `chave` é determinística (matéria + ordem + tipo + pessoa + trecho), então
-- reimportar não duplica. Se o trecho mudar, a chave muda: entra como candidato
-- novo e a linha antiga fica para a Fase 2 marcar como substituída.
--
-- Pessoa guardada só pelo nome do ato público. CPF, identidade e ID funcional
-- não entram (o extrator já os mascara antes da gravação).
CREATE TABLE IF NOT EXISTS pessoal_decisao (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  chave          CHAR(40) NOT NULL COMMENT 'sha1 determinístico; barra duplicata na reimportação',
  id_ioerj       VARCHAR(40) NOT NULL,
  data_pub       DATE NOT NULL,
  pagina_materia SMALLINT UNSIGNED DEFAULT NULL COMMENT 'página onde a MATÉRIA começa; a da decisão exata fica para a Fase 2',
  ordem          SMALLINT UNSIGNED NOT NULL COMMENT 'posição da decisão dentro da matéria; há matérias com mais de 300',
  tipo           ENUM('nomeacao','exoneracao','sem_efeito','retificacao') NOT NULL,
  pessoa         VARCHAR(255) DEFAULT NULL COMMENT 'nulo em decisão coletiva: nunca assumir pessoa pelo decreto',
  cargo          VARCHAR(255) DEFAULT NULL,
  simbolo        VARCHAR(20)  DEFAULT NULL,
  orgao_publica  VARCHAR(255) DEFAULT NULL COMMENT 'quem publica',
  orgao_cargo    VARCHAR(255) DEFAULT NULL COMMENT 'órgão do cargo; campo distinto de quem publica',
  transferencia  TINYINT(1) NOT NULL DEFAULT 0,
  pendencia      ENUM('anexo','pessoa') DEFAULT NULL COMMENT 'anexo: ler o anexo; pessoa: nome não resolvido',
  evidencia      TEXT NOT NULL,
  estado         ENUM('candidato','conferido','rejeitado','substituido') NOT NULL DEFAULT 'candidato',
  versao         INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'controle de concorrência da Fase 2',
  criado_em      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_chave (chave),
  KEY ix_data (data_pub),
  KEY ix_estado (estado, data_pub)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 016-pessoal-revisao.sql
-- ========================================================================
-- Observatório de pessoal (Fase 2): identidade da pessoa e auditoria da revisão.
-- Spec: docs/superpowers/specs/2026-10-19-observatorio-pessoal-design.md
--
-- `pessoa_chave` é o vínculo de identidade REVISÁVEL: um código interno que o
-- revisor escolhe para dizer "estas decisões são da mesma pessoa". Nome igual não
-- funde ninguém sozinho. Sem chave, a decisão conferida não conta como pessoa
-- distinta confirmada (o painel mostra quantas ficaram assim). Nunca CPF,
-- identidade nem ID funcional: a política do projeto é não os guardar.
ALTER TABLE pessoal_decisao
  ADD COLUMN pessoa_chave VARCHAR(60) DEFAULT NULL
    COMMENT 'código interno da identidade, definido por revisor' AFTER pessoa,
  ADD KEY ix_pessoa_chave (pessoa_chave);

-- Cada alteração de uma decisão deixa uma linha aqui: quem, quando, o quê e por
-- quê, com os campos antes e depois. Nada é apagado; correção também é histórico.
CREATE TABLE IF NOT EXISTS pessoal_auditoria (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  decisao_id    INT UNSIGNED NOT NULL,
  autor         VARCHAR(100) NOT NULL COMMENT 'REMOTE_USER do servidor, nunca parâmetro do visitante',
  acao          ENUM('conferir','rejeitar','corrigir') NOT NULL,
  justificativa TEXT NOT NULL,
  anterior      TEXT NOT NULL COMMENT 'JSON com os campos e o estado antes',
  novo          TEXT NOT NULL COMMENT 'JSON com os campos e o estado depois',
  versao_nova   INT UNSIGNED NOT NULL,
  criado_em     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_decisao (decisao_id),
  CONSTRAINT fk_auditoria_decisao FOREIGN KEY (decisao_id)
    REFERENCES pessoal_decisao (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 017-pessoal-anexo.sql
-- ========================================================================
-- Observatório de pessoal: linhas de anexo, papel por anexo e ID funcional.
-- Spec: docs/superpowers/specs/2026-10-19-observatorio-pessoal-design.md
--
-- DECISÃO DE 2026-10-20 (usuário): a área restrita do observatório PODE guardar o ID
-- funcional do servidor, para ligar a mesma pessoa entre decretos. É exceção ao RNF-11 e
-- vale só para estas tabelas. Nunca nas tabelas públicas (`atos`, `ato_corpo`): o texto
-- público continua com "[ID omitido]". CPF e RG continuam fora: o Diário de pessoal não os
-- traz, e eles não ajudam a identificar ninguém além do que o ID já faz.
--
-- `id_funcional` é do servidor da decisão (nunca do "anteriormente ocupado por").
ALTER TABLE pessoal_decisao
  ADD COLUMN id_funcional VARCHAR(20) DEFAULT NULL
    COMMENT 'ID funcional do servidor da decisão; só área restrita' AFTER pessoa_chave,
  ADD KEY ix_id_funcional (id_funcional);

-- Uma linha por servidor de uma tabela de anexo. O papel NÃO mora aqui: vem de
-- `pessoal_anexo_papel`, definido por um revisor para o anexo inteiro.
CREATE TABLE IF NOT EXISTS pessoal_anexo_linha (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  chave          CHAR(40) NOT NULL COMMENT 'sha1 determinístico; barra duplicata na reimportação',
  id_ioerj       VARCHAR(40) NOT NULL,
  data_pub       DATE NOT NULL,
  pagina_materia SMALLINT UNSIGNED DEFAULT NULL,
  anexo          VARCHAR(12) NOT NULL COMMENT 'I, II, III, ÚNICO...',
  ordem          SMALLINT UNSIGNED NOT NULL,
  pessoa         VARCHAR(255) NOT NULL,
  id_funcional   VARCHAR(20) DEFAULT NULL,
  cargo          VARCHAR(255) DEFAULT NULL,
  simbolo        VARCHAR(20) DEFAULT NULL,
  criado_em      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_chave (chave),
  KEY ix_anexo (id_ioerj, anexo),
  KEY ix_id_funcional (id_funcional),
  KEY ix_data (data_pub)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- O que as linhas de um anexo significam, dito por um revisor lendo o artigo do decreto.
-- Sem linha aqui, o papel é "indefinido" e as linhas não entram em total nenhum.
CREATE TABLE IF NOT EXISTS pessoal_anexo_papel (
  id_ioerj      VARCHAR(40) NOT NULL,
  anexo         VARCHAR(12) NOT NULL,
  papel         ENUM('nomeacao','exoneracao','transferencia','outro') NOT NULL,
  autor         VARCHAR(100) NOT NULL COMMENT 'REMOTE_USER do servidor',
  justificativa TEXT NOT NULL,
  versao        INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'controle de concorrência',
  atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_ioerj, anexo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pessoal_anexo_papel_hist (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_ioerj      VARCHAR(40) NOT NULL,
  anexo         VARCHAR(12) NOT NULL,
  autor         VARCHAR(100) NOT NULL,
  papel_antes   VARCHAR(20) DEFAULT NULL,
  papel_depois  VARCHAR(20) NOT NULL,
  justificativa TEXT NOT NULL,
  versao_nova   INT UNSIGNED NOT NULL,
  criado_em     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_anexo (id_ioerj, anexo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 018-credito-decreto.sql
-- ========================================================================
-- O decreto que abre crédito (suplementar, especial ou extraordinário), lido do TEXTO pelo `tools/doerj_credito_decretos.py`.
-- Spec: docs/superpowers/specs/2026-10-22-credito-suplementar-design.md.
--
-- O dinheiro que entra em conta continua sendo o das linhas verificadas de `credito_linha` (anexo). Aqui fica o que o decreto DIZ:
-- o valor declarado, se é para uma entidade ou para "diversos órgãos", o fundamento da compensação como publicado (itens do art. 120 da
-- Lei Estadual nº 287/1979: o decreto não diz o que cada item é, e a ferramenta não inventa), as palavras que o próprio decreto usa
-- na frase da compensação, a lei orçamentária e os processos SEI.
CREATE TABLE IF NOT EXISTS credito_decreto (
  ato_id                 VARCHAR(191) NOT NULL,
  numero                 VARCHAR(12) NOT NULL,
  data_decreto           DATE DEFAULT NULL,
  tipo_credito           ENUM('suplementar','especial','extraordinario') NOT NULL,
  beneficiario           VARCHAR(300) NOT NULL COMMENT 'como no título: "DIVERSOS ÓRGÃOS E ENTIDADES ESTADUAIS" ou a entidade',
  e_global               TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'vale para vários órgãos: o detalhe por unidade está no anexo',
  valor_declarado        DECIMAL(15,2) DEFAULT NULL COMMENT 'o valor do artigo 1º, como o decreto declara',
  valor_modalidades      DECIMAL(15,2) DEFAULT NULL COMMENT 'alteração de modalidade de aplicação, quando o decreto faz; não é crédito',
  altera_decreto         VARCHAR(12) DEFAULT NULL COMMENT 'decreto cujo anexo este altera, quando altera',
  compensacao_itens      VARCHAR(40) DEFAULT NULL COMMENT 'itens citados, como publicados: "1,2,3"',
  compensacao_fundamento VARCHAR(200) DEFAULT NULL,
  compensacao_palavras   VARCHAR(200) DEFAULT NULL COMMENT 'o que o decreto escreve na frase: anulacao, excesso_de_arrecadacao, superavit...',
  lei_orcamentaria       VARCHAR(20) DEFAULT NULL,
  processos              VARCHAR(300) DEFAULT NULL,
  PRIMARY KEY (ato_id),
  KEY k_data (data_decreto),
  CONSTRAINT fk_credito_decreto_ato FOREIGN KEY (ato_id) REFERENCES atos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 019-credito-programa.sql
-- ========================================================================
-- O nome de cada programa de trabalho / ação dos anexos de crédito, lido do TEXTO dos decretos por `tools/doerj_credito_nomes.py`.
-- O anexo traz só o código (UO.função.subfunção.programa.ação); o nome impresso vem logo depois dele no texto, abreviado como o Diário imprime.
-- `ocorrencias` / `de_total`: quantas vezes o nome escolhido aparece entre todas as ocorrências do código (nome firme = os dois números próximos).
CREATE TABLE IF NOT EXISTS credito_programa (
  programa    CHAR(22) NOT NULL,
  nome        VARCHAR(160) NOT NULL,
  ocorrencias INT UNSIGNED NOT NULL DEFAULT 1,
  de_total    INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (programa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 020-credito-anexo.sql
-- ========================================================================
-- O total que cada anexo de crédito IMPRIME ("TOTAL 313.376.410,12 313.376.410,12"), lido de `tools/doerj_creditos.py`.
-- Sem ele a página do decreto não consegue mostrar a conta inteira: valor declarado × total impresso × soma das linhas lidas.
-- `verificado` é o resultado do leitor: a soma das linhas bateu com os dois totais impressos, ao centavo.
CREATE TABLE IF NOT EXISTS credito_anexo (
  edicao_id       INT UNSIGNED NOT NULL,
  anexo           TINYINT UNSIGNED NOT NULL COMMENT 'ordem do anexo na edição (a mesma de credito_linha.anexo)',
  ato_id          VARCHAR(191) DEFAULT NULL COMMENT 'o decreto; nulo se não achou quem declara o total',
  tipo            ENUM('credito','modalidade','outro') NOT NULL,
  pagina_total    SMALLINT UNSIGNED NOT NULL,
  total_acrescimo DECIMAL(15,2) NOT NULL,
  total_reducao   DECIMAL(15,2) DEFAULT NULL,
  verificado      TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (edicao_id, anexo),
  KEY k_ato (ato_id),
  CONSTRAINT fk_credito_anexo_edicao FOREIGN KEY (edicao_id) REFERENCES edicoes (id) ON DELETE CASCADE,
  CONSTRAINT fk_credito_anexo_ato FOREIGN KEY (ato_id) REFERENCES atos (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 021-credito-uo.sql
-- ========================================================================
-- O nome do órgão (unidade orçamentária) de cada código "UO" dos anexos de crédito, lido do TEXTO dos decretos por `tools/doerj_credito_nomes.py`.
-- O anexo traz só o código da UO ("14010"); o nome vem como cabeçalho no texto. Mesmo critério de `credito_programa`: o nome mais frequente.
CREATE TABLE IF NOT EXISTS credito_uo (
  uo          CHAR(5) NOT NULL,
  nome        VARCHAR(160) NOT NULL,
  ocorrencias INT UNSIGNED NOT NULL DEFAULT 1,
  de_total    INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (uo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 022-credito-fonte.sql
-- ========================================================================
-- O nome de cada fonte de recurso dos anexos de crédito, lido da legenda "FONTE 1.500.100 - Ordinários Provenientes de Impostos" que o Diário imprime
-- no fim do anexo, por `tools/doerj_credito_nomes.py`. Mesmo critério de `credito_programa`: o nome mais frequente entre as ocorrências do código.
CREATE TABLE IF NOT EXISTS credito_fonte (
  fonte       VARCHAR(12) NOT NULL,
  nome        VARCHAR(160) NOT NULL,
  ocorrencias INT UNSIGNED NOT NULL DEFAULT 1,
  de_total    INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (fonte)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 023-credito-leitura.sql
-- ========================================================================
-- Como cada linha do anexo foi lida: 'texto' (do texto do PDF), 'ocr' (de figura embutida na página, por OCR) ou 'ocr_corrigida' (OCR com um dígito
-- trocado por outro parecido porque só essa troca fechava o total impresso). OCR nunca aprova sozinho: o anexo só vale se a soma bater, ao centavo,
-- com o total que ele imprime em texto. Ver `tools/doerj_creditos_ocr.py`.
ALTER TABLE credito_linha ADD COLUMN leitura ENUM('texto','ocr','ocr_corrigida') NOT NULL DEFAULT 'texto' AFTER valor;


-- ========================================================================
-- 024-contratacoes.sql
-- ========================================================================
-- Derivados do texto do DOERJ; não são cadastro de execução contratual.
-- Carregar com tools/doerj_contratacoes.py. Não modifica ato_prazo.
CREATE TABLE IF NOT EXISTS contratacao_instrumento (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ato_id VARCHAR(191) NOT NULL,
  ordem SMALLINT UNSIGNED NOT NULL,
  tipo VARCHAR(20) NOT NULL,
  numero VARCHAR(60) DEFAULT NULL,
  instrumento VARCHAR(300) NOT NULL,
  partes VARCHAR(500) DEFAULT NULL,
  objeto VARCHAR(700) DEFAULT NULL,
  valor VARCHAR(160) DEFAULT NULL,
  processo VARCHAR(100) DEFAULT NULL,
  assinatura DATE DEFAULT NULL,
  inicio DATE DEFAULT NULL,
  fim DATE DEFAULT NULL,
  como VARCHAR(60) NOT NULL,
  rescisao TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY ux_contratacao_ato (ato_id, ordem),
  KEY ix_contratacao_processo (processo),
  KEY ix_contratacao_fim (fim),
  CONSTRAINT fk_contratacao_ato FOREIGN KEY (ato_id) REFERENCES atos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS licitacao_publicacao (
  ato_id VARCHAR(191) NOT NULL PRIMARY KEY,
  fase VARCHAR(30) NOT NULL,
  modalidade VARCHAR(30) DEFAULT NULL,
  numero VARCHAR(60) DEFAULT NULL,
  processo VARCHAR(100) DEFAULT NULL,
  objeto VARCHAR(700) DEFAULT NULL,
  trecho VARCHAR(1000) NOT NULL,
  KEY ix_licitacao_processo (processo),
  KEY ix_licitacao_fase (fase),
  CONSTRAINT fk_licitacao_ato FOREIGN KEY (ato_id) REFERENCES atos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 025-radar.sql
-- ========================================================================
-- Radar de projetos de lei de CT&I nas Câmaras Municipais (derivados; não tocam `atos`).
-- Carregar com tools/doerj_radar.py. Fonte: API do SAPL de cada Câmara.
CREATE TABLE IF NOT EXISTS radar_camara (
  codigo_ibge CHAR(7) NOT NULL PRIMARY KEY,
  municipio VARCHAR(80) NOT NULL,
  sistema VARCHAR(20) NOT NULL,
  url VARCHAR(200) DEFAULT NULL,
  total_materias INT UNSIGNED DEFAULT NULL,
  ultima_coleta DATETIME DEFAULT NULL,
  erro VARCHAR(300) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS radar_projeto (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  codigo_ibge CHAR(7) NOT NULL,
  materia_id INT UNSIGNED NOT NULL,
  tipo VARCHAR(80) NOT NULL,
  numero INT UNSIGNED DEFAULT NULL,
  ano SMALLINT UNSIGNED DEFAULT NULL,
  data_apresentacao DATE NOT NULL,
  ementa TEXT NOT NULL,
  temas VARCHAR(400) NOT NULL,
  termos VARCHAR(400) NOT NULL,
  quadrante VARCHAR(4) DEFAULT NULL,
  estagio VARCHAR(12) NOT NULL,
  status_texto VARCHAR(300) DEFAULT NULL,
  ultimo_local VARCHAR(200) DEFAULT NULL,
  ultima_tramitacao DATE DEFAULT NULL,
  passou_ccj TINYINT(1) NOT NULL DEFAULT 0,
  na_ccj TINYINT(1) NOT NULL DEFAULT 0,
  url_materia VARCHAR(300) NOT NULL,
  url_texto VARCHAR(500) DEFAULT NULL,
  primeira_coleta DATE NOT NULL,
  estagio_anterior VARCHAR(12) DEFAULT NULL,
  mudou_em DATE DEFAULT NULL,
  UNIQUE KEY ux_radar_projeto (codigo_ibge, materia_id),
  KEY ix_radar_estagio (estagio),
  KEY ix_radar_data (data_apresentacao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS radar_projeto_autor (
  projeto_id INT UNSIGNED NOT NULL,
  nome VARCHAR(160) NOT NULL,
  tipo_autor VARCHAR(80) NOT NULL DEFAULT '',
  KEY ix_radar_autor_projeto (projeto_id),
  CONSTRAINT fk_radar_autor_projeto FOREIGN KEY (projeto_id) REFERENCES radar_projeto(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS radar_secretaria (
  codigo_ibge CHAR(7) NOT NULL PRIMARY KEY,
  orgao VARCHAR(200) NOT NULL,
  tipo_unidade VARCHAR(60) DEFAULT NULL,
  email VARCHAR(190) DEFAULT NULL,
  telefone VARCHAR(120) DEFAULT NULL,
  site VARCHAR(400) DEFAULT NULL,
  tipo_contato VARCHAR(30) DEFAULT NULL,
  titular VARCHAR(160) DEFAULT NULL,
  fonte_url VARCHAR(500) DEFAULT NULL,
  contato_url VARCHAR(500) DEFAULT NULL,
  obtido_em DATE DEFAULT NULL,
  contato_confirmado TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 026-radar-alerta.sql
-- ========================================================================
-- Projetos do radar já incluídos em algum e-mail de alerta (tools/doerj_radar.py --alertar).
CREATE TABLE IF NOT EXISTS radar_alerta (
  projeto_id INT UNSIGNED NOT NULL PRIMARY KEY,
  enviado_em DATETIME NOT NULL,
  CONSTRAINT fk_radar_alerta_projeto FOREIGN KEY (projeto_id) REFERENCES radar_projeto(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 027-radar-partido.sql
-- ========================================================================
-- Partido do autor (sigla vigente na data de apresentação), lido da filiação do SAPL.
ALTER TABLE radar_projeto_autor ADD COLUMN partido VARCHAR(30) DEFAULT NULL;


-- ========================================================================
-- 028-radar-data-opcional.sql
-- ========================================================================
-- Algumas Câmaras não publicam a data de apresentação (ex.: Nova Iguaçu): NULL em vez de uma data inventada.
ALTER TABLE radar_projeto MODIFY data_apresentacao DATE DEFAULT NULL;


-- ========================================================================
-- 029-radar-materia-id.sql
-- ========================================================================
-- Ids de sistemas externos podem passar de 32 bits (ex.: idProjeto de 11 dígitos do Domino do Rio).
ALTER TABLE radar_projeto MODIFY materia_id BIGINT UNSIGNED NOT NULL;


-- ========================================================================
-- 030-radar-nivel.sql
-- ========================================================================
-- Nível da proposta (estruturante | relacionado | fora), procedência da classificação e justificativa da revisão.
-- Os quadrantes passam aos eixos do Mapa de CT&I: dig, pes, ino, set (spec 2026-10-23-radar-estruturantes).
ALTER TABLE radar_projeto
  ADD COLUMN nivel VARCHAR(14) NOT NULL DEFAULT 'relacionado',
  ADD COLUMN classificacao VARCHAR(10) NOT NULL DEFAULT 'automatica',
  ADD COLUMN justificativa VARCHAR(300) DEFAULT NULL,
  ADD KEY ix_radar_nivel (nivel);
UPDATE radar_projeto SET quadrante = CASE quadrante WHEN 'ia' THEN 'dig' WHEN 'eco' THEN 'ino' WHEN 'cid' THEN 'set' WHEN 'bio' THEN 'set' ELSE quadrante END;
UPDATE radar_projeto SET nivel = 'fora' WHERE quadrante IS NULL;


-- ========================================================================
-- 031-radar-secti.sql
-- ========================================================================
-- Contexto para leitura da SECTI-RJ: subtema, setor, perfil e motivo curto.
ALTER TABLE radar_projeto
  ADD COLUMN subtema VARCHAR(32) DEFAULT NULL,
  ADD COLUMN perfil VARCHAR(12) DEFAULT NULL,
  ADD COLUMN perfil_motivo VARCHAR(300) DEFAULT NULL;


-- ========================================================================
-- 032-radar-setor-secti.sql
-- ========================================================================
-- Especialização econômica do Diagnóstico do Mapa, quando identificável na ementa.
-- O setor não determina inclusão no radar; a regra também exige vínculo concreto com CT&I.
ALTER TABLE radar_projeto
  ADD COLUMN setor_secti VARCHAR(32) DEFAULT NULL;


-- ========================================================================
-- 033-acordos.sql
-- ========================================================================
-- Convênios, cooperações, acordos e protocolos do sistema SECTI, derivados do texto do DOERJ.
-- Carregar com tools/doerj_acordos.py. Fonte: extrato do instrumento ou portaria de gestor/coordenador.
CREATE TABLE IF NOT EXISTS acordo_instrumento (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ato_id VARCHAR(191) NOT NULL,
  ordem SMALLINT UNSIGNED NOT NULL,
  fonte VARCHAR(10) NOT NULL,
  tipo VARCHAR(10) NOT NULL,
  numero VARCHAR(60) DEFAULT NULL,
  instrumento VARCHAR(300) NOT NULL,
  partes VARCHAR(500) DEFAULT NULL,
  parceiro VARCHAR(300) NOT NULL,
  tipo_parceiro VARCHAR(12) NOT NULL,
  municipio VARCHAR(80) DEFAULT NULL,
  processo VARCHAR(100) DEFAULT NULL,
  objeto VARCHAR(700) DEFAULT NULL,
  assinatura DATE DEFAULT NULL,
  inicio DATE DEFAULT NULL,
  fim DATE DEFAULT NULL,
  como VARCHAR(60) DEFAULT NULL,
  UNIQUE KEY ux_acordo_ato (ato_id, ordem),
  KEY ix_acordo_municipio (municipio),
  CONSTRAINT fk_acordo_ato FOREIGN KEY (ato_id) REFERENCES atos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 034-entidade-cargo.sql
-- ========================================================================
-- A entidade de cada cargo nomeado ou exonerado numa matéria, pela hierarquia.
-- Carregar com tools/doerj_entidade_cargo.py.
--
-- `atos.entidade_sistema` guarda uma entidade só por matéria, e uma lista do
-- Governador ou da Casa Civil nomeia gente de várias pastas: em 2026 a nomeação
-- e a exoneração da secretária de CT&I ficaram "faetec" e "cecierj" e sumiam do
-- filtro "SECTI". Aqui cada matéria tem uma linha por entidade dos cargos que
-- ela decide. O órgão do cargo vem de `_orgao_do_cargo()` (tools/doerj_pessoal.py):
-- ente vinculado vale mais que a secretaria que o supervisiona.
--
-- Sem nome de pessoa, cargo ou trecho: só matéria, entidade e quantas decisões.
-- A página pública usa isto para filtrar; quem foi nomeado continua no texto da
-- matéria, que já é público.
CREATE TABLE IF NOT EXISTS ato_entidade_cargo (
  ato_id   VARCHAR(191) NOT NULL,
  entidade VARCHAR(20)  NOT NULL COMMENT 'chave de Acervo::ENTIDADES; subsecretarias contam como secti',
  decisoes SMALLINT UNSIGNED NOT NULL COMMENT 'decisões da matéria com cargo dessa entidade',
  PRIMARY KEY (ato_id, entidade),
  KEY ix_entidade_cargo (entidade),
  CONSTRAINT fk_entidade_cargo_ato FOREIGN KEY (ato_id) REFERENCES atos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 035-contratacao-empresa.sql
-- ========================================================================
-- Empresa nomeada em cada instrumento (/contratos) e em cada publicação de licitação (/licitacoes).
-- Carregar com tools/doerj_contratacoes.py (a mesma carga das duas tabelas da 024).
--
-- Derivado do texto do DOERJ: o nome é o que o extrato escreve e o CNPJ só vale com
-- dígitos verificadores corretos. `origem_cnpj` diz de onde veio o número:
--   texto   = escrito no extrato ou na publicação
--   razao   = achado pela razão social na base da Receita (fase 4; correspondência única)
--   manual  = conferido por uma pessoa
-- Sem CNPJ, a chave da empresa é o nome normalizado.
CREATE TABLE IF NOT EXISTS contratacao_empresa (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ato_id VARCHAR(191) NOT NULL,
  fonte VARCHAR(12) NOT NULL COMMENT 'instrumento ou licitacao',
  ordem SMALLINT UNSIGNED NOT NULL COMMENT 'ordem do instrumento na matéria, ou da empresa na publicação',
  papel VARCHAR(20) NOT NULL COMMENT 'contratada, adjudicataria, favorecida',
  nome VARCHAR(300) NOT NULL,
  nome_normalizado VARCHAR(300) NOT NULL,
  cnpj CHAR(14) DEFAULT NULL,
  origem_cnpj VARCHAR(10) DEFAULT NULL,
  UNIQUE KEY ux_empresa_ato (ato_id, fonte, ordem),
  KEY ix_empresa_cnpj (cnpj),
  KEY ix_empresa_nome (nome_normalizado(120)),
  CONSTRAINT fk_empresa_ato FOREIGN KEY (ato_id) REFERENCES atos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 036-empresa-cnpj-razao.sql
-- ========================================================================
-- CNPJ achado pela razão social na base aberta da Receita (fase 4). Fica à parte de `contratacao_empresa`
-- porque a carga diária apaga e regrava a janela recente; a página junta as duas pelo `nome_normalizado`
-- (cnpj efetivo = o do texto, senão o desta tabela). Carregar com tools/doerj_cnpj_razao.py.
-- Só pessoa jurídica: nenhum sócio, nenhum CPF.
CREATE TABLE IF NOT EXISTS empresa_cnpj_razao (
  nome_normalizado VARCHAR(300) NOT NULL PRIMARY KEY,
  cnpj CHAR(14) DEFAULT NULL COMMENT 'NULL = sem correspondência única, à espera de conferência',
  razao_receita VARCHAR(300) DEFAULT NULL,
  situacao VARCHAR(20) DEFAULT NULL,
  uf CHAR(2) DEFAULT NULL,
  criterio VARCHAR(30) NOT NULL COMMENT 'única, única ativa, ambígua, sem correspondência, sem matriz',
  candidatos SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  origem VARCHAR(10) NOT NULL DEFAULT 'razao' COMMENT 'razao, aproximada (nome limpo ou mesmas palavras; pede conferência) ou manual (vence as automáticas)',
  edicao VARCHAR(10) NOT NULL COMMENT 'edição da base da Receita, AAAA-MM',
  KEY ix_empresa_cnpj_razao (cnpj)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 037-empresa-vinculo.sql
-- ========================================================================
-- Cadastro na Receita e vínculos entre contratadas (fase 5 do plano de empresas; DP-22, decidida em 24/11/2026).
-- Calculado localmente por tools/receita_vinculos.py e gravado por tools/doerj_vinculos.py, que substitui tudo
-- numa transação a cada edição da base da Receita.
--
-- Tudo pela raiz do CNPJ (8 dígitos): matriz e filiais são a mesma empresa. Só pessoa jurídica: o tipo do
-- vínculo, nunca o nome do sócio, o CPF, o endereço, o telefone ou o e-mail. A página diz "vínculo detectado",
-- indício para verificação, não prova de irregularidade.
CREATE TABLE IF NOT EXISTS empresa_receita (
  raiz CHAR(8) NOT NULL PRIMARY KEY,
  abertura DATE DEFAULT NULL COMMENT 'início da atividade da matriz',
  situacao VARCHAR(20) DEFAULT NULL COMMENT 'situação cadastral da matriz',
  uf CHAR(2) DEFAULT NULL,
  razao_social VARCHAR(300) DEFAULT NULL COMMENT 'de hoje; diferente do nome no Diário indica troca de nome com o mesmo CNPJ',
  cnae CHAR(7) DEFAULT NULL COMMENT 'CNAE principal da matriz',
  data_situacao DATE DEFAULT NULL COMMENT 'desde quando vale a situação (ex.: data da baixa)',
  edicao VARCHAR(10) NOT NULL COMMENT 'edição da base da Receita, AAAA-MM'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS empresa_vinculo (
  raiz_a CHAR(8) NOT NULL COMMENT 'a menor das duas raízes',
  raiz_b CHAR(8) NOT NULL,
  tipo VARCHAR(12) NOT NULL COMMENT 'socio, sociedade, endereco, telefone, email',
  edicao VARCHAR(10) NOT NULL,
  PRIMARY KEY (raiz_a, raiz_b, tipo),
  KEY ix_vinculo_b (raiz_b)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- O que explica cada vínculo, SÓ PARA A ÁREA RESTRITA (/interno/?p=empresas): nome do sócio, CPF mascarado como a
-- Receita publica e qualificação em cada empresa, ou o endereço, telefone ou e-mail em comum. Nenhuma página
-- pública lê esta tabela (decisão do usuário de 24/11/2026).
CREATE TABLE IF NOT EXISTS empresa_vinculo_detalhe (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  raiz_a CHAR(8) NOT NULL,
  raiz_b CHAR(8) NOT NULL,
  tipo VARCHAR(12) NOT NULL,
  detalhe VARCHAR(500) NOT NULL,
  KEY ix_detalhe_par (raiz_a, raiz_b)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 038-siga.sql
-- ========================================================================
-- Portal de Compras do Estado (SIGA, compras.rj.gov.br): extrações diárias públicas de contratos e sanções,
-- baixadas pelo cron (tools/doerj_siga.py). Verificado em 25/11/2026: CONTRATOS.zip (CONTRATOS.CSV, 131 mil
-- contratos desde 2011, 98% com CPF/CNPJ) e SANCOES.zip (SANCOES.CSV), latin-1, separador ';', sem login.
--
-- Serve de ponto de checagem do que o Diário publica: o CNPJ do fornecedor pelo mesmo processo e as sanções.
-- Fornecedor pessoa física (CPF) não entra: nem o número nem a linha.
CREATE TABLE IF NOT EXISTS siga_contrato (
  codigo INT UNSIGNED NOT NULL PRIMARY KEY COMMENT 'Código do Contrato no SIGA',
  contratacao VARCHAR(20) DEFAULT NULL,
  processo VARCHAR(60) DEFAULT NULL COMMENT 'como o SIGA escreve',
  processo_digitos VARCHAR(40) DEFAULT NULL COMMENT 'só os dígitos, para cruzar com o Diário',
  unidade VARCHAR(120) DEFAULT NULL,
  fornecedor VARCHAR(300) NOT NULL,
  nome_normalizado VARCHAR(300) NOT NULL,
  cnpj CHAR(14) NOT NULL,
  status VARCHAR(30) DEFAULT NULL,
  data_contratacao DATE DEFAULT NULL,
  inicio DATE DEFAULT NULL,
  fim DATE DEFAULT NULL,
  valor_total DECIMAL(16,2) DEFAULT NULL,
  valor_pago DECIMAL(16,2) DEFAULT NULL,
  data_pub_doerj DATE DEFAULT NULL,
  KEY ix_siga_processo (processo_digitos),
  KEY ix_siga_cnpj (cnpj),
  KEY ix_siga_nome (nome_normalizado(120))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS siga_sancao (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  cnpj CHAR(14) NOT NULL,
  fornecedor VARCHAR(300) NOT NULL,
  enquadramento VARCHAR(200) DEFAULT NULL COMMENT 'base legal e tipo: multa, advertência, suspensão, impedimento...',
  processo VARCHAR(60) DEFAULT NULL,
  efetivacao DATE DEFAULT NULL,
  inicio DATE DEFAULT NULL,
  fim DATE DEFAULT NULL,
  motivo VARCHAR(300) DEFAULT NULL,
  orgao VARCHAR(200) DEFAULT NULL COMMENT 'órgão ou entidade que aplicou',
  status VARCHAR(30) DEFAULT NULL COMMENT 'Vigente, Decorrido, Multado, Advertido...',
  KEY ix_sancao_cnpj (cnpj)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data de cada extração carregada: a página diz de quando é o dado, e a carga não troca dado bom por arquivo ruim.
CREATE TABLE IF NOT EXISTS siga_extracao (
  arquivo VARCHAR(40) NOT NULL PRIMARY KEY,
  data_extracao DATE NOT NULL,
  linhas INT UNSIGNED NOT NULL,
  carregado_em DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 039-cnpj-divergente.sql
-- ========================================================================
-- O CNPJ escrito no Diário nem sempre é o da empresa. Conferência de 25/11/2026: a Polícia Militar publicou o
-- próprio CNPJ depois do nome de várias contratadas (Clínica da Gávea, Pães do Léo...); a FUSPOM escreveu para a
-- Hospinova o CNPJ da Avante Brasil; a SEAP escreveu para a Strella o CNPJ da Verona. Agrupar por esse número
-- juntava empresas diferentes na mesma ficha.
--
-- tools/doerj_siga.py (cron diário) e tools/doerj_vinculos.py conferem o CNPJ do texto contra o titular na
-- Receita (empresa_receita) e os nomes do SIGA. Se o nome não bate com nenhum, o número sai de `cnpj` (a empresa
-- não é juntada a ele) e fica aqui, com o titular, para a ficha avisar: erro de publicação ou troca de nome.
ALTER TABLE contratacao_empresa
  ADD COLUMN cnpj_divergente CHAR(14) DEFAULT NULL COMMENT 'CNPJ publicado no Diário que na Receita é de outro titular',
  ADD COLUMN razao_do_cnpj VARCHAR(300) DEFAULT NULL COMMENT 'titular desse CNPJ na Receita (ou no SIGA)',
  ADD KEY ix_empresa_divergente (cnpj_divergente);


-- ========================================================================
-- 040-empresa-socio.sql
-- ========================================================================
-- Sócios pessoa física das contratadas (base aberta da Receita), para o cruzamento com servidores e ex-servidores.
-- SÓ A ÁREA RESTRITA LÊ ESTA TABELA (/interno/?p=servidores; decisão do usuário de 25/11/2026: "tudo só na área
-- interna"). Nome e CPF mascarado como a Receita publica; nenhuma página pública consulta isto.
-- Gerada localmente por tools/receita_socios.py e gravada por tools/doerj_socios.py, que substitui tudo.
CREATE TABLE IF NOT EXISTS empresa_socio (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  raiz CHAR(8) NOT NULL,
  nome VARCHAR(255) NOT NULL,
  nome_normalizado VARCHAR(255) NOT NULL COMMENT 'minúsculas, sem acento nem pontuação: a chave do cruzamento com o pessoal',
  cpf_mascarado VARCHAR(20) DEFAULT NULL COMMENT 'como a Receita publica (6 dos 11 dígitos)',
  qualificacao VARCHAR(120) DEFAULT NULL,
  entrada DATE DEFAULT NULL COMMENT 'entrada na sociedade',
  edicao VARCHAR(10) NOT NULL,
  KEY ix_socio_raiz (raiz),
  KEY ix_socio_nome (nome_normalizado(120))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 041-sancao-federal.sql
-- ========================================================================
-- Sanções federais da CGU (Portal da Transparência): CEIS (empresas inidôneas e suspensas) e CNEP (punidas pela Lei
-- Anticorrupção). Baixadas pelo cron (tools/doerj_cgu.py) de dadosabertos-download.cgu.gov.br; verificado em 25/11/2026:
-- CEIS 23.596 sanções (14.570 de empresas, 9.015 de pessoas físicas), CNEP 1.868; latin-1, ';', atualização diária.
--
-- Pessoa jurídica: CNPJ completo (público). Pessoa física: a CGU publica o CPF inteiro, mas aqui fica SÓ o CPF mascarado
-- no formato da Receita ("***123456**"), que basta para cruzar com o sócio. Linhas de pessoa física só a área interna lê.
CREATE TABLE IF NOT EXISTS sancao_federal (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  cadastro VARCHAR(4) NOT NULL COMMENT 'CEIS ou CNEP',
  codigo VARCHAR(20) DEFAULT NULL COMMENT 'código da sanção na CGU',
  tipo_pessoa CHAR(1) NOT NULL COMMENT 'J ou F',
  cnpj CHAR(14) DEFAULT NULL,
  cpf_mascarado VARCHAR(14) DEFAULT NULL COMMENT 'só pessoa física, como a Receita mascara',
  nome VARCHAR(300) NOT NULL,
  nome_normalizado VARCHAR(300) NOT NULL,
  categoria VARCHAR(200) DEFAULT NULL,
  inicio DATE DEFAULT NULL,
  fim DATE DEFAULT NULL,
  publicacao DATE DEFAULT NULL,
  orgao VARCHAR(255) DEFAULT NULL COMMENT 'órgão sancionador',
  uf CHAR(2) DEFAULT NULL,
  esfera VARCHAR(30) DEFAULT NULL,
  abrangencia VARCHAR(200) DEFAULT NULL,
  fundamentacao VARCHAR(500) DEFAULT NULL,
  processo VARCHAR(100) DEFAULT NULL,
  valor_multa DECIMAL(16,2) DEFAULT NULL,
  KEY ix_federal_cnpj (cnpj),
  KEY ix_federal_pessoa (nome_normalizado(120), cpf_mascarado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 042-siga-modalidade.sql
-- ========================================================================
-- Modalidade da contratação no SIGA: o score de risco por contrato (Empresas::riscosContratos) usa o "Tipo de Aquisição"
-- (contratação direta) e a marca EMERGENCIAL, que já vinham no CONTRATOS.CSV mas não eram gravadas.
-- Medido em 25/11/2026: 131.199 contratos; EMERGENCIAL 'S' em 422 e 'N' no resto; Tipo de Aquisição com valores como
-- 'Pregão Eletrônico - Lei 8.666', 'Inexigibilidade - 14.133/2021', 'Dispensa - Especial', 'Dispensa de Licitação',
-- 'Processo Eletrônico de Dispensa - Lei 14.133/21', 'Pequenas Compras', 'Solicitação de Compra',
-- 'Adesão a Ata Externa - 8.666/93', 'Renovação de Contrato' e 'Termo de Ajuste de Contas - TAC'.
-- As colunas ficam no fim da tabela: a carga (tools/doerj_siga.py) insere por posição.
ALTER TABLE siga_contrato
  ADD COLUMN tipo_aquisicao VARCHAR(80) DEFAULT NULL COMMENT 'Tipo de Aquisição do SIGA',
  ADD COLUMN emergencial CHAR(1) DEFAULT NULL COMMENT 'S ou N, como o SIGA marca';


-- ========================================================================
-- 043-siga-regime-objeto.sql
-- ========================================================================
-- Regime jurídico e objeto da contratação no SIGA: o score de risco por empresa (Empresas::riscos) usa o regime para escolher o limite
-- de dispensa por valor (art. 75, II da Lei 14.133 ou art. 24, II da Lei 8.666) nos fatores fracionamento, concentração e escalada.
-- Medido em 25/11/2026 na coluna regimejuridico do CONTRATOS.CSV: 'Lei 8.666/1993', 'Lei 14.133/2021' e 'Lei 13.303/2016'.
-- As colunas ficam no fim da tabela: a carga (tools/doerj_siga.py) insere por posição.
ALTER TABLE siga_contrato
  ADD COLUMN regime VARCHAR(20) DEFAULT NULL COMMENT 'regimejuridico do SIGA: Lei 8.666/1993, 14.133/2021 ou 13.303/2016',
  ADD COLUMN objeto VARCHAR(300) DEFAULT NULL COMMENT 'Objeto da contratação, espaços colapsados';


-- ========================================================================
-- 044-risco-revisao.sql
-- ========================================================================
-- Registro de falsos positivos por caso (pedido do usuário em 25/11/2026: "registrar todos os falsos positivos para
-- termos um olhar especial sobre eles e evitar ao máximo que cometamos injustiça"). Quem usa a área interna marca um
-- fator de uma empresa ou de um contrato como falso positivo, com motivo: o fator deixa de contar no score daquele alvo,
-- mas continua visível, riscado, com motivo, autor e data (Empresas::riscos e Empresas::riscosContratos).
-- O HISTÓRICO NUNCA É APAGADO: desfazer só preenche `revogado`, e a linha fica para sempre. Marcar de novo cria outra linha.
-- alvo 'empresa': chave = raiz do CNPJ (8 dígitos). Alvo 'contrato': chave = entidade|identidade do contrato do Diário,
-- a mesma de Contratacoes::agruparContratos (processo normalizado|tipo|número, ou ato:ID:ORDEM), cortada a 191.
-- Autor = o usuário que o servidor autenticou, nunca um campo do formulário.
CREATE TABLE IF NOT EXISTS risco_revisao (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  alvo VARCHAR(10) NOT NULL COMMENT 'empresa ou contrato',
  chave VARCHAR(191) NOT NULL COMMENT 'empresa: raiz do CNPJ; contrato: chave estável do agrupamento',
  fator VARCHAR(40) NOT NULL COMMENT 'chave de Empresas::PESOS (empresa) ou PESOS_CONTRATO (contrato)',
  motivo VARCHAR(1000) NOT NULL,
  autor VARCHAR(100) NOT NULL,
  criado DATETIME NOT NULL,
  revogado DATETIME DEFAULT NULL,
  revogado_por VARCHAR(100) DEFAULT NULL,
  motivo_revogacao VARCHAR(1000) DEFAULT NULL,
  KEY risco_revisao_alvo (alvo, chave),
  KEY risco_revisao_fator (fator)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 045-risco-revisao-decisao.sql
-- ========================================================================
-- Fluxo "em dúvida" e consulta à IA sobre o registro de falsos positivos (migração 044). Regra que orienta tudo: a IA ajuda,
-- não decide; a decisão é do analista, com nome e motivo.
-- `decisao`: 'falso_positivo' (o fator deixa de contar no score, como na 044) ou 'duvida' (o fator CONTINUA no score:
-- dúvida não absolve; só marca o caso para decidir depois). A dúvida se encerra revogando a linha (Empresas::decidirDuvida);
-- se a decisão for falso positivo, nasce outra linha 'falso_positivo' que leva o parecer junto. Nada é apagado.
-- `parecer_*`: o parecer que o analista colou de uma ferramenta de IA, escrito POR ELE, nunca por chamada automática do portal.
-- O texto enviado à IA não tem nome de pessoa nem CPF (Empresas::pacoteIa); o parecer volta como texto livre e é só exibido, escapado.
ALTER TABLE risco_revisao
  ADD COLUMN decisao VARCHAR(20) NOT NULL DEFAULT 'falso_positivo' COMMENT 'falso_positivo ou duvida' AFTER fator,
  ADD COLUMN parecer_ia TEXT NULL COMMENT 'parecer da IA colado pelo analista (até 20.000 caracteres)',
  ADD COLUMN parecer_ferramenta VARCHAR(100) NULL COMMENT 'ferramenta de IA que deu o parecer',
  ADD COLUMN parecer_em DATETIME NULL,
  ADD COLUMN parecer_por VARCHAR(100) NULL COMMENT 'o usuário autenticado que guardou o parecer';


-- ========================================================================
-- 046-painel-acesso.sql
-- ========================================================================
-- Painel de monitoramento por link pessoal (/painel/). Cada pessoa convidada recebe um link com token aleatório de 256 bits.
-- O TOKEN NUNCA É GRAVADO: só o sha256 (token_hash). Quem lê o banco não consegue montar o link.
-- O link vale até `expira` (24, 48 ou 72 h) e pode ser revogado na hora (`revogado`); o painel relê esta linha a cada pedido.
-- `painel_acesso_log`: uma linha por página vista (no máximo 1 por minuto por acesso e caminho). O IP é guardado truncado
-- (IPv4 com o último octeto zerado, IPv6 só o /48), o caminho nunca leva o token.
CREATE TABLE IF NOT EXISTS painel_acesso (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  instituicao VARCHAR(160) NOT NULL,
  token_hash CHAR(64) NOT NULL COMMENT 'sha256 do token; o token não é gravado',
  criado DATETIME NOT NULL,
  criado_por VARCHAR(100) DEFAULT NULL COMMENT 'usuário autenticado da área interna',
  expira DATETIME NOT NULL,
  revogado DATETIME DEFAULT NULL,
  revogado_por VARCHAR(100) DEFAULT NULL,
  primeiro_acesso DATETIME DEFAULT NULL,
  ultimo_acesso DATETIME DEFAULT NULL,
  UNIQUE KEY painel_acesso_hash (token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS painel_acesso_log (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  acesso_id INT UNSIGNED NOT NULL,
  quando DATETIME NOT NULL,
  caminho VARCHAR(255) NOT NULL,
  ip VARCHAR(45) DEFAULT NULL COMMENT 'truncado: IPv4 /24, IPv6 /48',
  agente VARCHAR(160) DEFAULT NULL,
  KEY painel_log_acesso (acesso_id, caminho, quando),
  CONSTRAINT painel_log_acesso_fk FOREIGN KEY (acesso_id) REFERENCES painel_acesso (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 047-receita-municipio-natureza.sql
-- ========================================================================
-- Município (com código IBGE), CEP, bairro, natureza jurídica e porte da matriz de cada contratada, da base aberta da
-- Receita (tools/receita_vinculos.py lê; tools/doerj_vinculos.py grava, junto do resto de empresa_receita).
-- Serve ao mapa do painel (onde atuam as contratadas) e a dois falsos positivos abertos (docs/falsos-positivos.md):
-- A1, ente público contratado por outro órgão pontua (natureza 1xxx); A4, consórcio reconhecido só pelo nome (2151, 1210, 1228).
--
-- CEP e bairro de empresa individual/MEI são DADO PESSOAL (a sede costuma ser a casa da pessoa): só a área interna e
-- o painel autenticado leem. Nenhuma página pública lê CEP ou bairro, e o mapa mostra MEI e empresa individual
-- só no nível do município.
-- municipio_receita é o código da Receita (não o do IBGE); municipio_ibge vem de tools/municipios_ibge.py e fica
-- NULL quando o nome não casou com a lista do IBGE.
ALTER TABLE empresa_receita
  ADD COLUMN natureza CHAR(4) NULL COMMENT 'natureza jurídica (Naturezas.zip); 1xxx administração pública; 2151, 1210 e 1228 consórcios',
  ADD COLUMN porte CHAR(2) NULL COMMENT '00 não informado, 01 micro, 03 pequeno, 05 demais',
  ADD COLUMN municipio_receita CHAR(4) NULL COMMENT 'código do município na Receita, NÃO o do IBGE',
  ADD COLUMN municipio_ibge INT NULL COMMENT 'código IBGE de 7 dígitos',
  ADD COLUMN municipio_nome VARCHAR(80) NULL,
  ADD COLUMN cep CHAR(8) NULL COMMENT 'DADO PESSOAL se MEI/empresa individual: só área interna',
  ADD COLUMN bairro VARCHAR(80) NULL COMMENT 'DADO PESSOAL se MEI/empresa individual: só área interna',
  ADD KEY ix_receita_municipio (municipio_ibge);


-- ========================================================================
-- 048-pncp-compra.sql
-- ========================================================================
-- Compras publicadas pelo Estado do RJ (CNPJ 42498600000171) no PNCP, Lei 14.133: pregão eletrônico e concorrência eletrônica.
-- Coletor: tools/doerj_pncp.py. Alimenta o fator prazo_curto do score por contrato (indicador R003 do guia de red flags da
-- Open Contracting Partnership): prazo de propostas abaixo do mínimo legal. Dado público de órgão, sem dado pessoal.
CREATE TABLE IF NOT EXISTS pncp_compra (
  numero_controle VARCHAR(60) NOT NULL PRIMARY KEY COMMENT 'numeroControlePNCP',
  ano SMALLINT DEFAULT NULL,
  sequencial INT DEFAULT NULL,
  modalidade TINYINT DEFAULT NULL COMMENT '6 pregão eletrônico, 4 concorrência eletrônica',
  modalidade_nome VARCHAR(80) DEFAULT NULL,
  processo VARCHAR(120) DEFAULT NULL,
  processo_digitos VARCHAR(60) DEFAULT NULL COMMENT 'só os dígitos (até 40, como siga_contrato), para cruzar com o Diário',
  objeto VARCHAR(500) DEFAULT NULL,
  unidade VARCHAR(200) DEFAULT NULL,
  publicacao DATETIME DEFAULT NULL,
  abertura DATETIME DEFAULT NULL,
  encerramento DATETIME DEFAULT NULL,
  valor_estimado DECIMAL(16,2) DEFAULT NULL,
  valor_homologado DECIMAL(16,2) DEFAULT NULL,
  situacao VARCHAR(60) DEFAULT NULL,
  srp TINYINT DEFAULT NULL,
  coletado DATETIME NOT NULL,
  KEY ix_pncp_processo (processo_digitos)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 049-cnpj-confirmada.sql
-- ========================================================================
-- CNPJ achado por nome aproximado e confirmado por outra fonte (tools/doerj_confirmar_cnpj.py, 26/11/2026).
-- 'aproximada' fica fora do score e dos vínculos. Quando o SIGA tem o mesmo processo com um fornecedor da mesma
-- raiz de CNPJ, ou o texto da matéria traz um CNPJ válido da mesma raiz, a origem passa a 'confirmada' e conta
-- como 'razao'. O critério guarda a prova ("mesmo processo no SIGA: SEI-...", "CNPJ no texto da matéria ..."),
-- que não cabia em 30 caracteres.
ALTER TABLE empresa_cnpj_razao
  MODIFY criterio VARCHAR(160) NOT NULL COMMENT 'única, única ativa, ambígua, sem correspondência, sem matriz; em origem confirmada, a prova',
  MODIFY origem VARCHAR(10) NOT NULL DEFAULT 'razao' COMMENT 'razao, aproximada (nome limpo ou mesmas palavras; pede conferência), confirmada (aproximada com prova de outra fonte), siga ou manual (vence as automáticas)';


-- ========================================================================
-- 050-empresa-evento.sql
-- ========================================================================
-- Linha do tempo societária e cadastral de cada contratada, comparando edições mensais da base aberta da Receita
-- (tools/receita_linha_tempo.py gera o CSV; tools/doerj_linha_tempo.py grava, pela entrada padrão, e substitui tudo).
-- tipo: abertura, situacao, socio_entrada, socio_saida, sede, natureza, razao.
-- data_min só existe em socio_saida: a última edição em que o sócio ainda apareceu (a saída foi entre data_min e data).
--
-- pessoa, cpf_mascarado e qualificacao são DADO PESSOAL (sócio e administrador, CPF no formato mascarado da Receita):
-- só a área interna e o painel autenticado leem. Nenhuma página pública lê estas três colunas; a ficha pública mostra
-- só "mudança no quadro societário detectada", sem nome. CPF completo nunca é gravado.
CREATE TABLE IF NOT EXISTS empresa_evento (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  raiz          CHAR(8)      NOT NULL,
  tipo          VARCHAR(16)  NOT NULL COMMENT 'abertura, situacao, socio_entrada, socio_saida, sede, natureza, razao',
  data          DATE         NULL,
  data_min      DATE         NULL COMMENT 'saída de sócio: última edição em que ainda apareceu',
  edicao        VARCHAR(10)  NOT NULL COMMENT 'AAAA-MM da edição da Receita em que o evento foi visto',
  pessoa        VARCHAR(255) NULL COMMENT 'DADO PESSOAL: só área interna e painel',
  cpf_mascarado VARCHAR(20)  NULL COMMENT 'DADO PESSOAL: formato mascarado da Receita, só área interna e painel',
  qualificacao  VARCHAR(120) NULL COMMENT 'DADO PESSOAL: só área interna e painel',
  de            VARCHAR(300) NULL,
  para          VARCHAR(300) NULL,
  PRIMARY KEY (id),
  KEY ix_evento_raiz_data (raiz, data)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 051-empresa-doacao.sql
-- ========================================================================
-- Doações eleitorais (TSE) ligadas às contratadas (tools/tse_doacoes.py gera o CSV; tools/doerj_doacoes.py grava, pela entrada
-- padrão, e substitui tudo). Desenho em docs/doacoes-eleitorais.md (indícios D e B, aprovados em 26/11/2026; fora do score).
-- tipo: 'socio' (sócio pessoa física da contratada doou), 'pj' (a própria contratada doou, só até 2014) ou 'candidato' (o próprio
-- candidato é sócio da contratada). origem: 'direta' ou 'originaria' (NULL em candidato).
-- era_socio: 'sim' (já era sócio na data), 'depois' (entrou depois) ou 'incerto' (sem data de entrada).
--
-- doador_nome e cpf_mascarado são DADO PESSOAL (nome como a Receita publica no quadro de sócios, e CPF no formato mascarado
-- `***123456**`): só a área interna e o painel autenticado leem. A ficha pública mostra só frases ("Doação eleitoral de sócio
-- detectada (2022)"), sem nome, valor, candidato nem partido. CPF completo nunca é gravado.
CREATE TABLE IF NOT EXISTS empresa_doacao (
  id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  raiz           CHAR(8)       NOT NULL,
  ano            SMALLINT      NOT NULL COMMENT 'ano da eleição',
  tipo           VARCHAR(10)   NOT NULL COMMENT 'socio, pj, candidato',
  origem         VARCHAR(10)   NULL COMMENT 'direta ou originaria; NULL em candidato',
  doador_nome    VARCHAR(255)  NULL COMMENT 'DADO PESSOAL (socio, candidato): só área interna e painel',
  cpf_mascarado  VARCHAR(20)   NULL COMMENT 'DADO PESSOAL: formato mascarado da Receita, só área interna e painel',
  qualificacao   VARCHAR(120)  NULL COMMENT 'DADO PESSOAL: qualificação do sócio na Receita',
  era_socio      VARCHAR(8)    NOT NULL COMMENT 'sim, depois, incerto',
  candidato_nome VARCHAR(255)  NULL,
  candidato_cargo VARCHAR(60)  NULL,
  partido        VARCHAR(20)   NULL,
  eleito         TINYINT(1)    NULL,
  situacao       VARCHAR(40)   NULL COMMENT 'DS_SIT_TOT_TURNO do TSE',
  data           DATE          NULL COMMENT 'data da receita; em candidato, a da eleição',
  valor          DECIMAL(14,2) NULL,
  PRIMARY KEY (id),
  KEY ix_doacao_raiz (raiz),
  KEY ix_doacao_ano_candidato (ano, candidato_nome(100))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 052-pncp-contrato.sql
-- ========================================================================
-- Contratos publicados pelo Estado do RJ (CNPJ 42498600000171) no PNCP, Lei 14.133, art. 94: o contrato só tem eficácia depois da
-- divulgação, em até 10 dias úteis (contratação direta) ou 20 (licitação) da assinatura. Coletor: tools/doerj_pncp_contratos.py.
-- INDICADOR DO ÓRGÃO, fora do score (a obrigação de publicar é do órgão, não da empresa). Dado público de órgão e pessoa jurídica:
-- fornecedor de 11 dígitos (pessoa física) NÃO é gravado, nem o CPF nem o nome (LGPD): fornecedor_ni e fornecedor_nome ficam nulos.
CREATE TABLE IF NOT EXISTS pncp_contrato (
  numero_controle VARCHAR(60) NOT NULL PRIMARY KEY COMMENT 'numeroControlePNCP (CNPJ-2-sequencial/ano)',
  compra_controle VARCHAR(60) DEFAULT NULL COMMENT 'numeroControlePncpCompra',
  tipo VARCHAR(80) DEFAULT NULL COMMENT 'tipoContrato.nome: Contrato (termo inicial), Empenho, Termo de Adesão...',
  processo VARCHAR(120) DEFAULT NULL,
  processo_digitos VARCHAR(60) DEFAULT NULL COMMENT 'só os dígitos (até 40, como siga_contrato), para cruzar com o Diário',
  unidade_codigo VARCHAR(20) DEFAULT NULL,
  unidade_nome VARCHAR(200) DEFAULT NULL,
  fornecedor_ni VARCHAR(14) DEFAULT NULL COMMENT 'CNPJ; nulo se pessoa física',
  fornecedor_nome VARCHAR(200) DEFAULT NULL COMMENT 'nulo se pessoa física',
  objeto TEXT DEFAULT NULL,
  valor_inicial DECIMAL(16,2) DEFAULT NULL,
  assinatura DATE DEFAULT NULL,
  publicacao DATETIME DEFAULT NULL,
  vigencia_inicio DATE DEFAULT NULL,
  vigencia_fim DATE DEFAULT NULL,
  retificacao INT DEFAULT NULL,
  coletado DATETIME NOT NULL,
  KEY ix_pncpc_processo (processo_digitos),
  KEY ix_pncpc_unidade (unidade_nome(100), assinatura)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 053-receita-capital.sql
-- ========================================================================
-- Capital social declarado de cada contratada, da base aberta da Receita (Empresas.zip, coluna 5; tools/receita_vinculos.py lê,
-- tools/doerj_vinculos.py grava, junto do resto de empresa_receita).
-- Serve à ficha da empresa (painel e área interna) como CONTEXTO, fora do score: capital social, porte declarado e a razão entre o
-- valor contratado no SIGA e o capital (docs/indicios/fontes.md, "Capital e porte"). NULL: arquivo de carga antigo, sem a chave.
ALTER TABLE empresa_receita
  ADD COLUMN capital_social DECIMAL(16,2) NULL COMMENT 'capital social declarado na Receita (Empresas.zip, coluna 5), R$';


-- ========================================================================
-- 054-siga-item.sql
-- ========================================================================
-- Itens das contratações do SIGA (ITENS_CONTRATOS.CSV, 84 MB, ~346 mil linhas, latin-1, ';', atualizado todo dia, não é zip)
-- e o preço dos itens de MATERIAL muito acima da mediana do Estado (tools/doerj_siga.py). Contexto da ficha, FORA DO SCORE.
-- (contratacao, id_item) repete em ~2 mil linhas do arquivo: por isso id próprio.
CREATE TABLE IF NOT EXISTS siga_item (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  contratacao VARCHAR(20) NOT NULL COMMENT 'casa com siga_contrato.contratacao',
  id_item INT UNSIGNED NOT NULL COMMENT 'código do item no catálogo do SIGA',
  descricao VARCHAR(500) NOT NULL,
  qtde DECIMAL(18,4) DEFAULT NULL,
  vl_unit DECIMAL(18,4) DEFAULT NULL COMMENT 'valor unitário original',
  qtde_aditivada DECIMAL(18,4) DEFAULT NULL,
  vl_unit_aditivado DECIMAL(18,4) DEFAULT NULL,
  elemento VARCHAR(10) DEFAULT NULL COMMENT '339030 e 449052 = material',
  subelemento VARCHAR(10) DEFAULT NULL,
  KEY ix_item_contratacao (contratacao),
  KEY ix_item_codigo (id_item)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS siga_item_preco (
  item_id INT UNSIGNED NOT NULL PRIMARY KEY COMMENT 'siga_item.id',
  contratacao VARCHAR(20) NOT NULL,
  id_item INT UNSIGNED NOT NULL,
  ano SMALLINT UNSIGNED NOT NULL COMMENT 'ano da data de contratação',
  vl_unit DECIMAL(18,4) NOT NULL,
  mediana DECIMAL(18,4) NOT NULL COMMENT 'mediana do Estado no mesmo item e ano',
  n_compras INT UNSIGNED NOT NULL,
  razao DECIMAL(12,2) NOT NULL COMMENT 'vl_unit / mediana',
  excesso DECIMAL(18,2) NOT NULL COMMENT '(vl_unit - mediana) * qtde',
  suspeita_unidade TINYINT NOT NULL DEFAULT 0 COMMENT 'razão perto de potência de 10: provável caixa x unidade',
  KEY ix_preco_contratacao (contratacao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 055-tcerj-voto.sql
-- ========================================================================
-- Votos e acórdãos do TCE-RJ que citam o CNPJ de uma empresa (tools/doerj_tcerj.py, Pesquisa Textual do TCE-RJ, base de votos).
-- Contexto da ficha da empresa, FORA DO SCORE: a medida é classificada automaticamente pelo trecho do voto e precisa ser conferida no PDF.
CREATE TABLE IF NOT EXISTS tcerj_consulta (
  raiz CHAR(8) NOT NULL PRIMARY KEY COMMENT 'raiz do CNPJ (8 dígitos) consultada',
  consultado_em DATETIME NOT NULL,
  total INT UNSIGNED NOT NULL COMMENT 'resultados (processos) achados pela busca (quantidadeTotal), antes do filtro por categoria e por CNPJ no trecho',
  status VARCHAR(10) NOT NULL COMMENT 'ok, parcial ou erro; erro e parcial mantêm os votos da consulta anterior (parcial só acrescenta)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tcerj_voto (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  raiz CHAR(8) NOT NULL,
  cnpj CHAR(14) DEFAULT NULL COMMENT 'CNPJ completo achado no trecho, se houver',
  processo VARCHAR(20) NOT NULL COMMENT 'ex.: 112728-7/2024',
  numero INT UNSIGNED DEFAULT NULL,
  dv TINYINT UNSIGNED DEFAULT NULL,
  ano SMALLINT UNSIGNED DEFAULT NULL,
  natureza VARCHAR(200) DEFAULT NULL COMMENT 'parte do título do processo depois de " - "',
  orgao VARCHAR(200) DEFAULT NULL,
  data DATE DEFAULT NULL COMMENT 'dataDocumento',
  sessao VARCHAR(200) DEFAULT NULL COMMENT 'observacaoDocumento: sessão e relator',
  relator VARCHAR(10) DEFAULT NULL COMMENT 'sigla do relator, de "Relator:XXX" na sessão (não é mapeada para nome de pessoa)',
  colegiado VARCHAR(10) DEFAULT NULL COMMENT 'entre a data e "Relator" na sessão, ex.: O-PLEN, O-PLENV, M-MONO',
  guid CHAR(36) NOT NULL COMMENT 'identificador do documento (PDF)',
  categoria VARCHAR(20) DEFAULT NULL COMMENT 'VOTO ou ACÓRDÃO',
  medida VARCHAR(12) NOT NULL COMMENT 'pagamento, debito, citacao, multa, autora ou mencao: classificação automática',
  trecho VARCHAR(700) NOT NULL COMMENT 'janela de texto em volta do CNPJ, com CPF mascarado',
  UNIQUE KEY ux_tcerj_voto (raiz, guid),
  KEY ix_tcerj_voto_raiz (raiz)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 056-tcerj-cobertura.sql
-- ========================================================================
-- Cobertura da coleta do TCE-RJ (RF-TCE-4, complemento): separa a última TENTATIVA (consultado_em, inclusive com erro) da última consulta VÁLIDA
-- (ok ou parcial), guarda quantos documentos a raiz tinha antes e depois dela (para ver queda brusca) e quantos documentos foram descartados.
ALTER TABLE tcerj_consulta
  ADD COLUMN ultima_ok_em DATETIME NULL COMMENT 'última consulta ok ou parcial; o erro não mexe',
  ADD COLUMN documentos INT UNSIGNED NULL COMMENT 'documentos da raiz em tcerj_voto depois da última consulta ok ou parcial',
  ADD COLUMN documentos_antes INT UNSIGNED NULL COMMENT 'documentos da raiz em tcerj_voto antes da última consulta ok ou parcial',
  ADD COLUMN descartados_formato INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'última consulta ok ou parcial: votos e acórdãos sem GUID válido ou sem número, dígito ou ano do processo',
  ADD COLUMN descartados_sem_cnpj INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'última consulta ok ou parcial: votos e acórdãos cujo recorte não cita a raiz como CNPJ formatado';

ALTER TABLE tcerj_voto
  ADD COLUMN versao_classificador VARCHAR(20) NULL COMMENT 'versão de classificar() que deu a medida (data); NULL nas linhas anteriores à migração 056, de versão desconhecida';

-- Retroativo: as consultas ok existentes viram "última válida" e a contagem de documentos é a atual. documentos_antes fica NULL (não se sabe).
UPDATE tcerj_consulta SET ultima_ok_em = consultado_em WHERE status = 'ok';
UPDATE tcerj_consulta c SET c.documentos = (SELECT COUNT(*) FROM tcerj_voto v WHERE v.raiz = c.raiz) WHERE c.status = 'ok';


-- ========================================================================
-- 057-pncp-natureza-itens.sql
-- ========================================================================
-- Natureza dos itens de cada compra do PNCP (M = só material, S = só serviço, MS = mista), do campo materialOuServico de
-- /api/pncp/v1/orgaos/{cnpj}/compras/{ano}/{seq}/itens (tools/doerj_pncp.py, coletar_itens). Só as compras de 8 ou 9 dias úteis de prazo
-- são consultadas: são as únicas em que a resposta muda o fator prazo_curto (serviço comum exige 10, Lei 14.133, art. 55, II, a).
-- NULL em natureza_itens: ainda não coletada (o fator continua com o mínimo de 8). Desenho: docs/indicios/prazo-curto-servicos.md.
ALTER TABLE pncp_compra
  ADD COLUMN natureza_itens VARCHAR(2) NULL COMMENT 'M, S ou MS (materialOuServico dos itens); NULL = não coletada',
  ADD COLUMN natureza_coletada DATETIME NULL COMMENT 'quando a natureza foi coletada';


-- ========================================================================
-- 058-siga-licitacao-participante.sql
-- ========================================================================
-- Licitações e participantes do SIGA (EDITAIS_E_LICITACOES.zip: LICITACOES.CSV, 34 mil linhas, e PARTICIPANTES.CSV, 521 MB, 902 mil
-- linhas; latin-1, ';', atualizado todo dia, sem login). Carga: tools/doerj_siga_licitacoes.py, a cada 6 dias, por tabela de espera
-- (_novo) e troca atômica. Base das tipologias T12 (proposta única), T13 (licitantes ligados) e T17 (rodízio): docs/indicios/frentes-2026-12-08.md.
-- Sem nome de fornecedor nem descrição de item: o nome vem da Receita e de siga_contrato. Participante sem CNPJ de 14 dígitos válido
-- (pessoa física ou vazio) fica de fora.
CREATE TABLE IF NOT EXISTS siga_licitacao (
  id INT UNSIGNED NOT NULL PRIMARY KEY COMMENT 'ID Licitação do SIGA (ID_LIC nos participantes)',
  numero VARCHAR(30) DEFAULT NULL COMMENT 'ex.: PE 046/11',
  unidade VARCHAR(120) DEFAULT NULL,
  objeto VARCHAR(300) DEFAULT NULL,
  modalidade VARCHAR(80) DEFAULT NULL,
  criterio VARCHAR(60) DEFAULT NULL COMMENT 'Critério de Julgamento',
  srp CHAR(1) DEFAULT NULL COMMENT 'S ou N (registro de preços)',
  publicacao DATETIME DEFAULT NULL,
  limite_proposta DATETIME DEFAULT NULL,
  abertura DATETIME DEFAULT NULL COMMENT 'abertura da sessão',
  homologacao DATETIME DEFAULT NULL,
  status VARCHAR(40) DEFAULT NULL,
  valor_homologado DECIMAL(18,2) DEFAULT NULL,
  valor_estimado DECIMAL(18,2) DEFAULT NULL,
  processos VARCHAR(300) DEFAULT NULL COMMENT 'como o SIGA escreve (vários separados por #); a lista inteira está em siga_licitacao_processo',
  regime VARCHAR(30) DEFAULT NULL,
  KEY ix_siga_lic_publicacao (publicacao),
  KEY ix_siga_lic_modalidade (modalidade),
  KEY ix_siga_lic_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Um processo por linha (o campo Processos tem vários separados por '#'). processo_digitos: só os dígitos, até 40, como siga_contrato.
CREATE TABLE IF NOT EXISTS siga_licitacao_processo (
  id_licitacao INT UNSIGNED NOT NULL,
  processo_digitos VARCHAR(40) NOT NULL,
  PRIMARY KEY (processo_digitos, id_licitacao),
  KEY ix_siga_lic_proc_lic (id_licitacao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Um participante por item e CNPJ. Duplicata da chave: vencedor é o OR dos vencedores e fica o menor valor ofertado.
CREATE TABLE IF NOT EXISTS siga_participante (
  id_licitacao INT UNSIGNED NOT NULL,
  id_item INT UNSIGNED NOT NULL,
  raiz CHAR(8) NOT NULL,
  cnpj CHAR(14) NOT NULL,
  vencedor TINYINT(1) NOT NULL DEFAULT 0,
  valor_unit DECIMAL(18,4) DEFAULT NULL COMMENT 'VALOR_UNIT_OFERTADO',
  taxa DECIMAL(9,4) DEFAULT NULL COMMENT 'TAXA_OFERTADA',
  mpe CHAR(1) DEFAULT NULL COMMENT 'S ou N',
  PRIMARY KEY (id_licitacao, id_item, cnpj),
  KEY ix_siga_part_raiz (raiz),
  KEY ix_siga_part_item (id_licitacao, id_item)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 059-preco-medicamento.sql
-- ========================================================================
-- Preço de medicamento (comprimido e cápsula) comparado com duas referências, como CONTEXTO nas fichas do contrato e da empresa.
-- FORA DO SCORE: nenhum peso, fator ou cache de score lê esta tabela. Medição que motivou: docs/fluxos/18-medicoes.md,
-- "Piloto de preço: medicamento contra o Banco de Preços em Saúde". Coletor: tools/doerj_preco_medicamento.py (troca atômica por
-- preco_medicamento_novo; sem nenhuma base do BPS a tabela não é trocada).
--
-- Fontes: itens de medicamento do SIGA (ITENS_CONTRATOS.CSV, subelemento 33903007, de dentro do CONTRATOS.zip) e as bases anuais
-- compiladas do Banco de Preços em Saúde (Ministério da Saúde; compras públicas registradas por estados e municípios).
-- Regra: forma exatamente COMPRIMIDO ou CAPSULA (sem qualificador); casamento por princípio ativo normalizado (sem acento, sem sal/base,
-- palavras em qualquer ordem), dose (G vira MG) e forma, no mesmo ano. Referência nacional: mediana do BPS com 5 ou mais compras
-- (menos que isso, só bps_n é guardado). Referência do Estado: o menor preço unitário das OUTRAS contratações do SIGA com a mesma
-- chave e ano. A linha só existe se bps_n >= 5 ou estado_n >= 1. O SIGA não informa a marca: genérico e marca, importação por falta do
-- produto e compra pequena explicam parte das diferenças.
CREATE TABLE IF NOT EXISTS preco_medicamento (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  contratacao VARCHAR(20) NOT NULL COMMENT 'casa com siga_contrato.contratacao',
  codigo_siga INT UNSIGNED DEFAULT NULL COMMENT 'siga_contrato.codigo (Código do Contrato do CONTRATOS.CSV)',
  raiz CHAR(8) DEFAULT NULL COMMENT '8 primeiros dígitos do CNPJ do fornecedor; só se o documento tem 14 dígitos',
  unidade VARCHAR(120) NOT NULL DEFAULT '' COMMENT 'órgão comprador (coluna Unidade)',
  ano SMALLINT UNSIGNED NOT NULL COMMENT 'ano da Data Contratação',
  id_item INT UNSIGNED NOT NULL,
  medicamento VARCHAR(200) NOT NULL COMMENT 'legível: princípio ativo como no SIGA, dose e forma',
  chave VARCHAR(200) NOT NULL COMMENT 'chave normalizada de casamento: nome | dose | forma',
  qtde DECIMAL(18,4) DEFAULT NULL,
  vl_unit DECIMAL(18,6) NOT NULL,
  bps_n INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'compras do BPS na chave e no ano (sem repetidas)',
  bps_mediana DECIMAL(18,6) DEFAULT NULL COMMENT 'só com bps_n >= 5',
  bps_p25 DECIMAL(18,6) DEFAULT NULL,
  bps_p75 DECIMAL(18,6) DEFAULT NULL,
  estado_n INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'outras contratações do SIGA na chave e no ano',
  estado_min DECIMAL(18,6) DEFAULT NULL COMMENT 'menor vl_unit > 0 entre elas',
  estado_min_unidade VARCHAR(120) DEFAULT NULL,
  estado_min_contratacao VARCHAR(20) DEFAULT NULL,
  carregado_em DATETIME NOT NULL,
  KEY ix_preco_med_codigo (codigo_siga),
  KEY ix_preco_med_raiz (raiz),
  KEY ix_preco_med_contratacao (contratacao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 060-tcerj-leitura.sql
-- ========================================================================
-- Leitura do dispositivo dos documentos do TCE-RJ por modelo de linguagem (RF-TCE-13, AD-TCE-7/8/9; tools/doerj_tcerj_dispositivo.py).
-- FORA DO SCORE. O PDF e o texto completo nunca são gravados: só o dispositivo, com CPF mascarado.
CREATE TABLE IF NOT EXISTS tcerj_documento (
  guid CHAR(36) NOT NULL PRIMARY KEY COMMENT 'identificador do documento (o mesmo de tcerj_voto.guid)',
  processo VARCHAR(20) NOT NULL COMMENT 'ex.: 112728-7/2024',
  baixado_em DATETIME NOT NULL,
  sha256 CHAR(64) DEFAULT NULL COMMENT 'hash dos bytes do PDF baixado; NULL se o download falhou',
  paginas SMALLINT UNSIGNED DEFAULT NULL,
  caracteres INT UNSIGNED DEFAULT NULL COMMENT 'tamanho do texto extraído (normalizado, CPF mascarado)',
  dispositivo_pos INT UNSIGNED DEFAULT NULL COMMENT 'posição da última âncora do dispositivo no texto normalizado',
  dispositivo MEDIUMTEXT DEFAULT NULL COMMENT 'texto do dispositivo, com CPF mascarado',
  versao_extrator VARCHAR(20) NOT NULL COMMENT 'versão do extrator e da regra de âncora (data)',
  status VARCHAR(20) NOT NULL COMMENT 'ok, erro_pdf, sem_dispositivo ou dispositivo_longo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tcerj_leitura (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  guid CHAR(36) NOT NULL,
  raiz CHAR(8) NOT NULL COMMENT 'raiz do CNPJ lida neste documento',
  modelo VARCHAR(40) NOT NULL,
  versao_prompt VARCHAR(20) NOT NULL,
  lido_em DATETIME NOT NULL,
  status VARCHAR(20) NOT NULL COMMENT 'ok, recusa ou erro_modelo',
  papel VARCHAR(15) DEFAULT NULL COMMENT 'destinataria, autora, recorrente, consorciada, mencionada ou ausente',
  confianca VARCHAR(5) DEFAULT NULL COMMENT 'alta, media ou baixa',
  resposta MEDIUMTEXT DEFAULT NULL COMMENT 'JSON bruto devolvido pelo modelo',
  tokens_entrada INT UNSIGNED DEFAULT NULL,
  tokens_saida INT UNSIGNED DEFAULT NULL,
  UNIQUE KEY ux_tcerj_leitura (guid, raiz, versao_prompt),
  KEY ix_tcerj_leitura_raiz (raiz)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tcerj_evento (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  leitura_id INT UNSIGNED NOT NULL,
  guid CHAR(36) NOT NULL,
  raiz CHAR(8) NOT NULL,
  medida VARCHAR(12) NOT NULL COMMENT 'pagamento, debito, citacao, multa, contratacao ou outra',
  resultado VARCHAR(14) NOT NULL COMMENT 'pedido, proposta, aplicacao, manutencao, reducao, afastamento ou indeterminado',
  dirigida_a VARCHAR(12) NOT NULL COMMENT 'empresa, orgao, gestor ou outra_parte',
  trecho VARCHAR(400) NOT NULL COMMENT 'trecho copiado do dispositivo pelo modelo',
  KEY ix_tcerj_evento_leitura (leitura_id),
  KEY ix_tcerj_evento_raiz (raiz)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 061-siga-lances.sql
-- ========================================================================
-- Propostas e lances das licitações eletrônicas do SIGA, lidos da página de detalhe de cada licitação
-- (https://www.compras.rj.gov.br/EditaisLicitacoes/detalhar.action?idLic=N, sem login e sem CAPTCHA; o download dos anexos pede
-- reCAPTCHA e não é usado). Não há arquivo em massa. Coletor: tools/doerj_siga_lances.py. Medição que motivou a coleta:
-- docs/fluxos/18-medicoes.md, "Piloto dos lances do SIGA". Guarda só empresa e valor; nome de pregoeiro e de equipe de apoio da ata ficam fora.

-- Controle: uma linha por licitação já tentada. 'sem_dados' = página válida sem propostas (dispensa, formato antigo); 'falha' = página
-- inválida (200 com erro ou vazia), tentada de novo na próxima rodada. Falha nova não apaga o que já foi coletado.
CREATE TABLE IF NOT EXISTS siga_lance_coleta (
  id_lic INT UNSIGNED NOT NULL PRIMARY KEY COMMENT 'siga_licitacao.id',
  coletado_em DATETIME NOT NULL,
  situacao ENUM('ok','sem_dados','falha') NOT NULL,
  n_propostas INT UNSIGNED NOT NULL DEFAULT 0,
  n_lances INT UNSIGNED NOT NULL DEFAULT 0,
  status_licitacao VARCHAR(40) DEFAULT NULL COMMENT 'Status da licitação na página, no momento da coleta',
  KEY ix_siga_lance_coleta_situacao (situacao, coletado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Uma linha por proposta ou lance. ordem = posição na página (a ordem dos lances é a cronológica). As primeiras entradas da fase
-- 'lance' repetem a proposta de cada participante: "deu lance" = aparecer mais de uma vez na fase 'lance' do lote.
-- raiz: casamento exato do nome (normalizado) com os participantes da MESMA licitação; sem casamento (ou nome ambíguo) = NULL.
CREATE TABLE IF NOT EXISTS siga_lance (
  id_lic INT UNSIGNED NOT NULL,
  lote VARCHAR(20) NOT NULL COMMENT 'número do lote ou do item, como a página escreve',
  fase ENUM('proposta','lance') NOT NULL,
  ordem INT UNSIGNED NOT NULL,
  fornecedor VARCHAR(300) NOT NULL COMMENT 'nome como está na página',
  raiz CHAR(8) DEFAULT NULL,
  valor DECIMAL(18,2) NOT NULL,
  PRIMARY KEY (id_lic, lote, fase, ordem),
  KEY ix_siga_lance_raiz (raiz)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 062-responsabilizacao-pj.sql
-- ========================================================================
-- Processos de responsabilização de pessoa jurídica (Lei 12.846), para o rótulo de fraude (R5) do teste retroativo:
-- docs/indicios/fontes-rotulo-fraude.md. Duas fontes: o CGU-PJ (CGUPJ.csv, só nome da empresa, sem CNPJ) e os atos do Diário
-- (CNPJ no texto). Só empresa: nome de pessoa física nunca entra. Carga: tools/doerj_responsabilizacao.py.
-- casamento: 'cnpj' = CNPJ no texto do ato; 'nome_unico' = o nome da fonte bate com UMA raiz da Receita; 'sem' = sem raiz.
CREATE TABLE IF NOT EXISTS responsabilizacao_pj (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  fonte ENUM('cgu_pj','doerj') NOT NULL,
  processo VARCHAR(60) NOT NULL COMMENT 'cgu_pj: Numero Processo; doerj: id do ato',
  raiz CHAR(8) DEFAULT NULL,
  nome_empresa VARCHAR(300) NOT NULL COMMENT 'razão social como na fonte; só empresa',
  assunto VARCHAR(300) NOT NULL DEFAULT '',
  uf CHAR(2) DEFAULT NULL,
  data_instauracao DATE DEFAULT NULL,
  fase VARCHAR(80) DEFAULT NULL,
  data_fase DATE DEFAULT NULL,
  ato_id VARCHAR(191) DEFAULT NULL COMMENT 'doerj: atos.id',
  casamento ENUM('cnpj','nome_unico','sem') NOT NULL,
  KEY ix_resp_pj_raiz (raiz),
  KEY ix_resp_pj_fonte (fonte, processo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 063-responsabilizacao-sem-cgupj.sql
-- ========================================================================
-- 063: tira da responsabilizacao_pj as linhas do CGU-PJ (fonte 'cgu_pj'), gravadas pela carga da 062.
-- Motivo (conferido em producao em 09/12/2026): no CGUPJ.csv a coluna Entidade e o ORGAO PUBLICO que conduz o processo
-- (Ministerio da Fazenda, Correios, Banco do Brasil, universidades), nao a empresa investigada; o arquivo nao identifica a empresa.
-- A carga casou 927 linhas com 12 raizes, todas de orgaos publicos: a fonte nao serve como rotulo de fraude.
-- O valor 'cgu_pj' do ENUM da 062 fica sem uso (nao se altera o ENUM de uma migracao ja aplicada).
DELETE FROM responsabilizacao_pj WHERE fonte = 'cgu_pj';


-- ========================================================================
-- 064-beneficios-fiscais.sql
-- ========================================================================
-- Benefícios fiscais e incentivos econômicos de empresas do Rio de Janeiro.
--
-- Duas fontes públicas, em tabelas separadas porque têm chaves e significados diferentes:
--
-- 1. SEFAZ-RJ/BEFIS: estabelecimentos que usufruem benefícios fiscais tributários de ICMS, de caráter
--    não geral. A consulta pública é por CNPJ; cada linha é uma combinação de processo, lei e tipos de
--    desoneração. A fonte publica a situação atual, então as linhas que somem do arquivo ficam com
--    `presente = 0` em vez de serem apagadas (histórico do que já foi visto).
-- 2. CODIN/CPPDE: resultados das deliberações da Comissão Permanente de Políticas para o Desenvolvimento
--    Econômico. A planilha não tem CNPJ; a ligação com a raiz é feita pelo processo SEI quando ele aparece
--    também na base da SEFAZ, ou pelo nome exato, e fica registrada em `cnpj_origem`. Linha sem ligação
--    continua gravada, com raiz nula, e não aparece em ficha nenhuma.
--
-- Nenhuma das duas tabelas contém CPF ou dado pessoal. Benefício fiscal é dado público e, por si, não é
-- indício de irregularidade: fica fora do score, como contexto para conferência.
CREATE TABLE IF NOT EXISTS beneficio_fiscal (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  chave CHAR(40) NOT NULL COMMENT 'sha1 do registro de origem, para a carga ser idempotente',
  cnpj CHAR(14) NOT NULL,
  raiz CHAR(8) NOT NULL,
  nome VARCHAR(300) NOT NULL COMMENT 'nome empresarial como na consulta pública',
  nome_chave VARCHAR(300) NOT NULL COMMENT 'nome normalizado para casar com a planilha da CODIN',
  inscricao_estadual VARCHAR(20) DEFAULT NULL,
  processo VARCHAR(80) NOT NULL DEFAULT '',
  legislacao VARCHAR(500) NOT NULL DEFAULT '' COMMENT 'leis ou decretos do registro, separados por ponto e vírgula',
  legislacao_titulo TEXT DEFAULT NULL COMMENT 'títulos das normas, na ordem da fonte',
  legislacoes TEXT DEFAULT NULL COMMENT 'JSON com a lista de normas (lei/decreto e título) da fonte',
  tipos VARCHAR(500) NOT NULL DEFAULT '' COMMENT 'tipos de desoneração, separados por ponto e vírgula',
  desoneracoes TEXT DEFAULT NULL COMMENT 'JSON com a lista de tipos, data de início e data de fim da fonte',
  inicio DATE DEFAULT NULL COMMENT 'data de início de fruição',
  fim DATE DEFAULT NULL COMMENT 'maior data de fim entre os tipos, ou a data final de fruição da fonte',
  status VARCHAR(30) NOT NULL DEFAULT '',
  presente TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = consta na última consulta; 0 = só em consulta anterior',
  coletado_em DATETIME NOT NULL COMMENT 'última vez que a fonte trouxe este registro',
  atualizado_em DATETIME NOT NULL,
  UNIQUE KEY uq_beneficio_chave (chave),
  KEY ix_beneficio_raiz (raiz, presente),
  KEY ix_beneficio_cnpj (cnpj),
  KEY ix_beneficio_nome (nome_chave(120)),
  KEY ix_beneficio_processo (processo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS beneficio_cppde (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  chave CHAR(40) NOT NULL COMMENT 'sha1 da planilha e de todas as células da linha, para a carga ser idempotente',
  planilha VARCHAR(80) NOT NULL COMMENT 'nome da aba da planilha da CODIN',
  linha INT UNSIGNED NOT NULL COMMENT 'número da linha na planilha, para conferir na fonte',
  processo VARCHAR(80) NOT NULL DEFAULT '',
  empresa VARCHAR(300) NOT NULL,
  empresa_chave VARCHAR(300) NOT NULL,
  cnpj CHAR(14) DEFAULT NULL COMMENT 'CNPJ do estabelecimento, quando a ligação é unívoca',
  raiz CHAR(8) DEFAULT NULL,
  cnpj_origem VARCHAR(20) DEFAULT NULL COMMENT 'processo, nome_sefaz ou nome_receita; NULL = sem ligação',
  municipio VARCHAR(120) DEFAULT NULL,
  cnae VARCHAR(20) DEFAULT NULL,
  norma VARCHAR(120) NOT NULL COMMENT 'lei ou decreto do benefício, como na planilha',
  classificacao VARCHAR(500) DEFAULT NULL,
  data_protocolo DATE DEFAULT NULL,
  data_protocolo_texto VARCHAR(60) DEFAULT NULL,
  renuncia DECIMAL(16,2) DEFAULT NULL COMMENT 'renúncia hipotética em 5 anos, quando a fonte traz número',
  renuncia_texto VARCHAR(120) DEFAULT NULL COMMENT 'texto original, inclusive "não informado" ou "nula"',
  investimento DECIMAL(16,2) DEFAULT NULL,
  investimento_texto VARCHAR(120) DEFAULT NULL,
  empregos INT DEFAULT NULL,
  empregos_texto VARCHAR(60) DEFAULT NULL,
  clientes INT DEFAULT NULL,
  clientes_texto VARCHAR(60) DEFAULT NULL,
  area_armazenagem DECIMAL(14,2) DEFAULT NULL,
  area_armazenagem_texto VARCHAR(60) DEFAULT NULL,
  publicacao_texto VARCHAR(200) DEFAULT NULL,
  publicacao_mais_recente DATE DEFAULT NULL,
  resultado VARCHAR(100) NOT NULL DEFAULT '',
  presente TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = consta na última planilha; 0 = só nas anteriores',
  coletado_em DATETIME NOT NULL,
  atualizado_em DATETIME NOT NULL,
  UNIQUE KEY uq_cppde_chave (chave),
  KEY ix_cppde_raiz (raiz, presente),
  KEY ix_cppde_cnpj (cnpj),
  KEY ix_cppde_processo (processo),
  KEY ix_cppde_empresa (empresa_chave(120)),
  KEY ix_cppde_publicacao (publicacao_mais_recente)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 065-empresa-cnae.sql
-- ========================================================================
-- CNAEs (principal e secundários) de todos os estabelecimentos de cada raiz, da base aberta da Receita (Estabelecimentos*.zip,
-- colunas 11 e 12; tools/receita_vinculos.py lê, tools/doerj_vinculos.py grava, na mesma troca de empresa_receita).
-- Serve ao alerta "contrato fora do ramo principal" (RF-INX-4), CONTEXTO fora do score: o ramo do contrato só em CNAE secundário.
-- Só código de atividade de pessoa jurídica; nenhum dado pessoal. `principal = 1` é o CNAE da matriz (o mesmo de empresa_receita.cnae).
CREATE TABLE IF NOT EXISTS empresa_cnae (
  raiz CHAR(8) NOT NULL,
  cnae CHAR(7) NOT NULL,
  principal TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1: CNAE principal da matriz',
  edicao VARCHAR(7) DEFAULT NULL COMMENT 'edição da base da Receita, AAAA-MM',
  PRIMARY KEY (raiz, cnae),
  KEY ix_empresa_cnae_cnae (cnae)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 066-preco-unidade.sql
-- ========================================================================
-- Quantidade, unidade e valor lidos do despacho de dispensa ou inexigibilidade (RF-PU-1, AD-PU-1; tools/doerj_contratacoes.py, preco_unidade).
-- Os três juntos ou todos NULL: a extração prefere abster-se a errar. Preço por unidade = valor / quantidade, calculado no painel.
ALTER TABLE licitacao_publicacao
  ADD COLUMN quantidade INT UNSIGNED NULL COMMENT 'unidades compradas, lidas do despacho',
  ADD COLUMN unidade VARCHAR(20) NULL COMMENT 'vaga, inscricao, participante, aluno, licenca, assinatura, matricula, bolsa',
  ADD COLUMN valor DECIMAL(15,2) NULL COMMENT 'valor total do despacho (primeiro R$ da janela)';
-- RF-PU-5: o mesmo no extrato do contrato (objeto e VALOR), só compra de capacitação ou evento; a coluna `valor` (texto) não muda.
ALTER TABLE contratacao_instrumento
  ADD COLUMN quantidade INT UNSIGNED NULL COMMENT 'unidades compradas, lidas do objeto',
  ADD COLUMN unidade VARCHAR(20) NULL COMMENT 'vaga, inscricao, participante, aluno, matricula',
  ADD COLUMN valor_num DECIMAL(15,2) NULL COMMENT 'valor do extrato em número (campo VALOR)';


-- ========================================================================
-- 067-leitura-historico.sql
-- ========================================================================
-- Histórico do método de leitura de casos (RF-MET-5, AD-MET-1; app/Leitura.php, tools/leitura_casos.php).
-- Por fornecedor e achado: a primeira e a última vez em que o achado apareceu, a família, o grau e a versão das regras (hash do código de
-- leitura, do catálogo e do score). `reconstruido` = 1 quando a linha veio da reconstrução pela data do fato (`desde`), não de uma execução diária.
CREATE TABLE IF NOT EXISTS achado_historico (
  raiz CHAR(8) NOT NULL,
  achado VARCHAR(40) NOT NULL COMMENT 'fator de Empresas::PESOS ou alerta de contexto (Leitura::FAMILIAS)',
  familia VARCHAR(20) NOT NULL,
  grau VARCHAR(10) NOT NULL COMMENT 'anotacao ou pista',
  primeira DATE NOT NULL,
  ultima DATE NOT NULL,
  versao CHAR(12) NOT NULL,
  reconstruido TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (raiz, achado),
  KEY ix_achado_ultima (ultima)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- O caso do fornecedor: grau (padrao, pista, anotacao), famílias com pista e a data em que virou padrão (a primeira em que 3 famílias tinham pista em 24 meses).
CREATE TABLE IF NOT EXISTS caso_historico (
  raiz CHAR(8) NOT NULL PRIMARY KEY,
  grau VARCHAR(10) NOT NULL,
  familias VARCHAR(120) NOT NULL DEFAULT '',
  padrao_desde DATE NULL,
  primeira DATE NOT NULL,
  ultima DATE NOT NULL,
  versao CHAR(12) NOT NULL,
  reconstruido TINYINT(1) NOT NULL DEFAULT 0,
  KEY ix_caso_grau (grau, padrao_desde)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 068-ia-leitura.sql
-- ========================================================================
-- IA redatora e contraditora do método de leitura de casos (RF-MET-7, AD-MET-2; tools/leitura_ia.py, app/Leitura.php).
-- Uma linha por fornecedor e papel. `assinatura` é o sha1 dos achados enviados ao modelo: se os achados mudam, a assinatura muda e o
-- painel deixa de mostrar o texto (desatualizado) até o cron gerar de novo. `conteudo` guarda só o que passou nas travas
-- (frases com citação, número conferido e vocabulário limpo; explicações com achado existente); `descartados` conta o que a trava barrou.
-- status: ok, recusa (o modelo recusou), erro_modelo (falha da API ou resposta fora do esquema; o cron tenta de novo) ou travado
-- (a redatora ficou com menos da metade das frases: o resumo não é publicado).
CREATE TABLE IF NOT EXISTS ia_leitura (
  raiz CHAR(8) NOT NULL,
  papel VARCHAR(12) NOT NULL COMMENT 'redatora ou contraditora',
  versao_regras CHAR(12) NOT NULL,
  assinatura CHAR(40) NOT NULL,
  modelo VARCHAR(40) NOT NULL,
  versao_prompt VARCHAR(12) NOT NULL,
  gerado DATETIME NOT NULL,
  status VARCHAR(16) NOT NULL,
  conteudo JSON NULL,
  descartados INT NOT NULL DEFAULT 0,
  tokens_in INT NOT NULL DEFAULT 0,
  tokens_out INT NOT NULL DEFAULT 0,
  PRIMARY KEY (raiz, papel),
  KEY ix_ia_gerado (gerado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 069-orgao-historico.sql
-- ========================================================================
-- Histórico da leitura por órgão (RF-ORG-5, AD-ORG-1; app/Leitura.php, tools/leitura_casos.php). Como o caso_historico, mas a unidade é a sigla do SIGA
-- (SUBSTRING_INDEX(unidade, ' - ', 1)): grau (padrao, pista, anotacao, nenhum; fora_do_universo quando a unidade já esteve no universo e saiu), famílias com pista,
-- data em que virou padrão (o primeiro fim de trimestre desde 2021 em que 3 famílias tinham pista; depois, o dia da execução diária) e, por família, a primeira data
-- com pista (`familias_desde`, JSON família => data) para o relatório semanal dizer quem ganhou família. `cortes` guarda os cortes dos 10% medidos na última execução
-- e o tamanho do universo; `versao_regras` é o hash do código de leitura, do catálogo e do score. `reconstruido` = 1 quando a linha veio da reconstrução trimestral.
CREATE TABLE IF NOT EXISTS orgao_historico (
  sigla VARCHAR(60) NOT NULL PRIMARY KEY,
  nome VARCHAR(200) NULL,
  grau VARCHAR(20) NOT NULL,
  familias VARCHAR(120) NOT NULL DEFAULT '',
  padrao_desde DATE NULL,
  familias_desde JSON NULL,
  primeira DATE NOT NULL,
  ultima DATE NOT NULL,
  reconstruido TINYINT(1) NOT NULL DEFAULT 0,
  versao_regras CHAR(12) NOT NULL,
  cortes JSON NULL,
  KEY ix_orgao_grau (grau, padrao_desde)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 070-padrao-ate.sql
-- ========================================================================
-- Padrão vigente x encerrado (RF-MET-5; app/Leitura.php, Leitura::padraoAte). `padrao_desde` é a primeira vez em que 3 famílias convergiram; `padrao_ate` é a última
-- data em que ainda valiam 3 ou mais, e fica NULL quando o padrão vale hoje (vigente). Preenchido pela execução diária (sobrescreve sempre com o valor do dia) e pela reconstrução.
ALTER TABLE caso_historico
  ADD COLUMN padrao_ate DATE NULL COMMENT 'NULL = padrão vigente hoje; senão a última data com 3 ou mais famílias valendo (padrão encerrado)' AFTER padrao_desde;


-- ========================================================================
-- 071-caminhos-feedback.sql
-- ========================================================================
-- Retorno estruturado dos caminhos de verificação de benefícios fiscais.
--
-- A resposta é uma escolha fechada (ajudou, não se aplica, já sabia), sem texto livre e sem CPF. O acesso é o
-- identificador do link do painel que enviou o retorno; a chave é a raiz da empresa, a chave do contrato ou o
-- identificador da trilha. A chave única evita contar duas vezes o mesmo retorno do mesmo acesso; respostas
-- diferentes para o mesmo caminho continuam sendo retornos distintos.
CREATE TABLE IF NOT EXISTS caminho_feedback (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  caminho VARCHAR(20) NOT NULL,
  alvo VARCHAR(20) NOT NULL,
  chave VARCHAR(120) NOT NULL DEFAULT '',
  resposta VARCHAR(20) NOT NULL,
  acesso_id INT UNSIGNED NOT NULL,
  criado DATETIME NOT NULL,
  UNIQUE KEY uq_caminho_feedback (acesso_id, caminho, alvo, chave, resposta),
  KEY ix_caminho_feedback_caminho (caminho, criado),
  KEY ix_caminho_feedback_criado (criado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 072-risco-revisao-conferencia.sql
-- ========================================================================
-- Precisão por fator (RF-CGE-4, a partir da seção 5.3 do artigo da CGE-RJ). Até a 045 a revisão só guardava a marcação negativa
-- (falso positivo) e a dúvida; sem os acertos não havia denominador. Agora `decisao` ganha dois valores: 'confirmado' (conferido nos
-- documentos, o fator se sustenta) e 'inconclusivo' (conferido, mas falta documento para decidir; não conta contra a regra). Os dois
-- MANTÊM o fator no score: só 'falso_positivo' o tira (Empresas::descartar). Substituir uma marcação revoga a anterior; nada é apagado.
-- `regra_versao`: a versão das regras vigente na gravação (Empresas::VERSAO_REGRAS); NULL = linha anterior a esta migração.
-- `amostra`: o identificador da amostra de onde veio a conferência (Empresas::amostraConferencia); NULL = marcação avulsa. A precisão
-- estimada só vale para as linhas de amostra. Nenhuma linha antiga é alterada.
ALTER TABLE risco_revisao
  ADD COLUMN regra_versao VARCHAR(40) NULL COMMENT 'versão das regras na gravação (NULL = anterior ao registro de versão)' AFTER decisao,
  ADD COLUMN amostra VARCHAR(60) NULL COMMENT 'identificador da amostra da conferência (NULL = marcação avulsa)' AFTER regra_versao,
  MODIFY COLUMN decisao VARCHAR(20) NOT NULL DEFAULT 'falso_positivo' COMMENT 'falso_positivo, duvida, confirmado ou inconclusivo';


-- ========================================================================
-- 073-siga-boletim.sql
-- ========================================================================
-- Boletim diário dos contratos SIGA novos (RF-CGE-5, 17/12/2026). Só regras fixas, sem IA e sem e-mail.
--
-- A carga do SIGA (tools/doerj_siga.py) apaga e regrava siga_contrato inteira todo dia, então "novo" não pode sair da data de
-- contratação: sai da primeira carga em que o código apareceu. `siga_contrato_visto` guarda isso. primeira_carga NULL = o contrato
-- já existia quando o boletim começou (a primeira carga só semeia a tabela) e nunca é listado como novo. `reapareceu_em` marca o
-- contrato que sumiu de uma carga e voltou: reaparição não é fato novo e fica separada.
CREATE TABLE IF NOT EXISTS siga_contrato_visto (
  codigo INT UNSIGNED NOT NULL PRIMARY KEY COMMENT 'siga_contrato.codigo',
  primeira_carga DATE DEFAULT NULL COMMENT 'dia da primeira carga em que apareceu; NULL = já existia quando o boletim começou',
  ultima_carga DATE NOT NULL COMMENT 'dia da última carga em que apareceu',
  reapareceu_em DATE DEFAULT NULL COMMENT 'dia em que voltou depois de faltar em uma carga',
  KEY ix_visto_primeira (primeira_carga),
  KEY ix_visto_reapareceu (reapareceu_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Um boletim por dia de carga (tools/boletim_siga.php, app/Boletim.php). `dados` é o resultado de Boletim::avaliar em JSON; `regras`
-- é a versão das regras que o produziram (Boletim::REGRAS). REPLACE só depois de tudo calculado: falha não apaga o anterior.
CREATE TABLE IF NOT EXISTS siga_boletim (
  dia DATE NOT NULL PRIMARY KEY,
  gerado_em DATETIME NOT NULL,
  regras VARCHAR(40) NOT NULL,
  dados MEDIUMTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 074-atos-indice-data-numero.sql
-- ========================================================================
-- Índice da ordem padrão da busca (17/12/2026): data de publicação, número e id (o id vem junto, é a chave primária).
-- Sem ele, toda página depois da primeira ordenava os ~900 mil atos em arquivo temporário, e o disco temporário do MySQL da
-- hospedagem enchia ("Error writing file '/var/mysqltmp/...' (Errcode: 28 - No space left on device)"). Ver Acervo::ordem.
ALTER TABLE atos ADD INDEX ix_data_numero (data_pub, numero), ALGORITHM=INPLACE, LOCK=NONE;


-- ========================================================================
-- 075-alerj-emenda.sql
-- ========================================================================
-- Emendas impositivas da ALERJ (RF-EMD-1, 17/12/2026): portal de transparência novo da ALERJ, JSON aberto, com o CNPJ do beneficiário.
-- Carregada por tools/doerj_alerj_emendas.py (cron diário). Leitura pura na ficha da empresa e em /painel/emendas: não entra em
-- score, fator nem padrão. A execução (dotação, empenhado, liquidado, pago) é da emenda, não do pagamento ao beneficiário.
-- `justificativa` e `observacoes` da fonte não entram: não servem ao cruzamento.
CREATE TABLE IF NOT EXISTS alerj_emenda (
  identificador VARCHAR(20) NOT NULL PRIMARY KEY COMMENT 'cod_emenda da ALERJ; casa com a execução',
  ano SMALLINT UNSIGNED NOT NULL,
  numero INT UNSIGNED DEFAULT NULL,
  autor VARCHAR(200) NOT NULL COMMENT 'deputado autor (agente público)',
  valor DECIMAL(16,2) NOT NULL,
  orgao VARCHAR(255) DEFAULT NULL,
  uo VARCHAR(255) DEFAULT NULL,
  acao VARCHAR(255) DEFAULT NULL,
  objeto TEXT,
  beneficiario VARCHAR(400) DEFAULT NULL,
  municipio VARCHAR(120) DEFAULT NULL,
  cnpj CHAR(14) DEFAULT NULL COMMENT 'só com dígito verificador válido',
  modalidade VARCHAR(60) DEFAULT NULL,
  categoria VARCHAR(30) DEFAULT NULL COMMENT 'Revisada, A Revisar ou Impedida (impedimento técnico, não acusação)',
  dotacao DECIMAL(16,2) DEFAULT NULL COMMENT 'dotacao_atualizada somada da execução; NULL = execução não encontrada',
  empenhado DECIMAL(16,2) DEFAULT NULL,
  liquidado DECIMAL(16,2) DEFAULT NULL,
  pago DECIMAL(16,2) DEFAULT NULL,
  KEY ix_emenda_raiz (cnpj),
  KEY ix_emenda_ano (ano)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 076-atos-indices-ordens.sql
-- ========================================================================
-- Índices das ordens Espécie, Órgão e Status da busca (17/12/2026, RNF-14). Sem eles, a lista sem filtro nessas ordens ordenava os
-- ~900 mil atos em arquivo temporário, que enchia o disco do MySQL da hospedagem. A espécie é COALESCE(tipo, rotulo) (o tipo é nulo
-- nas matérias sem número, migração 002): vira coluna gerada VIRTUAL, que não ocupa espaço na linha, para poder ter índice.
-- Os índices novos começam pelas colunas de ix_tipo e ix_status, que ficam redundantes e saem. Ver Acervo::ORDENS.
ALTER TABLE atos ADD COLUMN especie VARCHAR(80) AS (COALESCE(tipo, rotulo)) VIRTUAL, ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE atos
  ADD INDEX ix_especie (especie, numero, data_pub),
  ADD INDEX ix_orgao_data (orgao, data_pub),
  ADD INDEX ix_status_data (status, data_pub),
  DROP INDEX ix_tipo,
  DROP INDEX ix_status,
  ALGORITHM=INPLACE, LOCK=NONE;


-- ========================================================================
-- 077-alerj-sancao.sql
-- ========================================================================
-- CADIM da ALERJ (RF-CAD-1, 18/12/2026): sanções do Cadastro de Inadimplentes, publicadas no portal de transparência da Assembleia.
-- Carregada por tools/doerj_alerj_cadim.py (cron diário). Leitura pura em /painel/sancionados e na ficha da empresa: não entra em
-- score, fator nem padrão. A página traz CPF de pessoa física sob o rótulo "CNPJ"; só pessoa jurídica com DV válido é gravada.
CREATE TABLE IF NOT EXISTS alerj_sancao (
  id_alerj INT UNSIGNED NOT NULL PRIMARY KEY COMMENT 'número do registro na página (sanctioned-company-<id>)',
  cnpj CHAR(14) NOT NULL COMMENT 'só pessoa jurídica com DV válido; CPF nunca é gravado',
  nome VARCHAR(300) NOT NULL,
  tipo VARCHAR(200) NOT NULL COMMENT 'rótulo do tipo de sanção, como a ALERJ escreve',
  situacao VARCHAR(20) DEFAULT NULL COMMENT 'Vigente ou Encerrada, como a página mostra no dia da carga',
  processo VARCHAR(60) DEFAULT NULL,
  inicio DATE DEFAULT NULL,
  fim DATE DEFAULT NULL,
  KEY ix_alerj_sancao_cnpj (cnpj)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 078-alerj-contrato.sql
-- ========================================================================
-- Contratos da ALERJ (RF-ACT-1, 18/12/2026): contratos em vigor publicados no portal de transparência da Assembleia, com o CNPJ do
-- contratado. Carregada por tools/doerj_alerj_contratos.py (cron diário). Leitura pura em /painel/alerj-contratos e na ficha da empresa:
-- a ALERJ é outro Poder, contratar com ela não é indício e não entra em score, fator nem padrão. Documento que não é CNPJ com DV válido
-- (pode ser pessoa física) não é gravado.
CREATE TABLE IF NOT EXISTS alerj_contrato (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  numero VARCHAR(40) NOT NULL COMMENT 'número original, como a ALERJ publica',
  cnpj CHAR(14) NOT NULL COMMENT 'só com dígito verificador válido',
  contratado VARCHAR(300) NOT NULL,
  valor DECIMAL(16,2) DEFAULT NULL,
  objeto TEXT,
  modalidade VARCHAR(120) DEFAULT NULL,
  situacao VARCHAR(40) DEFAULT NULL,
  tipo VARCHAR(40) DEFAULT NULL,
  inicio DATE DEFAULT NULL,
  fim DATE DEFAULT NULL COMMENT 'início e fim vazios na origem em 18/12/2026; gravados se aparecerem',
  visto_primeiro DATE NOT NULL,
  visto_ultimo DATE NOT NULL COMMENT 'a página só mostra os vigentes; saiu da lista = visto_ultimo antigo',
  UNIQUE KEY uq_alerj_contrato (numero, cnpj),
  KEY ix_alerj_contrato_cnpj (cnpj)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 078-contratacao-instrumento-tipo-numero.sql
-- ========================================================================
-- Índice de contratacao_instrumento por (tipo, numero) (18/12/2026). Empresas::instrumentosDoContrato() filtra por tipo e número e,
-- sem índice, lia as ~122 mil linhas (type=ALL, 1,4 a 1,7 s por ficha de contrato). tipo VARCHAR(20) e numero VARCHAR(60) cabem inteiros.
ALTER TABLE contratacao_instrumento ADD INDEX ix_contratacao_tipo_numero (tipo, numero), ALGORITHM=INPLACE, LOCK=NONE;


-- ========================================================================
-- 079-alerj-licitacao.sql
-- ========================================================================
-- Licitações da ALERJ (RF-ALI-1, 18/12/2026): editais publicados no portal de transparência da Assembleia (Sistema de Controle de
-- Licitações, SCL). Carregada por tools/doerj_alerj_licitacoes.py (cron diário). Leitura pura em /painel/alerj-licitacoes: a página não traz
-- vencedor nem CNPJ, então não há ligação com as empresas, com o score, com fator ou com padrão.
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
  visto_primeiro DATE NOT NULL,
  visto_ultimo DATE NOT NULL COMMENT 'a página só mostra as 20 primeiras de cada modalidade',
  KEY ix_alerj_licitacao_sessao (sessao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- 080-contratacao-selo.sql
-- ========================================================================
-- Selo de proveniência dos derivados de contratação (25/12/2026). CANDIDATA: não aplicar em produção (NO-GO até a
-- prova no Percona descartável e a definição dos consumidores; ver docs/contratacoes-selo-proveniencia.md).
-- Aditiva e idempotente: só cria tabela nova; nenhuma tabela existente é alterada. hash_fonte = SHA-256 canônico
-- (com tipos; NULL != '') dos seis campos de atos/ato_corpo lidos por tools/doerj_contratacoes.py; versao = versão
-- do algoritmo. Sem selo = legado DESCONHECIDO (não válido, não defasado). Sem backfill automático.
CREATE TABLE IF NOT EXISTS contratacao_selo (
  ato_id VARCHAR(191) NOT NULL PRIMARY KEY,
  versao TINYINT UNSIGNED NOT NULL,
  hash_fonte CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  selado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_contratacao_selo_ato FOREIGN KEY (ato_id) REFERENCES atos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


SET FOREIGN_KEY_CHECKS = 1;
