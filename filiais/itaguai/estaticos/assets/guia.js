/* Guia da gravidez (/gravidez/ e matérias) — Cruz Vermelha Brasileira, Filial de Itaguaí.
 *
 * 1. Calculadora rápida: a data da última menstruação vai para a calculadora completa pelo sessionStorage
 *    do próprio navegador (nunca pelo endereço, que chegaria ao servidor e ao Analytics). A calculadora lê,
 *    apaga e calcula na hora (assets/gravidez.js).
 * 2. Vídeos: nada é baixado do YouTube até a pessoa tocar em "assistir"; aí entra o player do
 *    youtube-nocookie.com.
 * Medição (GA4, só com a estatística aceita no aviso de cookies): calculadora_rapida e video_iniciado,
 * sem datas.
 */
(function () {
  'use strict';

  var CHAVE = 'cvbi_gr_dum';
  function medir(nome, params) {
    var m = window.cvbiMedicao, c = m && m.ler ? m.ler() : null;
    if (c && c.estatistica && typeof window.gtag === 'function') window.gtag('event', nome, params || {});
  }

  // 1. Calculadora rápida
  Array.prototype.forEach.call(document.querySelectorAll('form[data-calc-rapida]'), function (form) {
    var campo = form.querySelector('input[type="date"]');
    var recado = form.parentNode.querySelector('.gr-erro');
    try { campo.max = new Date().toISOString().slice(0, 10); } catch (e) { /* navegador antigo: sem limite */ }
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var v = campo.value;
      if (!/^\d{4}-\d{2}-\d{2}$/.test(v)) {
        if (recado) recado.textContent = 'Escolha o primeiro dia da sua última menstruação.';
        campo.focus();
        return;
      }
      try { sessionStorage.setItem(CHAVE, v); } catch (err) { /* sem sessionStorage: a pessoa digita de novo lá */ }
      medir('calculadora_rapida', { pagina: location.pathname });
      location.href = '/calculadora-gestacional/';
    });
  });

  // 2. Vídeos
  Array.prototype.forEach.call(document.querySelectorAll('[data-video]'), function (botao) {
    botao.addEventListener('click', function () {
      var id = botao.getAttribute('data-video');
      if (!/^[A-Za-z0-9_-]{11}$/.test(id)) return;
      var quadro = document.createElement('iframe');
      quadro.src = 'https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0&hl=pt-BR&cc_lang_pref=pt';
      quadro.title = botao.getAttribute('data-titulo') || 'Vídeo';
      quadro.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
      quadro.allowFullscreen = true;
      quadro.referrerPolicy = 'strict-origin-when-cross-origin';
      botao.parentNode.replaceChild(quadro, botao);
      quadro.focus();
      medir('video_iniciado', { video: id, pagina: location.pathname });
    });
  });
})();
