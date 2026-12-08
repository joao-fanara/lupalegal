// Arrasto dos nós do grafo ampliado (svg[data-arrastavel]). O desenho vem pronto do servidor: cada nó traz data-no, data-x e data-y
// (centro original); cada aresta é <g data-de data-para data-t> com <line> e, às vezes, <text> do rótulo. Aqui só se move o nó por
// transform (atributo SVG, a CSP bloqueia style) e se refaz a linha e o rótulo. Nada persiste; "Reorganizar" volta ao desenho original.
// Arrasto menor que 4 px é clique (os nós de vinculada são links); sem JavaScript o grafo é o mesmo, só fixo.
(function () {
  'use strict';
  var LIMIAR = 4;

  function prepara(svg) {
    var nos = {};
    svg.querySelectorAll('[data-no]').forEach(function (g) { nos[g.getAttribute('data-no')] = { el: g, dx: 0, dy: 0 }; });
    var arestas = [];
    svg.querySelectorAll('.g-ar-g').forEach(function (g) {
      var l = g.querySelector('line');
      arestas.push({
        de: nos[g.getAttribute('data-de')], para: nos[g.getAttribute('data-para')], t: parseFloat(g.getAttribute('data-t')),
        l: l, rot: g.querySelector('text'),
        x1: parseFloat(l.getAttribute('x1')), y1: parseFloat(l.getAttribute('y1')), x2: parseFloat(l.getAttribute('x2')), y2: parseFloat(l.getAttribute('y2'))
      });
    });

    function refaz(a) {
      var x1 = a.x1 + (a.de ? a.de.dx : 0), y1 = a.y1 + (a.de ? a.de.dy : 0), x2 = a.x2 + (a.para ? a.para.dx : 0), y2 = a.y2 + (a.para ? a.para.dy : 0);
      a.l.setAttribute('x1', x1); a.l.setAttribute('y1', y1); a.l.setAttribute('x2', x2); a.l.setAttribute('y2', y2);
      if (a.rot) {
        a.rot.setAttribute('x', Math.round((x1 + (x2 - x1) * a.t) * 10) / 10);
        a.rot.setAttribute('y', Math.round((y1 + (y2 - y1) * a.t - 4) * 10) / 10);
      }
    }
    function move(no, dx, dy) {
      no.dx = dx; no.dy = dy;
      if (dx || dy) { no.el.setAttribute('transform', 'translate(' + dx + ' ' + dy + ')'); } else { no.el.removeAttribute('transform'); }
      arestas.forEach(function (a) { if (a.de === no || a.para === no) { refaz(a); } });
    }
    function ponto(ev) {
      var p = svg.createSVGPoint(); p.x = ev.clientX; p.y = ev.clientY;
      return p.matrixTransform(svg.getScreenCTM().inverse());
    }

    var arrasto = null, arrastou = false;
    svg.classList.add('grafo-svg--arrasta');
    svg.addEventListener('pointerdown', function (ev) {
      var g = ev.target.closest ? ev.target.closest('[data-no]') : null;
      if (arrasto || !ev.isPrimary || !g || !nos[g.getAttribute('data-no')] || (ev.pointerType === 'mouse' && ev.button !== 0)) { return; }
      var no = nos[g.getAttribute('data-no')], p = ponto(ev);
      arrasto = { no: no, id: ev.pointerId, cx: ev.clientX, cy: ev.clientY, px: p.x, py: p.y, bx: no.dx, by: no.dy, ativo: false };
      arrastou = false;
    });
    svg.addEventListener('pointermove', function (ev) {
      if (!arrasto || ev.pointerId !== arrasto.id) { return; }
      if (!arrasto.ativo) {
        if (Math.abs(ev.clientX - arrasto.cx) < LIMIAR && Math.abs(ev.clientY - arrasto.cy) < LIMIAR) { return; }
        arrasto.ativo = true; arrastou = true;
        svg.setPointerCapture(ev.pointerId);   // só ao passar do limiar: um clique simples segue para o link
        svg.classList.add('grafo-svg--agarrado');
      }
      var p = ponto(ev);
      move(arrasto.no, arrasto.bx + p.x - arrasto.px, arrasto.by + p.y - arrasto.py);
      ev.preventDefault();
    });
    function solta(ev) {
      if (!arrasto || ev.pointerId !== arrasto.id) { return; }
      if (arrasto.ativo && svg.hasPointerCapture(ev.pointerId)) { svg.releasePointerCapture(ev.pointerId); }
      arrasto = null;
      svg.classList.remove('grafo-svg--agarrado');
      if (arrastou) { setTimeout(function () { arrastou = false; }, 0); }   // o click que vem logo depois do arrasto é engolido
    }
    svg.addEventListener('pointerup', solta);
    svg.addEventListener('pointercancel', solta);
    svg.addEventListener('click', function (ev) { if (arrastou) { ev.preventDefault(); ev.stopPropagation(); } }, true);
    svg.addEventListener('dragstart', function (ev) { ev.preventDefault(); });

    var d = svg.closest('dialog'), b = d ? d.querySelector('[data-reorganiza]') : null;
    if (b) {
      b.hidden = false;
      b.addEventListener('click', function () { Object.keys(nos).forEach(function (k) { move(nos[k], 0, 0); }); });
    }
  }

  document.querySelectorAll('svg[data-arrastavel]').forEach(prepara);
})();
