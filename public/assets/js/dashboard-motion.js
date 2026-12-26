/* Movimento progressivo: sem JS, sem observador ou com redução, o estado final já está disponível. */
(function () {
  'use strict';
  if (!('IntersectionObserver' in window) || !window.matchMedia || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const groups = document.querySelectorAll('[data-lupa-motion]');
  if (!groups.length) return;
  const observer = new IntersectionObserver(function (entries) {
    for (const entry of entries) {
      if (!entry.isIntersecting) continue;
      entry.target.classList.add('lupa-motion-on');
      observer.unobserve(entry.target);
    }
  }, {threshold: 0.12});
  groups.forEach(function (group) { observer.observe(group); });
})();
