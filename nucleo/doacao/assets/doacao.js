/* Doação online por PIX (núcleo das filiais). A API fica em /doe/api/doacao.php.
 *
 * 1. Pergunta à API se a doação online está ligada (?acao=info). Desligada, a página mostra os outros
 *    caminhos (WhatsApp, e-mail) e nada mais muda.
 * 2. Valor → dados → PIX na própria página (QR e copia e cola). O endereço ganha ?t=<token>, para a pessoa
 *    poder voltar ou recarregar sem perder o PIX.
 * 3. Enquanto o PIX está aberto, consulta a situação a cada 5 s (o servidor reconsulta a Únicopag) e mostra
 *    o agradecimento quando o pagamento entra. O comprovante vai por e-mail, pelo servidor.
 * Medição (GA4, só com a estatística aceita no aviso de cookies): begin_checkout e purchase, em reais.
 */
(function () {
  'use strict';

  var API = '/doe/api/doacao.php';
  function $(s, r) { return (r || document).querySelector(s); }
  function brl(c) { return (c / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' }); }
  function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function digitos(t) { return String(t || '').replace(/\D+/g, ''); }
  function medir(nome, params) {
    var m = null;
    for (var k in window) { if (/Medicao$/.test(k) && window[k] && window[k].ler) { m = window[k]; break; } }
    var c = m ? m.ler() : null;
    if (c && c.estatistica && typeof window.gtag === 'function') window.gtag('event', nome, params || {});
  }
  function cpfValido(c) {
    if (c.length !== 11 || /^(\d)\1{10}$/.test(c)) return false;
    for (var t = 9; t < 11; t++) {
      var s = 0;
      for (var i = 0; i < t; i++) s += +c[i] * (t + 1 - i);
      if (+c[t] !== ((10 * s) % 11) % 10) return false;
    }
    return true;
  }

  var cartao = $('#dc-cartao');
  if (!cartao) return;
  var form = $('#dc-form'), pixBox = $('#dc-pix'), offline = $('#dc-offline'), carregando = $('#dc-carregando');
  var erro = $('#dc-erro'), botao = form.querySelector('button[type="submit"]');
  var minimo = 500, maximo = 500000, consulta = null, inicioConsulta = 0;

  function valorEscolhido() {
    var r = form.querySelector('input[name="valor"]:checked');
    if (!r) return 0;
    if (r.value !== 'outro') return +r.value;
    var t = (form.outro.value || '').replace(/\./g, '').replace(',', '.');
    return Math.round(parseFloat(t) * 100) || 0;
  }
  function atualizarBotao() {
    var v = valorEscolhido();
    botao.textContent = v >= minimo ? 'Gerar PIX de ' + brl(v) : 'Gerar PIX';
    $('.dc-outro', form).hidden = (form.querySelector('input[name="valor"]:checked') || {}).value !== 'outro';
  }
  form.addEventListener('change', atualizarBotao);
  form.outro.addEventListener('input', atualizarBotao);

  // Máscaras: CPF 000.000.000-00 e celular (00) 00000-0000.
  form.cpf.addEventListener('input', function () {
    var d = digitos(this.value).slice(0, 11);
    this.value = d.replace(/^(\d{3})(\d)/, '$1.$2').replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3').replace(/\.(\d{3})(\d{1,2})$/, '.$1-$2');
  });
  form.telefone.addEventListener('input', function () {
    var d = digitos(this.value).slice(0, 11);
    this.value = d.length > 10 ? d.replace(/^(\d{2})(\d{5})(\d{0,4})/, '($1) $2-$3') : d.replace(/^(\d{2})(\d{0,4})(\d{0,4})/, function (_, a, b, c) { return '(' + a + ') ' + b + (c ? '-' + c : ''); });
  });

  function mostrar(qual) {
    carregando.hidden = true;
    form.hidden = qual !== 'form';
    pixBox.hidden = qual !== 'pix';
    offline.hidden = qual !== 'offline';
  }

  function renderPix(d) {
    var img = d.pix && d.pix.imagem ? (d.pix.imagem.indexOf('data:') === 0 ? d.pix.imagem : 'data:image/png;base64,' + d.pix.imagem) : '';
    pixBox.innerHTML =
      '<h2>Falta só pagar o PIX de ' + esc(brl(d.valor_centavos)) + '</h2>' +
      '<ol class="dc-passos"><li>Abra o aplicativo do seu banco e entre em <b>PIX</b>.</li>' +
      '<li>Toque em <b>Copiar código PIX</b>, escolha <b>Pix copia e cola</b> no banco e cole.</li>' +
      '<li>Confira o valor e confirme. A confirmação aparece aqui sozinha.</li></ol>' +
      '<button type="button" class="botao botao-vermelho" id="dc-copiar">Copiar código PIX</button>' +
      '<label class="dc-rotulo" for="dc-copia">Código PIX (copia e cola)</label>' +
      '<textarea id="dc-copia" readonly rows="3">' + esc(d.pix ? d.pix.copia_cola : '') + '</textarea>' +
      (img ? '<p class="dc-rotulo dc-qr-titulo">Está no computador? Leia o QR code com o celular:</p><img class="dc-qr" src="' + esc(img) + '" width="220" height="220" alt="QR code do PIX de ' + esc(brl(d.valor_centavos)) + '">' : '') +
      '<p class="dc-status" id="dc-status" role="status" aria-live="polite">Aguardando o pagamento…</p>' +
      '<p class="pequeno">O PIX é processado pela Únicopag e repassado à filial. O nome que aparece no seu banco pode ser o da empresa de pagamento.</p>';
    mostrar('pix');
    $('#dc-copiar').addEventListener('click', function () {
      var t = $('#dc-copia');
      var feito = function () { $('#dc-copiar').textContent = 'Código copiado!'; setTimeout(function () { var b = $('#dc-copiar'); if (b) b.textContent = 'Copiar código PIX'; }, 3000); };
      if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(t.value).then(feito, function () { t.select(); document.execCommand('copy'); feito(); });
      else { t.select(); document.execCommand('copy'); feito(); }
    });
    cartao.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function renderObrigado(d) {
    pixBox.innerHTML = '<div class="dc-ok" role="status"><h2>Obrigado, ' + esc(d.primeiro_nome) + '!</h2>' +
      '<p>Recebemos a sua doação de <b>' + esc(brl(d.valor_centavos)) + '</b>. O comprovante, com o CNPJ da filial, foi para o seu e-mail.</p></div>';
    mostrar('pix');
    var chave = 'dc_compra_' + d.token;
    try { if (sessionStorage.getItem(chave)) return; sessionStorage.setItem(chave, '1'); } catch (e) { /* sem sessionStorage: mede de novo */ }
    medir('purchase', { transaction_id: d.token, value: d.valor_centavos / 100, currency: 'BRL', items: [{ item_id: 'doacao', item_name: 'Doação', price: d.valor_centavos / 100, quantity: 1 }] });
  }

  function renderFalha(d) {
    pixBox.innerHTML = '<div class="dc-falha" role="alert"><h2>Este PIX não vale mais</h2><p>' +
      (d.status === 'estornado' ? 'A doação foi estornada.' : 'O pagamento não foi concluído.') +
      ' Se quiser, gere um novo PIX.</p><button type="button" class="botao botao-vermelho" id="dc-novo">Gerar um novo PIX</button></div>';
    mostrar('pix');
    $('#dc-novo').addEventListener('click', function () { history.replaceState(null, '', location.pathname); mostrar('form'); });
  }

  function acompanhar(token) {
    clearTimeout(consulta);
    inicioConsulta = inicioConsulta || Date.now();
    if (Date.now() - inicioConsulta > 30 * 60 * 1000) {
      var s = $('#dc-status');
      if (s) s.textContent = 'Já pagou? A confirmação pode levar alguns minutos: recarregue a página para ver.';
      return;
    }
    fetch(API + '?t=' + encodeURIComponent(token), { cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) return;
        if (d.status === 'pago') return renderObrigado(d);
        if (d.status === 'falhou' || d.status === 'estornado') return renderFalha(d);
        consulta = setTimeout(function () { acompanhar(token); }, 5000);
      })
      .catch(function () { consulta = setTimeout(function () { acompanhar(token); }, 8000); });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    erro.textContent = '';
    var v = valorEscolhido();
    var falha = v < minimo || v > maximo ? 'Escolha um valor entre ' + brl(minimo) + ' e ' + brl(maximo) + '.' :
      form.nome.value.trim().indexOf(' ') < 0 ? 'Informe o seu nome completo.' :
      !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(form.email.value.trim()) ? 'Confira o e-mail: ele parece incompleto.' :
      !cpfValido(digitos(form.cpf.value)) ? 'CPF inválido. Confira os 11 números.' :
      digitos(form.telefone.value).length < 10 ? 'Informe o celular com DDD.' :
      !form.aceite.checked ? 'Confirme que leu o aviso de privacidade.' : '';
    if (falha) { erro.textContent = falha; return; }
    botao.disabled = true; botao.textContent = 'Gerando o PIX…';
    var p = new URLSearchParams(location.search);
    medir('begin_checkout', { value: v / 100, currency: 'BRL', items: [{ item_id: 'doacao', item_name: 'Doação', price: v / 100, quantity: 1 }] });
    fetch(API, {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ acao: 'criar', valor_centavos: v, nome: form.nome.value, email: form.email.value, cpf: form.cpf.value,
        telefone: form.telefone.value, aceite: true, site: form.site.value,
        origem: { utm_source: p.get('utm_source') || '', utm_campaign: p.get('utm_campaign') || '' } })
    })
      .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
      .then(function (d) {
        botao.disabled = false; atualizarBotao();
        if (!d.ok) { erro.textContent = d.erro || 'Não conseguimos gerar o PIX agora. Tente de novo em alguns minutos.'; return; }
        history.replaceState(null, '', location.pathname + '?t=' + d.token);
        if (d.status === 'pago') return renderObrigado(d);
        renderPix(d);
        inicioConsulta = Date.now();
        consulta = setTimeout(function () { acompanhar(d.token); }, 5000);
      })
      .catch(function () { botao.disabled = false; atualizarBotao(); erro.textContent = 'Sem conexão no momento. Confira a internet e tente de novo.'; });
  });

  // Começo: volta ao PIX aberto (?t=) ou mostra o formulário, se a doação online estiver ligada.
  var token = new URLSearchParams(location.search).get('t');
  fetch(API + '?acao=info', { cache: 'no-store' })
    .then(function (r) { return r.json(); })
    .then(function (i) {
      if (!i.ok || !i.ativa) return mostrar('offline');
      minimo = i.minimo; maximo = i.maximo;
      document.querySelectorAll('[data-dc-online]').forEach(function (el) { el.hidden = false; });
      atualizarBotao();
      if (token && /^[a-f0-9]{32}$/.test(token)) {
        return fetch(API + '?t=' + token, { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) {
          if (!d.ok) return mostrar('form');
          if (d.status === 'pago') return renderObrigado(d);
          if (d.status !== 'pendente') return renderFalha(d);
          renderPix(d); inicioConsulta = Date.now(); acompanhar(d.token);
        });
      }
      mostrar('form');
    })
    .catch(function () { mostrar('offline'); });
})();
