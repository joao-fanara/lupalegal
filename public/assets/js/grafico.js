/*
 * Dica dos gráficos de crédito suplementar: ao passar o mouse ou levar o foco do teclado a uma coluna, mostra os valores do decreto
 * numa caixa legível (a primeira linha em destaque). Sem este script a página funciona igual: cada coluna tem o seu <title>, que o navegador
 * mostra sozinho. Com o script, o <title> sai para a dica não aparecer duas vezes.
 */
(function () {
  var colunas = document.querySelectorAll('.grafico-credito [data-dica]');
  if (!colunas.length) return;
  var caixa = document.createElement('div');
  caixa.className = 'dica-grafico';
  caixa.setAttribute('role', 'tooltip');
  caixa.hidden = true;
  document.body.appendChild(caixa);

  function mostra(el, x, y) {
    var linhas = (el.getAttribute('data-dica') || '').split('\n');
    caixa.textContent = '';
    linhas.forEach(function (texto, i) {
      var p = document.createElement(i === 0 ? 'strong' : 'span');
      p.textContent = texto;
      caixa.appendChild(p);
    });
    caixa.hidden = false;
    var r = caixa.getBoundingClientRect();
    var esq = Math.min(x + 14, window.innerWidth - r.width - 8);
    var topo = y + 16 + r.height > window.innerHeight ? y - r.height - 12 : y + 16;
    caixa.style.left = Math.max(8, esq) + window.scrollX + 'px';
    caixa.style.top = Math.max(8, topo) + window.scrollY + 'px';
  }
  function esconde() { caixa.hidden = true; }

  colunas.forEach(function (el) {
    var t = el.querySelector('title');
    if (t) t.remove();
    el.addEventListener('mousemove', function (ev) { mostra(el, ev.clientX, ev.clientY); });
    el.addEventListener('mouseleave', esconde);
    el.addEventListener('focus', function () {
      var r = el.getBoundingClientRect();
      mostra(el, r.right, r.top + r.height / 3);
    });
    el.addEventListener('blur', esconde);
  });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') esconde(); });
  window.addEventListener('scroll', esconde, { passive: true });
})();
