// Caminhos de verificação: cada trilha é um details/summary nativo. O HTML já chega com todas abertas;
// com JavaScript a lista vira um índice compacto (linhas fechadas), a trilha apontada na âncora abre e
// a impressão abre todas. Sem rotação automática e sem mover o foco.
document.querySelectorAll('[data-caminhos]').forEach(function (secao) {
  var itens = Array.prototype.slice.call(secao.querySelectorAll('details.caminho__abertura'));
  if (itens.length < 2) { return; }

  itens.forEach(function (item) { item.open = false; });

  var abrirAncora = function () {
    if (!window.location.hash) { return; }
    var id = '';
    try { id = decodeURIComponent(window.location.hash.slice(1)); } catch (erro) { id = window.location.hash.slice(1); }
    var alvo = id ? document.getElementById(id) : null;
    if (!alvo) { return; }
    var detalhe = alvo.matches('details.caminho__abertura') ? alvo : alvo.querySelector('details.caminho__abertura');
    if (detalhe) { detalhe.open = true; }
  };
  abrirAncora();
  window.addEventListener('hashchange', abrirAncora);

  var antesDeImprimir = null;
  window.addEventListener('beforeprint', function () {
    antesDeImprimir = itens.map(function (item) { return item.open; });
    itens.forEach(function (item) { item.open = true; });
  });
  window.addEventListener('afterprint', function () {
    if (!antesDeImprimir) { return; }
    itens.forEach(function (item, i) { item.open = antesDeImprimir[i]; });
    antesDeImprimir = null;
  });
});
