/* Calculadora gestacional da Cruz Vermelha Brasileira – Filial de Itaguaí.
 *
 * A conta é feita aqui, no navegador: nada do que a pessoa digita na calculadora sai do aparelho.
 * Só o cadastro (e-mail e data provável do parto), com o aceite marcado, vai para /api/gravidez.php.
 *
 * Regras (fontes na própria página):
 *  - Data provável do parto = primeiro dia da última menstruação + 280 dias (Manual MSD).
 *  - Concepção ≈ 2 semanas depois da última menstruação (Manual MSD).
 *  - Meses e trimestres pela tabela da Caderneta Brasileira da Gestante (Ministério da Saúde, 2026).
 *  - Datas do pré-natal pela mesma Caderneta. As mesmas datas estão em api/lib/gravidez.php (MARCOS):
 *    mudou aqui, muda lá.
 * As datas são contadas em dias inteiros (UTC), para o horário de verão não tirar um dia da conta.
 */
(function () {
  'use strict';

  var DIA = 864e5;
  var MARCOS = [
    { id: 'ultrassom', de: 49, ate: 90, titulo: 'Ultrassom obstétrico', texto: 'O ideal é entre 7 e 12 semanas. Peça na consulta de pré-natal.' },
    { id: 'dtpa', de: 140, titulo: 'Vacina dTpa', texto: 'A partir da 20ª semana, em toda gestação, mesmo que já tenha tomado em outra gravidez. Protege você e o bebê contra coqueluche, difteria e tétano.' },
    { id: 'glicose', de: 168, ate: 202, titulo: 'Teste oral de tolerância à glicose (75 g)', texto: 'De preferência entre 24 e 28 semanas.' },
    { id: 'terceiro', de: 196, titulo: '3º trimestre: consultas a cada 15 dias e vacina contra o VSR', texto: 'A partir da 28ª semana. A vacina contra o vírus sincicial respiratório protege o bebê da bronquiolite nos primeiros meses.' },
    { id: 'semanais', de: 252, titulo: 'Consultas toda semana', texto: 'A partir da 36ª semana, até o parto.' },
    { id: 'sinais', de: 259, titulo: 'Sinais de que o parto se aproxima', texto: 'Costumam aparecer a partir das 37 semanas: contrações irregulares de treinamento e, às vezes, a saída do tampão mucoso.' },
    { id: 'dpp', de: 280, titulo: 'Data provável do parto', texto: '40 semanas depois do primeiro dia da última menstruação. É uma estimativa: a equipe de saúde pode ajustá-la pelo ultrassom.' }
  ];

  function $(sel, raiz) { return (raiz || document).querySelector(sel); }
  function hoje() { var d = new Date(); return Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()) / DIA; }
  function lerData(valor) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(valor || '');
    if (!m) return null;
    var n = Date.UTC(+m[1], +m[2] - 1, +m[3]) / DIA;
    var volta = new Date(n * DIA);
    return volta.getUTCDate() === +m[3] ? n : null;
  }
  function iso(n) { return new Date(n * DIA).toISOString().slice(0, 10); }
  function fmt(n) { return new Date(n * DIA).toLocaleDateString('pt-BR', { timeZone: 'UTC', day: 'numeric', month: 'long', year: 'numeric' }); }
  function fmtCurta(n) { return new Date(n * DIA).toLocaleDateString('pt-BR', { timeZone: 'UTC', day: 'numeric', month: 'short' }).replace('.', ''); }
  function plural(n, um, varios) { return n + ' ' + (n === 1 ? um : varios); }
  function semanasEDias(dias) {
    var s = Math.floor(dias / 7), d = dias % 7;
    return plural(s, 'semana', 'semanas') + (d ? ' e ' + plural(d, 'dia', 'dias') : '');
  }
  function mes(s) {
    if (s <= 4) return 1; if (s <= 8) return 2; if (s <= 13) return 3;
    if (s <= 17) return 4; if (s <= 22) return 5; if (s <= 27) return 6;
    if (s <= 31) return 7; if (s <= 35) return 8; return 9;
  }
  function trimestre(s) { return s <= 13 ? 1 : s <= 27 ? 2 : 3; }
  // Tamanho do bebê só nas fases que a Caderneta da Gestante descreve (fora delas, nada é mostrado).
  function tamanho(s) {
    if (s <= 4) return 'um grão de arroz';
    if (s >= 12 && s <= 13) return 'um limão';
    if (s >= 14 && s <= 16) return 'uma laranja';
    if (s >= 17 && s <= 18) return 'uma manga';
    if (s >= 20 && s <= 24) return 'um mamão pequeno';
    if (s >= 25 && s <= 32) return 'um abacaxi';
    if (s >= 33 && s <= 36) return 'um melão';
    if (s >= 37 && s <= 42) return 'uma melancia';
    return '';
  }
  function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  // Medição: só com a estatística aceita no aviso de cookies (window.cvbiMedicao vem do <head>).
  function medir(nome, params) {
    var m = window.cvbiMedicao, c = m && m.ler ? m.ler() : null;
    if (c && c.estatistica && typeof window.gtag === 'function') window.gtag('event', nome, params || {});
  }

  var form = $('#gr-form');
  if (!form) return;
  var erro = $('#gr-erro');
  var saida = $('#gr-resultado');
  var datas = $('#gr-datas-caixa');
  var atual = null; // { dum, dpp }

  // Mostra só os campos do método escolhido.
  function trocarMetodo() {
    var metodo = (form.querySelector('input[name="metodo"]:checked') || {}).value || 'dum';
    form.querySelectorAll('[data-metodo]').forEach(function (bloco) {
      var ativo = bloco.getAttribute('data-metodo') === metodo;
      bloco.hidden = !ativo;
      bloco.querySelectorAll('input').forEach(function (i) { i.required = ativo; i.disabled = !ativo; });
    });
    erro.textContent = '';
  }
  form.addEventListener('change', function (e) { if (e.target.name === 'metodo') trocarMetodo(); });
  trocarMetodo();

  var maxHoje = iso(hoje());
  form.querySelectorAll('input[type="date"]').forEach(function (i) { if (i.name !== 'dpp_informada') i.max = maxHoje; });

  // Devolve o primeiro dia da última menstruação (contado) ou uma mensagem de erro.
  function calcularDum() {
    var metodo = form.querySelector('input[name="metodo"]:checked').value;
    var h = hoje(), dum;
    if (metodo === 'dum') {
      dum = lerData(form.dum.value);
      if (dum === null) return 'Informe o primeiro dia da última menstruação.';
    } else if (metodo === 'usg') {
      var exame = lerData(form.exame.value);
      var s = parseInt(form.exame_semanas.value, 10), d = parseInt(form.exame_dias.value || '0', 10);
      if (exame === null) return 'Informe a data do ultrassom.';
      if (exame > h) return 'A data do ultrassom não pode ser no futuro.';
      if (!(s >= 4 && s <= 42)) return 'Informe as semanas do laudo do ultrassom (de 4 a 42).';
      if (!(d >= 0 && d <= 6)) return 'Os dias do laudo vão de 0 a 6.';
      dum = exame - (s * 7 + d);
    } else if (metodo === 'dpp') {
      var dpp = lerData(form.dpp_informada.value);
      if (dpp === null) return 'Informe a data provável do parto.';
      dum = dpp - 280;
    } else {
      var conc = lerData(form.concepcao.value);
      if (conc === null) return 'Informe a data provável da concepção.';
      if (conc > h) return 'A data da concepção não pode ser no futuro.';
      dum = conc - 14;
    }
    if (dum > h) return 'Pela data informada, a gestação ainda não começou. Confira a data.';
    if (h - dum > 44 * 7) return 'Pela data informada, a gestação passaria de 44 semanas. Confira a data.';
    return dum;
  }

  function linhaDoTempo(dum, ig) {
    var itens = ['<li class="' + (ig <= 90 ? 'agora' : 'feito') + '"><span class="gr-quando">' +
      (ig <= 90 ? 'Agora, até ' + fmtCurta(dum + 90) : 'Desde o começo da gestação') +
      '</span><b>Pré-natal na UBS</b>' +
      (ig <= 90 ? 'Comece o quanto antes, de preferência até a 12ª semana. No SUS, é gratuito.'
        : 'Se ainda não começou, procure a UBS mais perto de casa o quanto antes. No SUS, é gratuito.') + '</li>'];
    MARCOS.forEach(function (m) {
      var fim = m.ate || m.de, estado = ig > fim && m.ate ? 'feito' : ig >= m.de ? 'agora' : '';
      if (m.id === 'dpp') estado = ig >= 280 ? 'agora' : '';
      var quando = m.ate ? fmtCurta(dum + m.de) + ' a ' + fmtCurta(dum + m.ate) : (m.id === 'dpp' ? fmt(dum + m.de) : 'A partir de ' + fmtCurta(dum + m.de));
      itens.push('<li class="' + estado + '"><span class="gr-quando">' + esc(quando) + '</span><b>' + esc(m.titulo) + '</b>' + esc(m.texto) + '</li>');
    });
    return itens.join('');
  }

  function mostrar(dum) {
    var h = hoje(), ig = h - dum, dpp = dum + 280, s = Math.floor(ig / 7), d = ig % 7;
    var faltam = dpp - h;
    atual = { dum: dum, dpp: dpp };
    var textoFaltam = faltam > 0 ? 'Faltam ' + semanasEDias(faltam) + '.' :
      faltam === 0 ? 'A data provável do parto é hoje.' : 'A data provável do parto foi há ' + plural(-faltam, 'dia', 'dias') + '.';
    var alerta = '';
    if (ig > 42 * 7) {
      alerta = '<p class="gr-alerta" role="alert">Pela data informada, a gestação passa de 42 semanas. Confira a data. Se ela estiver certa, procure a sua equipe de saúde ou a maternidade de referência.</p>';
    } else if (faltam < 0) {
      alerta = '<p class="gr-alerta">A data provável do parto já passou. Mantenha as consultas semanais e converse com a sua equipe de saúde.</p>';
    }
    saida.innerHTML =
      '<div class="gr-cartao" tabindex="-1" id="gr-cartao">' +
        '<h2>Você está com</h2>' +
        '<p class="gr-semanas">' + esc(plural(s, 'semana', 'semanas')) + (d ? ' e ' + esc(plural(d, 'dia', 'dias')) : '') + '</p>' +
        '<ul class="gr-chips"><li>' + mes(s) + 'º mês</li><li>' + trimestre(s) + 'º trimestre</li></ul>' +
        '<p class="gr-dpp">Data provável do parto: <b>' + esc(fmt(dpp)) + '</b></p>' +
        '<p class="gr-faltam">' + esc(textoFaltam) + '</p>' +
        (tamanho(s) ? '<p class="gr-tamanho">Nesta fase, o bebê tem mais ou menos o tamanho de <b>' + esc(tamanho(s)) + '</b>. <a href="#tamanho-do-bebe">Ver mês a mês</a></p>' : '') +
        '<div class="gr-barra" role="img" aria-label="' + Math.min(100, Math.round(ig / 280 * 100)) + '% das 40 semanas"><span style="width:' + Math.min(100, ig / 280 * 100).toFixed(1) + '%"></span></div>' +
        '<div class="gr-barra-legenda"><span>Início</span><span>40 semanas</span></div>' +
        alerta +
      '</div>';
    // As datas vêm depois da caixa de cadastro: o pedido de e-mail fica logo abaixo do resultado.
    datas.innerHTML =
      '<section class="gr-datas" aria-labelledby="gr-datas-t"><h2 id="gr-datas-t">Suas datas do pré-natal</h2>' +
        '<ol class="gr-linha">' + linhaDoTempo(dum, ig) + '</ol>' +
        '<div class="gr-acoes"><button type="button" class="botao botao-branco" id="gr-agenda">Salvar na agenda do celular</button>' +
        '<button type="button" class="botao botao-branco" id="gr-imprimir">Imprimir ou salvar em PDF</button></div>' +
        '<p class="pequeno">Datas da Caderneta Brasileira da Gestante (Ministério da Saúde). Quem marca exames e vacinas é a sua equipe de saúde.</p>' +
      '</section>';
    saida.hidden = false;
    datas.hidden = false;

    var cadastro = $('#gr-cadastro');
    if (cadastro) {
      var podeCadastrar = ig <= 42 * 7 && faltam > -14;
      cadastro.hidden = !podeCadastrar;
      var campoDpp = cadastro.querySelector('input[name="dpp"]');
      if (campoDpp) campoDpp.value = iso(dpp);
    }
    $('#gr-cartao').focus();
    $('#gr-agenda').addEventListener('click', salvarAgenda);
    $('#gr-imprimir').addEventListener('click', function () { window.print(); });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var r = calcularDum();
    if (typeof r === 'string') { erro.textContent = r; saida.hidden = true; datas.hidden = true; var c = $('#gr-cadastro'); if (c) c.hidden = true; return; }
    erro.textContent = '';
    mostrar(r);
    medir('ferramenta_usada', { ferramenta: 'calculadora_gestacional', metodo: form.querySelector('input[name="metodo"]:checked').value });
  });

  // Arquivo de agenda (.ics) com as datas do pré-natal, eventos de dia inteiro.
  function salvarAgenda() {
    if (!atual) return;
    var linhas = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Cruz Vermelha Brasileira Itaguai//Calculadora gestacional//PT', 'CALSCALE:GREGORIAN'];
    var carimbo = new Date().toISOString().replace(/[-:]/g, '').replace(/\.\d+/, '');
    function txt(t) { return t.replace(/\\/g, '\\\\').replace(/;/g, '\\;').replace(/,/g, '\\,').replace(/\n/g, '\\n'); }
    function dia(n) { return iso(n).replace(/-/g, ''); }
    MARCOS.forEach(function (m) {
      var inicio = atual.dum + m.de;
      if (inicio < hoje() && m.id !== 'dpp') return;
      linhas.push('BEGIN:VEVENT', 'UID:' + m.id + '-' + dia(atual.dpp) + '@cruzvermelhaitaguai.org', 'DTSTAMP:' + carimbo,
        'DTSTART;VALUE=DATE:' + dia(inicio), 'DTEND;VALUE=DATE:' + dia(inicio + 1),
        'SUMMARY:' + txt(m.titulo), 'DESCRIPTION:' + txt(m.texto + ' Mais em https://cruzvermelhaitaguai.org/calculadora-gestacional/'), 'END:VEVENT');
    });
    linhas.push('END:VCALENDAR');
    var blob = new Blob([linhas.join('\r\n') + '\r\n'], { type: 'text/calendar;charset=utf-8' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'datas-da-gravidez.ics';
    document.body.appendChild(a); a.click();
    setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
    medir('agenda_salva', { ferramenta: 'calculadora_gestacional' });
  }

  // Cadastro: e-mail + data provável do parto, só com o aceite marcado.
  var cad = $('#gr-cadastro-form');
  if (cad) {
    var recado = $('#gr-recado');
    cad.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!atual) return;
      recado.textContent = '';
      var email = cad.email.value.trim();
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) { recado.textContent = 'Confira o e-mail: ele parece incompleto.'; cad.email.focus(); return; }
      if (!cad.aceite.checked) { recado.textContent = 'Para receber, marque a autorização acima do botão.'; cad.aceite.focus(); return; }
      var botao = cad.querySelector('button[type="submit"]');
      botao.disabled = true; botao.textContent = 'Enviando…';
      var p = new URLSearchParams(location.search);
      var corpo = {
        acao: 'cadastro', email: email, dpp: iso(atual.dpp), aceite: true, site: cad.site.value,
        origem: { utm_source: p.get('utm_source') || '', utm_campaign: p.get('utm_campaign') || '' }
      };
      fetch('/api/gravidez.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(corpo) })
        .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
        .then(function (j) {
          if (j && j.ok) {
            cad.innerHTML = j.enviado === false
              ? '<div class="gr-ok" role="status"><h3>Pronto! Recebemos o seu cadastro.</h3>' +
                '<p>O calendário vai para <b>' + esc(email) + '</b> em breve. Para receber também um aviso antes de cada etapa, toque em <b>“Quero os avisos”</b> dentro do e-mail.</p>' +
                '<p class="pequeno">Se não aparecer na caixa de entrada, veja a de spam ou de promoções.</p></div>'
              : '<div class="gr-ok" role="status"><h3>Pronto! Seu calendário está a caminho.</h3>' +
                '<p>Mandamos as datas para <b>' + esc(email) + '</b>. Para receber também um aviso antes de cada etapa, toque em <b>“Quero os avisos”</b> dentro do e-mail.</p>' +
                '<p class="pequeno">Não chegou em alguns minutos? Veja a caixa de spam ou de promoções.</p></div>';
            medir('cadastro_lembrete', { material: 'calendario_gestacao', pagina: location.pathname });
          } else {
            recado.textContent = (j && j.erro) || 'Não conseguimos enviar agora. Tente de novo em alguns minutos.';
            botao.disabled = false; botao.textContent = 'Receber meu calendário';
          }
        })
        .catch(function () {
          recado.textContent = 'Sem conexão no momento. Confira a internet e tente de novo.';
          botao.disabled = false; botao.textContent = 'Receber meu calendário';
        });
    });
  }

  // Veio da calculadora rápida de uma matéria (assets/guia.js): a data chega pelo sessionStorage deste
  // navegador, é apagada na hora e a conta aparece sem a pessoa digitar de novo.
  var rapida = null;
  try { rapida = sessionStorage.getItem('cvbi_gr_dum'); sessionStorage.removeItem('cvbi_gr_dum'); } catch (e) { /* sem sessionStorage */ }
  if (rapida && lerData(rapida) !== null) {
    form.querySelector('input[name="metodo"][value="dum"]').checked = true;
    trocarMetodo();
    $('#gr-dum').value = rapida;
    var r = calcularDum();
    if (typeof r === 'string') { erro.textContent = r; $('#gr-dum').focus(); }
    else {
      mostrar(r);
      setTimeout(function () { var c = $('#gr-cartao'); if (c) c.scrollIntoView({ block: 'start' }); }, 60);
      medir('ferramenta_usada', { ferramenta: 'calculadora_gestacional', metodo: 'dum', origem: 'calculadora_rapida' });
    }
  }
})();
