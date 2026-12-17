<?php

/**
 * Modelo de configuração. Copie para `config/config.php` e preencha.
 *
 * `config/config.php` NUNCA é versionado — ver o `.gitignore`. Senha de banco
 * não entra em repositório, não entra em documentação e não passa por conversa.
 */

declare(strict_types=1);

return [
    'ambiente' => 'desenvolvimento', // desenvolvimento | producao
    // Endereço público do painel (ex.: 'https://lupalegal.rio'); vazio = o painel continua em /painel/ do próprio host.
    // Preenchido, qualquer outro host que receba /painel/... responde 301 para este. Ler com config_valor('painel_url').
    'painel_url' => '',
    // Endereço do portal público, usado nos links do painel quando ele roda no domínio próprio (função portal()). Padrão: https://doerj.rio.
    'portal_url' => 'https://doerj.rio',
    'debug'    => true,              // sempre false em produção
    'ga_id'    => '',                // ID de medição do GA4 (G-...), só na home do lupalegal.rio; vazio = sem Analytics

    'banco' => [
        'host'    => '127.0.0.1',
        'porta'   => 3306,
        'nome'    => 'doerj',
        'usuario' => '',
        'senha'   => '',
    ],

    /*
     * O aviso que aparece no rodapé de toda página.
     *
     * Enquanto este endereço for da hospedagem particular do responsável
     * técnico, ele precisa dizer isso: publicar em nome do órgão é ato do
     * órgão, e quem chega tem direito de saber onde está.
     */
    'homologacao' => true,

    /*
     * Pasta dos dossiês do painel (/painel/dossies): arquivos .md fora do
     * repositório, porque os estudos de caso nominais não vão para o git.
     * Sem a chave, usa $HOME/doerj-var/dossies.
     */
    // 'dossies_dir' => '/caminho/fora/do/codigo/dossies',
];
