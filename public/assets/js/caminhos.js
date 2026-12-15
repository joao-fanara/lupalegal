// Faixa de "Caminhos de verificação": melhoria progressiva, sem rotação automática.
// Sem este script (ou sem JavaScript) os cartões já estão no HTML e ficam empilhados pelo CSS.
document.querySelectorAll('[data-caminhos]').forEach(function (secao) {
  var lista = secao.querySelector('.caminhos__lista');
  var anterior = secao.querySelector('[data-caminhos-anterior]');
  var proximo = secao.querySelector('[data-caminhos-proximo]');
  if (!lista || !anterior || !proximo) { return; }
  if (lista.querySelectorAll('.caminho').length < 2) { return; }

  secao.classList.add('caminhos--ativo');
  lista.classList.add('caminhos__lista--faixa');
  anterior.hidden = false;
  proximo.hidden = false;

  var reduzir = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var comportamento = reduzir ? 'auto' : 'smooth';
  var passo = function () {
    var primeiro = lista.querySelector('.caminho');
    return primeiro ? Math.max(240, primeiro.getBoundingClientRect().width + 16) : 320;
  };
  var mover = function (direcao) {
    if (typeof lista.scrollBy === 'function') {
      lista.scrollBy({ left: direcao * passo(), behavior: comportamento });
    } else {
      lista.scrollLeft += direcao * passo();
    }
  };
  anterior.addEventListener('click', function () { mover(-1); });
  proximo.addEventListener('click', function () { mover(1); });
  var atualizar = function () {
    anterior.disabled = lista.scrollLeft <= 2;
    proximo.disabled = lista.scrollLeft + lista.clientWidth >= lista.scrollWidth - 2;
  };
  lista.addEventListener('scroll', atualizar, { passive: true });
  window.addEventListener('resize', atualizar);
  atualizar();
});
