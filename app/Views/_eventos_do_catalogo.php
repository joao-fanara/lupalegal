<?php
/**
 * "Contratos em eventos do catálogo" (RF-EVT-4): só quando há contrato do fornecedor ou da unidade em evento do catálogo; com link para cada evento.
 * @var list<array> $eventosDoCatalogo  Eventos::doFornecedor() ou Eventos::doOrgao()
 * @var string $idEventos  id do título, para o aria-labelledby
 */
declare(strict_types=1);
if (!$eventosDoCatalogo) { return; }
?>
<section class="painel" aria-labelledby="<?= e($idEventos) ?>"><h2 id="<?= e($idEventos) ?>">Contratos em eventos do catálogo <span class="apoio">(<?= count($eventosDoCatalogo) ?>)</span></h2>
  <p class="apoio">O contrato entra pelo texto do objeto, quando ele traz o nome de um evento confirmado no catálogo. Ver a leitura do evento.</p>
  <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Contratos em eventos do catálogo, tabela com rolagem horizontal"><table class="tabela">
    <caption>Contratos em eventos do catálogo</caption>
    <thead><tr><th scope="col">Evento</th><th scope="col" class="num">Contratos</th><th scope="col" class="num">Valor</th><th scope="col">Edições (ano da contratação)</th></tr></thead>
    <tbody>
<?php foreach ($eventosDoCatalogo as $x): ?>
      <tr><th scope="row"><a href="/painel/evento/<?= e(rawurlencode($x['id'])) ?>"><?= e($x['nome']) ?></a></th><td class="num"><?= (int) $x['contratos'] ?></td>
        <td class="num"><?= e('R$ ' . number_format((float) $x['valor'], 2, ',', '.')) ?></td><td><?= e(implode(', ', $x['anos'])) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
</section>
