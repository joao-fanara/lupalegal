// Botão "Copiar nº" ao lado dos processos do SEI: a pesquisa pública do SEI-RJ exige captcha e não aceita o número
// pelo endereço, então o portal copia o número para colar lá. Sem JavaScript o botão fica oculto e o número segue visível.
document.querySelectorAll('[data-copiar], [data-copiar-de]').forEach(function (b) {
  b.hidden = false;
  b.addEventListener('click', function () {
    var de = b.getAttribute('data-copiar-de');   // copia o conteúdo de um campo (ex.: o resumo de triagem)
    var texto = de ? document.getElementById(de).value : b.getAttribute('data-copiar');
    var feito = function () { var r = b.textContent; b.textContent = 'Copiado'; setTimeout(function () { b.textContent = r; }, 1500); };
    if (navigator.clipboard) { navigator.clipboard.writeText(texto).then(feito, function () {}); }
  });
});

// "Imprimir esta ficha": o botão nasce oculto no HTML; sem JavaScript não haveria o que ligar.
document.querySelectorAll('[data-imprimir]').forEach(function (b) {
  b.hidden = false;
  b.addEventListener('click', function () { window.print(); });
});
