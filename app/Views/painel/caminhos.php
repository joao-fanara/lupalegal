<?php
/**
 * Biblioteca de caminhos de verificação ligados a benefícios fiscais e incentivos.
 *
 * Leitura pura: não altera score, pesos, fatores, limiares ou regras de casamento. Cada trilha diz o que
 * perguntar, o que conferir, as fontes e o que não se pode concluir. Os cartões podem devolver um retorno
 * estruturado, que vai para a área interna e não tem texto livre.
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
require_once __DIR__ . '/_caminhos.php';

$trilhas = CaminhosBeneficios::trilhas();
ob_start();
?>
<h1 class="titulo">Caminhos de verificação</h1>
<p class="apoio">Benefícios fiscais e incentivos são contexto para conferir, não conclusão. A biblioteca reúne
perguntas que podem ser feitas a partir desses dados, com o que comparar, onde olhar e o que uma coincidência
não prova. Nenhum caminho altera o score ou cria uma classificação de risco.</p>
<?= pn_aviso_do_get() ?>
<section class="painel" aria-labelledby="caminhos-como">
  <h2 id="caminhos-como">Como usar</h2>
  <p>Escolha uma pergunta e siga os passos. Os links levam às telas que mostram os fatos; a decisão sobre o que
  eles significam continua dependendo da leitura do processo e das fontes oficiais.</p>
  <ul class="lista">
    <li><strong>Não é conclusão.</strong> O painel não afirma que um contrato decorra de um benefício, que uma sanção atinja o incentivo ou que um vínculo seja controle comum.</li>
    <li><strong>A data importa.</strong> Compare a vigência do benefício com a data do contrato, da sanção, da licitação ou do evento societário, e diga qual data usou.</li>
    <li><strong>A fonte importa.</strong> Cada trilha lista as bases consultadas e o que cada uma não informa; confira a publicação e o processo antes de concluir.</li>
  </ul>
  <p><a class="botao" href="/painel/beneficios">Abrir a base de benefícios fiscais</a></p>
</section>
<?= pn_caminhos_biblioteca($trilhas, (string) ($csrf ?? '')) ?>
<?php
$conteudo = ob_get_clean();
$titulo = 'Caminhos de verificação';
$scripts = ['/assets/js/caminhos.js'];
require __DIR__ . '/_layout.php';
