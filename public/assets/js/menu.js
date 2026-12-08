// Gaveta do menu no celular, atalho "/" para a busca e Esc para fechar.
const botao = document.querySelector('.menu-botao');
const abrir = (sim) => {
  document.body.classList.toggle('menu-aberto', sim);
  botao?.setAttribute('aria-expanded', String(sim));
  if (sim) document.querySelector('.lateral a[aria-current], .lateral a')?.focus();
};
botao?.addEventListener('click', () => abrir(!document.body.classList.contains('menu-aberto')));
document.addEventListener('click', (e) => {
  if (document.body.classList.contains('menu-aberto') && !e.target.closest('.lateral, .menu-botao')) abrir(false);
});
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && document.body.classList.contains('menu-aberto')) { abrir(false); botao?.focus(); }
  const campo = /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement?.tagName ?? '');
  if (e.key === '/' && !campo && !e.ctrlKey && !e.metaKey) {
    const q = document.getElementById('q-lateral');
    if (q && q.offsetParent) { e.preventDefault(); q.focus(); }
  }
});
// No celular os filtros começam recolhidos: os números e a lista vêm primeiro.
if (matchMedia('(max-width: 52rem)').matches) {
  document.querySelectorAll('details.recolhe-filtros[open]').forEach((d) => d.removeAttribute('open'));
}
// "← Voltar" da ficha: volta no histórico quando a pessoa veio de uma página do site; se não, segue o link.
document.querySelectorAll('a[data-voltar]').forEach((a) => a.addEventListener('click', (e) => {
  if (document.referrer.startsWith(location.origin + '/') && history.length > 1) { e.preventDefault(); history.back(); }
}));
