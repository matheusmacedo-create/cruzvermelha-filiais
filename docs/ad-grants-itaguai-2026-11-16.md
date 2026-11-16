# Plano de correção final — cruzvermelhaitaguai.org × Google Ad Grants (16/11/2026)

Nada foi editado no repositório nem publicado. O lote (I) foi prototipado numa cópia no scratchpad e gerado: `dist/petropolis` saiu idêntico byte a byte (`diff -r` vazio) e Itaguaí gerou sem erro.

- Patch de referência (513 linhas, texto exato de cada mudança): `/tmp/claude-0/-home-user/307cd523-1688-5770-bde8-26dc68bcf8d9/scratchpad/auditoria/plano/lote-a.patch`
- Script que o produziu: `/tmp/claude-0/-home-user/307cd523-1688-5770-bde8-26dc68bcf8d9/scratchpad/auditoria/plano/aplicar.py`
- Capturas do protótipo: `/tmp/claude-0/-home-user/307cd523-1688-5770-bde8-26dc68bcf8d9/scratchpad/auditoria/plano/shot-aviso-390.png`, `/tmp/claude-0/-home-user/307cd523-1688-5770-bde8-26dc68bcf8d9/scratchpad/auditoria/plano/shot-doe-1366.png`, `/tmp/claude-0/-home-user/307cd523-1688-5770-bde8-26dc68bcf8d9/scratchpad/auditoria/plano/shot-voluntariado-390.png`

## Veredito

**Com (I) feito, o site passa na parte técnica, mas eu não afirmo que passa na revisão de site.** HTTPS, links, celular, velocidade (PSI 91 a 97), identificação com CNPJ e endereço, e ausência de comércio já estavam conformes; (I) só tira arestas.

**O maior risco é o conteúdo, e (I) quase não o altera.** As cinco páginas-chave vão de 970 para 1.013 palavras no `<main>`. O site continua sem dizer que serviço a filial presta à população, para quem, onde e quando. Não há ação datada, e cerca de metade do texto institucional é comum a Petrópolis. A política pede "describe its activities or services" e "substantial, up-to-date content". O site do Rio, maior, voltou com "precisa de ajustes" citando conteúdo atualizado.

**Recomendação:** fazer (I), obter as respostas do Bloco 1 de (II), reescrever `/quem-somos/`, `/voluntariado/` e `/doe/` com fatos reais e só então submeter. A recusa não é definitiva (corrige e reenvia pelo mesmo painel), então submeter só com (I) custa atraso, não banimento.

Se a filial ainda não tem nenhuma ação a descrever, texto nenhum resolve; o caminho honesto é esperar a primeira ação real.

**Riscos seguintes:**
1. Depois de aprovada, a conta exige 1 conversão real por mês e CTR de 5%. A medição só conta quem aceita cookies, o público é local e pequeno, e alguém precisa atender WhatsApp e e-mail.
2. Na Goodstack, o documento de vínculo precisa ter mais de 30 dias e a caixa `contato@` ainda não foi testada.

## Dois fatos novos que mudam a execução

- **`conferir_no_ar.py petropolis` já dá 12 diferentes hoje, sem nenhuma mudança.** Petrópolis foi republicada em 01/11/2026 de outra fonte: o `site.css` no ar tem 12.219 B contra 9.012 B do `dist`, e o HTML traz `/chat/chat.css`, `G-MJ0DGJHLVW` e `GTM-PDLBB439`. O critério "0 diferentes no ar" não serve mais; o critério válido é `dist/petropolis` igual antes e depois (`diff -r`).
- **Mexer em `nucleo/medicao.html` e `nucleo/consentimento.js` não altera Petrópolis.** Ela não tem `medicao` no `filial.json` (`scripts/gerar.py:259-261, 320, 356-358`). Vários verificadores disseram o contrário.

Observação fora do escopo: a home de Petrópolis no ar carrega gtag e GTM direto no `<head>`, sem aviso de cookies. Vale um achado próprio lá.

## 1. Achados consolidados (69 viram 26)

| # | Achado consolidado | Severidade final | Origem | Vai para |
|---|---|---|---|---|
| 1 | Site não descreve atividades, público nem destino das doações; conteúdo fino; `/doe/` rasa; texto comum a Petrópolis | alta | missão 1, 2, 3; doação 3; seo 7 | II (núcleo do problema), I (pouco) |
| 2 | Afirmações no presente a confirmar ("com triagem", "Participe das ações", "somamos forças", conta bancária) | média | missão 4; doação 4 | II |
| 3 | Sem sinal de atividade recente; faixa "A filial em números" sem número da filial | média | missão 5 | II; I (rótulo) |
| 4 | Doação: meio em dinheiro não publicado, botão único em mailto, aviso antigolpe ambíguo, corpo do mailto sem codificar | média | missão 6, 7; doação 1, 2, 7; técnica 5 | I (botões e redação), II (conta ou PIX) |
| 5 | `/paginaantiga/` no ar (200, "index, follow"), com GA e Pixel sem consentimento e `<noscript>` do Pixel; 26 arquivos órfãos | média | técnica 1 | I |
| 6 | `page_view` sai como "negado" (G100) e com cliente novo, mesmo de quem aceitou | média | privacidade 1 | I |
| 7 | Nenhum evento de conversão (e-mail e telefone não medem nada) | média | missão 7; técnica 2; privacidade 2 | I (código), III (GA4 e Ads) |
| 8 | Aviso de cookies: 51 a 74% da tela no celular, cobre 11 links do rodapé, é o último no Tab, foco perdido no Esc, fundo rola, 2 itens de localStorage ficam | média | a11y 1, 2, 10; privacidade 5, 6 | I |
| 9 | Propriedade GA4 `G-S6RZHLJJX0` não localizada | média | privacidade 3 | II, III |
| 10 | Documentos de vínculo para a Goodstack | média | conta 1 | II, III |
| 11 | Solicitante e e-mail do domínio; caixa `contato@` não testada | média | conta 2; técnica 8; conta 8 | II, III |
| 12 | Acessibilidade e celular: contraste dos rótulos, h1→h3, tabela de cookies, botão Menu, 6 px em 320, alvos do rodapé, `<aside>` | baixa | a11y 3 a 9, 11; seo 6 | I |
| 13 | Metadados: descrições, 404 indexável, JSON-LD mínimo, status no rodapé, "191 países", área atendida | baixa | missão 8, 9, 10; técnica 6; seo 2, 4, 5; doação 5 | I |
| 14 | Cabeçalhos de segurança e cache de JS e favicon | baixa | técnica 4; desempenho 5 | I |
| 15 | Política: frase do "texto sugerido" no WhatsApp | baixa | privacidade 7 | I |
| 16 | Política e aviso não citam Google Ads (só vale no dia do vínculo) | baixa | privacidade 4 | III |
| 17 | Search Console sem propriedade | baixa | seo 1; conta 7 | III |
| 18 | Dados do pedido idênticos ao cartão CNPJ; comprovante novo | baixa | conta 3 | II, III |
| 19 | Confusão com a nacional no cadastro; não criar conta Ads; domínio e renovação | baixa | conta 4, 5, 6 | II, III |
| 20 | Página de transparência ou relatório | baixa | doação 6 | II (só se existir documento) |
| 21 | Horário de atendimento e prazo de resposta | baixa | missão 8 (parte), 7 (parte) | II |
| 22 | Desempenho do núcleo: srcset, fonte hospedada, fetchpriority, logo, cache de HTML | baixa | desempenho 1, 2, 3, 4, 6 | Lote B (não bloqueia) |
| 23 | Open Graph, Twitter Card, apple-touch-icon, âncora `#independência`, Esc no menu | baixa | seo 3, 8, 10; técnica 9; a11y 7 (parte) | Lote B |
| 24 | 502 e quedas de conexão; "falta PSI" | — | técnica 3; desempenho 7 | IV |
| 25 | Dois saltos em `http://www`; URLs antigas `/sobre` e `/cursos` | — | técnica 7; seo 9 | IV |
| 26 | Princípios idênticos a Petrópolis como achado próprio | — | missão 3; seo 7 | IV (derivado do 1) |

## 2. (I) Correções para fazer agora, sem dado novo

**Passo 0 — linha de base.** `python3 scripts/gerar.py --todas && cp -r dist /tmp/dist-antes`.

**Passo 1 — `nucleo/medicao.html`** (achados 6 e 7; não entra em Petrópolis)
- Tirar a linha 11, `gtag('config', '__GA__');`.
- Em `aplicar()`, logo depois do `gtag('consent','update',…)`: `if (c.estatistica && !configurado) { configurado = true; gtag('config', '__GA__'); }`, com `var configurado = false;` junto de `baixados`.
- No mesmo bloco, um ouvinte de clique delegado que só age quando `ler().estatistica` é verdadeiro:
  - `https://wa.me/` → `contato_whatsapp`;
  - `mailto:` sem `subject=Privacidade` → `contato_email`;
  - `tel:+55` → `contato_telefone` (exclui 192, 193 e 199);
  - parâmetros `pagina` e `intencao` (voluntariado, doacao ou contato, pelo caminho).
- Atualizar o comentário das linhas 1 a 5.
- Medido no protótipo:
  - com tudo aceito, a fila fica `consent default → js → consent update granted → config`, e os três cliques geram os três eventos;
  - com recusa ou sem escolha, não há `config` nem evento;
  - o clique em `tel:192` não gera nada.

**Passo 2 — `nucleo/consentimento.js`** (achado 8; não entra em Petrópolis)
- `T.texto` (linha 26) passa a: "Usamos um cookie necessário para guardar a sua escolha. Com a sua permissão, usamos também cookies de estatística (Google Analytics) e de marketing (Pixel da Meta). Detalhes na" + link. A frase "pode mudar quando quiser…" vai para `T.intro` (linha 30).
- CSS da linha 87: `right:16px` no lugar de `left:16px`, `padding:16px 18px`, `max-height:60vh;display:flex;flex-direction:column`, e `.cvrj-ck>p{overflow:auto;min-height:0}` (os botões nunca ficam atrás de rolagem).
- CSS da linha 108: três botões lado a lado no celular (`font-size:.82rem;padding:8px 4px`), empilhados só abaixo de 340 px; o painel continua empilhado.
- `mostrarAviso()` (linha 155): `document.body.insertBefore(aviso, document.querySelector('.topo'))`, com `appendChild` de reserva, e `document.body.style.paddingBottom = aviso.offsetHeight + 24 + 'px'`, desfeito ao tirar o aviso.
- `fecharPainel()`: depois de `mostrarAviso()`, focar o botão "Personalizar".
- `abrirPainel()`: guardar e pôr `document.documentElement.style.overflow='hidden'`; restaurar em `fecharPainel` e `fecharTudo`.
- `apagarCookiesDeMedicao()`: com marketing falso, `localStorage.removeItem('lastExternalReferrer')` e `…Time`, em `try/catch`.

| Medida do aviso | Antes | Depois |
|---|---|---|
| Altura em 390×844 | 429 px (51%) | 234 px (28%) |
| Altura em 360×640 | 452 px (71%) | 234 px (37%) |
| Altura em 320×640 | 475 px (74%) | 357 px (56%) |
| Altura em 1366×768 | 265 px, cobre os 2 botões do topo | 215 px, não cobre |
| Links do rodapé cobertos (390) | 11 | 0 |
| Ordem de Tab | aviso no 48º | Pular → Política → Rejeitar → Personalizar → Aceitar |
| Foco depois do Esc | BODY | botão "Personalizar" |

Limite que sobra: em 390×844 os dois botões do topo da home continuam sob o aviso até a escolha; o h1 e o começo do parágrafo da missão ficam visíveis.

**Passo 3 — `nucleo/assets/complementos.css`** (achado 12; só Itaguaí carrega)

Acrescentar ao fim:
- `.secao-escura .eyebrow{color:#fff}`
- `.hero::after` com degradê `.85/.65/.45` e `.faixa-foto::after` com `.82→.55`
- `.menu-botao{align-items:center;justify-content:center}`
- `.cartao{overflow-wrap:anywhere}`
- `.cartao h2{font-size:1.2rem;font-weight:700;margin:.6rem 0 .5rem}`
- `.caixa .botao-branco{border-color:var(--vermelho)}`
- `.rodape li{margin-bottom:0;break-inside:avoid}` e `.rodape li a{display:inline-block;padding:8px 0}`
- `.rodape-fim a{display:inline-block;padding:6px 4px}`
- `.politica .tabela:focus-visible{outline:3px solid var(--vermelho);outline-offset:2px}`

Medido no protótipo: `/contato/` em 320 px passa de `scrollWidth` 326 para 320; o rótulo da seção escura fica branco; o botão Menu fica centrado.

**Passo 4 — `scripts/gerar.py`** (três chaves opcionais; ausentes, a saída não muda)
- `pagina()`: com `pg.get("noindex")`, emitir `<meta name="robots" content="noindex">` e omitir canonical (linha 297) e `og:url` (linha 303).
- `rodape()` (linha 216): `{natureza}` depois do CNPJ, igual a `<br>` + `filial.natureza` quando existir.
- `organizacao()`: `description` se houver `filial.descricao`; `areaServed` `{"@type":"City","name":…}` se houver `filial.area_atendida`.
- Ficam de fora: `foundingDate`, `nonprofitStatus`, `legalName`, `sameAs`, url da organização-mãe e bairro no `streetAddress` (este mudaria Petrópolis).

**Passo 5 — `filiais/itaguai/filial.json`**
- `"complementos": true` em todas as páginas e `"noindex": true` em `/404.html`.
- `filial.natureza`: "Associação privada sem fins lucrativos" (texto já publicado em `/quem-somos/`).
- `filial.descricao`: a missão já publicada. `filial.area_atendida`: "Itaguaí".
- `descricao` da home (linha 57): "Cruz Vermelha Brasileira em Itaguaí (RJ): associação sem fins lucrativos que atua para prevenir e aliviar o sofrimento humano. Seja voluntário ou doe."
- `descricao` de `/quem-somos/` e `/voluntariado/` no mesmo espírito (texto no patch).
- `foto_social` de `/contato/`: "centro50" (paisagem) no lugar de "biblioteca" (retrato).
- `atualizado_em`: a data da publicação.

**Passo 6 — `filiais/itaguai/paginas/`**
- `inicio.html:15`: `aria-label="A filial em resumo"`.
- `quem-somos.html:5`: acrescentar "Atua no município de Itaguaí (RJ)." (decorre do nome registrado).
- `quem-somos.html:6`: "que reúne 191 Sociedades Nacionais". O número não foi conferido (ifrc.org devolve 403 a robôs); alguém abre a página da FICV no navegador antes de publicar e, se for outro, ajusta também `inicio.html:19`.
- `doe.html:4-6`: `<h3>` vira `<h2>`.
- `doe.html:10`: aviso antigolpe passa a "A filial só informa dados de doação pelos canais desta página, e a conta é sempre em nome da filial, CNPJ…, nunca de pessoa física ou de terceiros. Se receber um pedido por outro número ou perfil, confirme antes…".
- `doe.html:11`: botão principal "Combinar a doação pelo WhatsApp" (`{{whatsapp_link}}?text=…`), mais a linha "Ou combine a entrega de itens por e-mail: contato@…", com mailto de corpo todo codificado.
- `doe.html:5` (cartão de dinheiro) não muda sem a diretoria.
- `voluntariado.html:14-19`: `<aside>` vira `<div class="caixa">`; dois botões do mesmo peso ("Falar pelo WhatsApp" com `?text=`, "Enviar e-mail" com corpo codificado); e-mail e telefone por extenso embaixo. Sem prazo de resposta.
- `contato.html:4-6`: `<h3>` vira `<h2>`.
- `privacidade.html`:
  - linha 4: data nova;
  - linha 34: "…ou o WhatsApp, alguns já com um texto sugerido que você pode alterar…";
  - linhas 52-53: incluir "cliques nos links de contato da filial" e "saber quantas pessoas clicam para falar com a filial";
  - linha 86: `tabindex="0" role="region" aria-label="Tabela de cookies"`;
  - linha 97: citar os dois itens de armazenamento local do Pixel e dizer que também são apagados.
- Opcional: fecho de duas frases em `principios.html` depois de `{{principios}}`, com links para `/quem-somos/` e `/voluntariado/`, sem afirmar ação.

**Passo 7 — `filiais/itaguai/estaticos/.htaccess`** (não testei em Apache)
- Depois da regra do www: `RewriteRule ^paginaantiga(/.*)?$ / [R=301,L]`.
- Em `mod_headers`: `Header always set X-Frame-Options "SAMEORIGIN"` e `Header always set Permissions-Policy "geolocation=(), camera=(), microphone=()"`.
- Em `mod_expires`: `application/x-javascript`, `text/javascript` e `image/x-icon` com 30 dias.
- Não acrescentar segunda CSP, HSTS preload nem cache de `text/html`.

**Passo 8 — gerar e conferir antes de publicar**
- `python3 scripts/gerar.py --todas`, depois `diff -r dist/petropolis /tmp/dist-antes/petropolis`, que precisa sair vazio.
- Em Itaguaí mudam as 9 páginas HTML, `assets/complementos.css`, `consentimento.js` e `sitemap.xml`.
- `site.css` e `site.js` não mudam.

**Passo 9 — publicar e limpar o servidor** (ação em produção; precisa do responsável)
- Enviar `dist/itaguai/` e conferir o `.htaccess` pela listagem do hPanel.
- Apagar em `public_html` a pasta `paginaantiga/` inteira.
- Apagar os 13 órfãos de `/assets/`: `logo-oficial.png`, `favicon.svg` e os 11 `.webp` (acao-em-campo-siria, agua-e-saneamento-gaza, distribuicao-ajuda-ucrania, emergencia-gaza, escuta-comunidade, familias-em-deslocamento, proximidade-crianca-voluntario, restabelecimento-lacos-familiares, sudao-do-sul-escuta, visita-familiar-ucrania, visita-humanitaria).
- Hoje, 16/11, `/paginaantiga/` ainda responde 200 (56.728 B) e `/assets/logo-oficial.png` 200.

**Passo 10 — conferir no ar**
- `python3 scripts/conferir_no_ar.py itaguai` com 0 diferentes.
- `curl -I` em `/paginaantiga/` (301 para `/`), `/assets/emergencia-gaza.webp` (404) e `/` (com `x-frame-options` e `permissions-policy`, mantendo HSTS e `nosniff`).
- Teste de rede com tudo aceito em 3 páginas seguidas: `page_view` com `gcs=G111`, `cid` igual ao `_ga`, `_ss`/`_fv` só na primeira; clique no WhatsApp gera `contato_whatsapp`.
- Teste com recusa: nenhuma requisição a `/g/collect`.
- Medir o aviso em 320, 360, 390 e 1366 px e conferir a olho o degradê mais escuro das fotos.

**Lote B — núcleo comum, altera Petrópolis, nada disso bloqueia a aprovação.** Vai junto com a próxima publicação de lá:
- levar as regras do Passo 3 para `site.css` e tirar o `complementos` das páginas;
- Esc fecha o menu (`site.js`);
- `fetchpriority="high"` nas fotos de topo;
- `srcset` só quando o `fotos.json` trouxer variantes;
- Inter hospedada no domínio, tirando do mesmo deploy a frase do Google Fonts de `privacidade.html:74`;
- slug sem acento em `gerar.py:132` e `:136`;
- `og:image:width/height/alt` e `twitter:card`;
- logo de 336 px com `sizes="168px"`;
- h2 do rodapé "Contato";
- `apple-touch-icon` (precisa do emblema em alta resolução);
- renomear `no_sitemap`.

## 3. Conflitos e decisões

| Conflito | Decisão |
|---|---|
| Consentimento × conversões | Fica o modo básico (gtag.js só depois do "sim"), sem pings sem cookie. A meta de 1 conversão por mês se cumpre com ordem da fila corrigida, eventos de clique e aviso menor, mantendo três botões iguais. |
| Corrigir CSS × não alterar Petrópolis | As regras vão para `complementos.css`, que só Itaguaí carrega. Custo: 1 requisição de CSS do mesmo domínio em mais 7 páginas (2.583 B, cerca de 1 KB comprimido). |
| Cache de HTML × republicações e aviso de cookies | Não pôr cache de `text/html` agora. O TTFB medido foi 0,35 a 0,68 s, e haverá várias publicações seguidas. |
| Fonte hospedada × política de privacidade × Petrópolis | Lote B. O ganho real medido foi de 20 a 75 ms, e a mudança exige alterar a política no mesmo deploy. |
| Aviso curto × consentimento informado | O primeiro nível mantém as duas categorias e o nome das duas ferramentas. Só o detalhe de finalidade e o "pode mudar quando quiser" descem para o painel e a política. |
| Aviso × "mesmo desenho do site do Rio" | Diverge de propósito (posição à direita, texto curto). O arquivo do Rio é de outro repositório e não foi tocado; alinhar depois, se quiserem. |
| Eventos de clique × privacidade | Só com estatística aceita, sem emergência e sem o e-mail de privacidade. A política muda no mesmo deploy. |
| Mais texto × não inventar × texto único | Não inflar nem parafrasear os Princípios ou a missão. O volume só cresce com fatos da diretoria. |
| Página `/o-que-fazemos/` × conteúdo fino | Só com fatos para várias seções. Com 2 ou 3 atividades, reescrever a seção de `/quem-somos/` e resumir na home. |
| Citar "Google Ads" no aviso × veracidade | Só no deploy em que o GA4 for vinculado ao Ads. |
| Endurecer DMARC × verificação da Goodstack | Não mexer no DNS de e-mail durante o processo. |
| Contraste dos rótulos × aparência das fotos | Escurecer o degradê, pelos valores que o verificador simulou; conferir a olho. |

## 4. (II) O que pedir à diretoria

**Bloco 1 — conteúdo (é o que decide a revisão)**
1. O que a filial fez nos últimos 12 meses e faz hoje em Itaguaí: ação, data aproximada, local, quem foi atendido, quantidade se houver registro.
2. Quem é o público e quais bairros; para onde vão os itens doados e em que se usa o dinheiro.
3. Cinco perguntas de sim ou não, cada uma com reescrita pronta se a resposta for "ainda não":
   - **Há voluntários ativos e ação em que um novo entraria?** Se não: `voluntariado.html:11` vira "quando houver"; tirar "com uma equipe" de `filial.json:82`; `inicio.html:55` vira "Contamos com voluntários e com a comunidade…".
   - **A filial recebe donativos hoje, tem onde guardar e faz triagem?** Se não: `quem-somos.html:12` vira "a filial está organizando o recebimento de donativos; fale com a equipe antes de levar".
   - **Há parceiro atual?** Se não: `quem-somos.html:13` vira "buscamos parcerias com…".
   - **Existe conta bancária ou chave PIX no CNPJ 17.119.229/0001-42, e pode ser publicada?** Se sim: enviar chave, banco e titular para publicar em `/doe/`. Se não: sai o cartão "Doação em dinheiro" (`doe.html:5`) e a descrição da página é ajustada.
   - **Há termo de adesão em uso e orientação inicial?** Se não: ajustar `voluntariado.html:6` e `:10`.
4. História da filial desde 2012; horário da sede ou "só com contato prévio"; quem lê o WhatsApp (21) 99992-2864 e o `contato@`, e em quanto tempo responde.
5. Se existirem: fotos próprias de ações com autorização de imagem; relatório de atividades ou prestação de contas aprovado; perfis oficiais em redes sociais.

**Bloco 2 — pedido e validação**
6. Quem faz o pedido (de preferência a presidente, que é quem consta na Receita) e com qual e-mail `@cruzvermelhaitaguai.org`.
7. Um documento da organização em PDF original, assinado, com a razão social e mais de 30 dias: ata de posse, estatuto, ou carta ou termo de vínculo assinado pela presidente. Se a carta ainda não existe, emitir já. Extrato bancário do CNPJ é opcional. Tudo vai só ao validador.
8. Comprovante de Inscrição no CNPJ emitido na semana do pedido.
9. Em qual conta Google está a propriedade GA4 `G-S6RZHLJJX0`, com acesso de administrador para o e-mail institucional.
10. Se já existe conta Google Ads em nome de Itaguaí, ou cadastro anterior no Google para ONGs, Goodstack ou TechSoup.
11. Em nome de quem estão a conta Hostinger e o domínio; ligar a renovação automática (vence em 01/07/2027); autorizar o registro TXT do Search Console.
12. A quem pertence a conta Ads 5552286564, sem nome no login conectado. A 6304775709 é da filial do Rio e não serve para Itaguaí.

## 5. (III) Conta Google e validação, fora do site

1. Testar a caixa `contato@` (enviar de fora e responder); olhar o spam por `verifications@mail.goodstack.org`.
2. Criar a conta Google com o e-mail do domínio e verificação em duas etapas.
3. Search Console: propriedade de domínio por TXT (ao lado do SPF, sem substituí-lo) e envio de `https://cruzvermelhaitaguai.org/sitemap.xml`. Recomendado, não é exigência; não esperar a indexação para pedir.
4. GA4: localizar a propriedade ou criar uma nova na conta institucional e trocar `medicao.google_analytics`. Marcar como evento-chave `contato_whatsapp` e `contato_email`; `contato_telefone` fica secundária.
5. Google para ONGs e Goodstack: copiar do cartão a razão social "CRUZ VERMELHA BRASILEIRA FILIAL DO MUNICIPIO DE ITAGUAI", o endereço e o CNPJ. Não escolher a nacional nem outra filial.
6. Ativar o Ad Grants: informar `https://cruzvermelhaitaguai.org/`, sem www; não criar conta em ads.google.com.
7. Depois de aprovado:
   - aceitar o perfil de pagamentos;
   - vincular o GA4 e importar as conversões com contagem "uma";
   - no mesmo dia, publicar "Google Ads" no aviso e na política, e repetir o teste com `?gclid=` (se aparecer `_gcl_*`, entra na tabela e no apagador);
   - segmentar os anúncios em Itaguaí;
   - sitelinks para `/voluntariado/`, `/quem-somos/` e `/contato/`;
   - não usar `/doe/` como destino enquanto não houver meio de doação.
8. Completar o PSI de celular das 5 URLs que faltam. Já medidos: `/` 95, `/privacidade/` 97, `/quem-somos/` 91.

## 6. (IV) Descartados e por quê

- **502 e quedas de conexão:** artefato do proxy deste ambiente (`recentRelayFailures`); 40 de 40 respostas 200 com AdsBot.
- **"Falta medição no PSI" e TTFB de 11 s:** a medição existe e a lentidão não se reproduziu.
- **Dois saltos em `http://www`:** dentro do domínio, sem regra violada.
- **Redirecionar `/sobre` e `/cursos`:** não há prova de que existiram; redirecionar seria inventar histórico.
- **Princípios idênticos a Petrópolis como achado próprio:** é texto canônico do Movimento e o revisor avalia um domínio por vez. Reescrever distorceria; fica dentro do achado 1.
- **"Bloco local maior que o comum em cada página":** não é regra e empurra a inflar texto.
- **"É melhor adiar a submissão" por falta de notícias:** blog e notícias são recomendação. O que decide é ter atividade a descrever.
- **Escrever "transferência para conta do CNPJ" em `/doe/`:** só se a conta existir.
- **Trocar o rótulo "Doe" do cabeçalho:** é do núcleo e a página aceita itens.
- **Página de transparência vazia ou "em construção":** isso sim é motivo de recusa.
- **Formulário com página de obrigado:** o site é estático e o evento de clique atende à política. Só vale se a diretoria quiser e houver quem responda.
- **`foundingDate` 2012-08-03, `nonprofitStatus`, `legalName` igual a `name`, WebSite e BreadcrumbList:** a data é de inscrição, não de fundação; o schema não tem valor para o Brasil; o resto é dispensável.
- **Nome da organização no h1 da home:** o rótulo acima e o parágrafo seguinte já identificam a filial e a missão.
- **HSTS preload, CAA, DMARC em quarentena agora, CSP completa:** sem efeito no Ad Grants e com risco operacional.
- **Titular público no WHOIS:** a política pede controle administrativo, não WHOIS.
- **Bases de política sem confirmação:** citação da Goodstack sobre "mission area", índice de qualidade como base de conteúdo, `answer/9004493` aplicada ao texto do site, política de consentimento do Google (vale para a Europa).

## Não verificado

- As regras novas do `.htaccess` não foram testadas em Apache.
- O teste de rede real (G111) depois da mudança foi só o do verificador, em memória; o meu confirmou a ordem da fila com a rede bloqueada.
- O número 191 da FICV.
- O contraste final sobre as fotos vem da simulação do verificador.
- O Lighthouse e o PSI não foram refeitos.
- O conteúdo de `/paginaantiga/` não foi relido além do status.
