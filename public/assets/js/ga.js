// Google Analytics só na home do lupalegal.rio (app/Views/painel/entrada.php). Arquivo próprio porque a CSP proíbe script
// embutido. Manda só origem + caminho, sem consulta nem âncora, e sem sinal de anúncio.
(function () {
  var s = document.currentScript, id = s && s.getAttribute('data-ga');
  if (!id) return;
  window.dataLayer = window.dataLayer || [];
  window.gtag = function () { window.dataLayer.push(arguments); };
  window.gtag('js', new Date());
  window.gtag('config', id, {
    page_location: location.origin + location.pathname,
    allow_google_signals: false,
    allow_ad_personalization_signals: false
  });
})();
