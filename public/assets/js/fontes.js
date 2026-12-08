/* Lupa Legal: palco flutuante "As fontes que o painel cruza". Grade infinita em 3D com deriva lenta, arraste e profundidade/desfoque pela
   distância ao centro (padrão do palco de labs). Os cartões do palco são clones dos <li> da lista, que continua no DOM (visualmente oculta,
   lida pelo leitor de tela); o palco é decorativo (aria-hidden), sem link nem clique. Sem JS a lista aparece como grade de cartões. */
(function () {
  'use strict';
  var secao = document.getElementById('fontes');
  var lista = secao && secao.querySelector('ul.fontes');
  var itens = lista ? Array.prototype.slice.call(lista.children) : [];
  if (!itens.length) { return; }

  var parado = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var palco = document.createElement('div');
  palco.className = 'flutua';
  palco.setAttribute('aria-hidden', 'true');
  var palavra = document.createElement('p');
  palavra.className = 'flutua-palavra';
  palavra.textContent = 'Fontes';
  var grade = document.createElement('div');
  grade.className = 'flutua-grade';
  palco.append(palavra, grade);
  secao.appendChild(palco);
  lista.classList.add('visualmente-oculto');

  var cards = [], W, H, CW, CH, cols, rows, vw, vh;
  var ox = 0, oy = 0, vx = parado ? 0 : -0.35, vy = parado ? 0 : -0.2, arrasto = null, rodando = false;
  function volta(v, m) { return ((v % m) + m) % m; }

  function monta() {
    vw = palco.clientWidth; vh = palco.clientHeight;
    if (!vw || !vh) { return; }
    W = Math.min(280, vw * 0.72); H = W * 180 / 280; CW = W * 1.45; CH = H * 1.75;
    cols = Math.ceil(vw / CW) + 2; rows = Math.ceil(vh / CH) + 2;
    grade.textContent = ''; cards = [];
    var n = itens.length, esc = [];
    for (var r = 0; r < rows; r++) {
      for (var c = 0; c < cols; c++) {
        // Uma fonte que nenhum vizinho (com volta) já usa; se não houver, aceita repetir.
        var perto = {};
        for (var dr = -1; dr <= 1; dr++) { for (var dc = -1; dc <= 1; dc++) { perto[esc[volta(r + dr, rows) * cols + volta(c + dc, cols)]] = true; } }
        var i = (c + r * 5) % n;
        for (var t = 0; t < n && perto[i]; t++) { i = (i + 1) % n; }
        esc[r * cols + c] = i;
        var el = document.createElement('div');
        el.className = 'fonte flutua-card';
        el.innerHTML = itens[i].innerHTML;
        el.style.width = W + 'px'; el.style.height = H + 'px';
        grade.appendChild(el); cards.push({ el: el, c: c, r: r });
      }
    }
  }

  function quadro() {
    if (!cards.length) { return; }
    if (!arrasto) {
      ox += vx; oy += vy;
      if (!parado) { vx += (-0.35 - vx) * 0.03; vy += (-0.2 - vy) * 0.03; }
    }
    var TW = cols * CW, TH = rows * CH, sy = parado ? 0 : window.scrollY * 0.25, R = Math.max(vw, vh) / 2;
    for (var k = 0; k < cards.length; k++) {
      var cd = cards[k];
      var x = volta(cd.c * CW + ox, TW) - CW + CW / 2;
      var y = volta(cd.r * CH + (cd.c % 2) * CH / 2 + oy - sy, TH) - CH + CH / 2;
      var nx = (x - vw / 2) / R, ny = (y - vh / 2) / R, d = Math.hypot(nx, ny);
      var ry = -Math.max(-1, Math.min(1, nx)) * 30, rx = Math.max(-1, Math.min(1, ny)) * 24;
      cd.el.style.transform = 'translate3d(' + (x - W / 2) + 'px,' + (y - H / 2) + 'px,' + (-d * d * 260) + 'px) rotateY(' + ry + 'deg) rotateX(' + rx + 'deg)';
      cd.el.style.filter = d > 0.6 ? 'blur(' + ((d - 0.6) * 5).toFixed(1) + 'px)' : '';
    }
    if (rodando) { window.requestAnimationFrame(quadro); }
  }

  // Arraste (mouse, toque e caneta). O toque só arrasta na horizontal: a vertical continua sendo a rolagem da página (touch-action: pan-y).
  palco.addEventListener('pointerdown', function (e) { arrasto = { x: e.clientX, y: e.clientY }; palco.setPointerCapture(e.pointerId); palco.classList.add('arrasta'); });
  palco.addEventListener('pointermove', function (e) {
    if (!arrasto) { return; }
    var dx = e.clientX - arrasto.x, dy = e.pointerType === 'mouse' ? e.clientY - arrasto.y : 0;
    ox += dx; oy += dy; vx = dx; vy = dy; arrasto = { x: e.clientX, y: e.clientY };
  });
  function fim() { arrasto = null; palco.classList.remove('arrasta'); if (parado) { vx = vy = 0; } }
  palco.addEventListener('pointerup', fim);
  palco.addEventListener('pointercancel', fim);

  // Só anima com o palco visível.
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function (es) {
      var antes = rodando; rodando = es[es.length - 1].isIntersecting;
      if (rodando && !antes) { quadro(); }
    }).observe(palco);
  } else { rodando = true; }
  var espera;
  window.addEventListener('resize', function () { clearTimeout(espera); espera = setTimeout(function () { monta(); quadro(); }, 150); });
  monta(); quadro();
})();
