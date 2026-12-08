/* Lupa Legal: a lupa percorre a folha conforme a rolagem do palco "Como funciona". Vanilla, um só loop de requestAnimationFrame.
   Sem JS (ou com movimento reduzido) a página é estática e completa; aqui só se melhora o que já está no HTML. */
(function () {
  'use strict';
  document.documentElement.classList.add('js');
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }

  var palco = document.getElementById('como-funciona');
  var folha = palco && palco.querySelector('.folha');
  var corpo = palco && palco.querySelector('.palco-corpo');
  var itens = palco ? palco.querySelectorAll('.passos > li') : [];
  var lupa = folha && folha.querySelector('.lupa');
  if (!lupa || itens.length !== 4) { return; }

  var linhas = [1, 2, 3, 4].map(function (n) { return folha.querySelector('.alvo-' + n); });
  var alvos = linhas.map(function (el) { var b = el.getBBox(); return { x: b.x + b.width / 2, y: b.y + b.height / 2 }; });
  var inicio = { x: 260, y: 80 };

  // A legenda é montada aqui, com o texto da própria <ol> (que segue no DOM, lida por leitor de tela). aria-hidden evita ler duas vezes.
  var legenda = document.createElement('div');
  legenda.className = 'legenda';
  legenda.setAttribute('aria-live', 'polite');
  legenda.setAttribute('aria-hidden', 'true');
  var rotulo = document.createElement('p'); rotulo.className = 'rotulo';
  var titulo = document.createElement('h3');
  var texto = document.createElement('p');
  var indicador = document.createElement('div'); indicador.className = 'indicador';
  var barras = [0, 1, 2, 3].map(function () { var s = document.createElement('span'); indicador.appendChild(s); return s; });
  legenda.append(rotulo, titulo, texto, indicador);
  corpo.appendChild(legenda);

  var facil = function (t) { return 1 - Math.pow(1 - t, 3); };
  var ultimo = -1, ultimoP = -1;

  function desenha(p) {
    var q = Math.min(Math.max((p - 0.06) / 0.86, 0), 1) * 4;
    var i = Math.min(3, Math.floor(q));
    var k = q - i;
    var de = i === 0 ? inicio : alvos[i - 1], para = alvos[i], e = facil(k);
    lupa.setAttribute('transform', 'translate(' + (de.x + (para.x - de.x) * e).toFixed(1) + ' ' + (de.y + (para.y - de.y) * e).toFixed(1) + ')');
    linhas.forEach(function (el, j) { el.classList.toggle('acesa', j < i || (j === i && k > 0.6)); });
    if (i !== ultimo) {
      ultimo = i;
      rotulo.textContent = 'Passo ' + (i + 1) + ' de 4';
      titulo.textContent = itens[i].querySelector('h3').textContent;
      texto.textContent = itens[i].querySelector('p').textContent;
      barras.forEach(function (b, j) { b.classList.toggle('cheia', j <= i); });
    }
  }

  function quadro() {
    var r = palco.getBoundingClientRect(), total = r.height - window.innerHeight;
    var p = total > 0 ? Math.min(Math.max(-r.top / total, 0), 1) : 0;
    if (p !== ultimoP) { ultimoP = p; desenha(p); }
    window.requestAnimationFrame(quadro);
  }
  window.requestAnimationFrame(quadro);
})();
