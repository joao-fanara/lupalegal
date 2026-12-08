// Abre e fecha <dialog> modal: data-abre="id" no botão, data-fecha no botão de dentro. Esc fecha (nativo) e o foco volta ao botão que abriu.
// Sem JavaScript (ou sem <dialog>) o botão fica com hidden e o conteúdo pequeno da página segue visível.
if (typeof HTMLDialogElement === 'function') {
  document.querySelectorAll('[data-abre]').forEach(function (b) {
    var d = document.getElementById(b.getAttribute('data-abre'));
    if (!d) { return; }
    b.hidden = false;
    b.addEventListener('click', function () { d.showModal(); });
    d.addEventListener('close', function () { b.focus(); });
    d.addEventListener('click', function (ev) { if (ev.target === d) { d.close(); } });
    d.querySelectorAll('[data-fecha]').forEach(function (f) { f.addEventListener('click', function () { d.close(); }); });
  });
}
