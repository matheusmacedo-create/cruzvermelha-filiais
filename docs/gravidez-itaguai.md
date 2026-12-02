# Calculadora gestacional e calendário da gestação (Itaguaí)

Criada em 30/11/2026 para o Google Ad Grants de Itaguaí: é a página de destino da campanha de gravidez
(`/calculadora-gestacional/`) e a forma de cadastro (lead) do nicho. **Publicada em 30/11/2026, às 17h59
de Brasília** (ver "Publicação" no fim). O domínio `cruzvermelhaitaguai.org` está verificado no Resend da
filial desde 30/11/2026, e os e-mails saem.

## O que a página faz

1. **Calculadora no topo**, por quatro caminhos: última menstruação, ultrassom (data, semanas e dias do
   laudo), data provável do parto e concepção. A conta roda no navegador; nada do que se digita sai do
   aparelho.
2. **Resultado**: semanas e dias, mês e trimestre (tabela da Caderneta), data provável do parto, quanto
   falta e uma barra até 40 semanas.
3. **Logo abaixo do resultado, o cadastro**: só e-mail e um aceite específico (gravidez é dado de saúde,
   LGPD art. 11, I). É o ponto em que nenhuma concorrente pede o contato.
4. **As datas do pré-natal** (linha do tempo), com botões para salvar na agenda (.ics) e imprimir.
5. Conteúdo com fonte: pré-natal no SUS, exames, vacinas, sinais de alerta, meses e trimestres, como a
   conta é feita, direitos (acompanhante, doula, plano de parto) e perguntas frequentes.

O que veio de cada concorrente (levantamento de 30/11/2026):

| Página | O que aproveitamos |
| --- | --- |
| Fetalmed | Vários caminhos de cálculo; calendário do pré-natal no resultado; data de atualização à vista |
| Tua Saúde | Tabela de semanas em meses; perguntas frequentes; lista de fontes |
| Espaço Amãe | Calculadora logo no começo; explicação de quando o ultrassom ajusta a data |
| Flo | O aviso de que a conta não sai do aparelho |
| BabyCenter | O modelo de cadastro: data do parto em troca do acompanhamento por e-mail |
| SOGESP, Origem Med, Pampers | O que não fazer: calculadora escondida atrás de menus, formulário quebrado, conteúdo sem fonte |

## Fontes do conteúdo

- Ministério da Saúde, **Caderneta Brasileira da Gestante**, 1ª edição, 2026 (pré-natal, consultas,
  exames, vacinas, sinais de alerta, meses e trimestres, direitos, plano de parto):
  https://www.gov.br/saude/pt-br/assuntos/saude-de-a-a-z/s/saude-da-mulher/publicacoes/caderneta-brasileira-da-gestante.pdf
- Ministério da Saúde, página Pré-natal (onde procurar atendimento).
- Manual MSD, versão para a família, "Exame de gravidez e data prevista do parto" (set. 2024): data provável
  do parto = última menstruação + 280 dias; concepção + 266 dias; ajuste pelo ultrassom do começo.

Texto de saúde novo só entra com fonte oficial. As datas do pré-natal existem em dois lugares e precisam
ficar iguais: `filiais/itaguai/estaticos/assets/gravidez.js` (`MARCOS`) e
`filiais/itaguai/estaticos/api/lib/gravidez.php` (`GR_MARCOS`, campo `resumo`).

## Arquivos

| Arquivo | Papel |
| --- | --- |
| `filiais/itaguai/paginas/calculadora-gestacional.html` | O texto da página |
| `filiais/itaguai/estaticos/assets/gravidez.css` e `gravidez.js` | Estilo e calculadora (só esta página carrega) |
| `filiais/itaguai/estaticos/api/gravidez.php` | Cadastro, confirmação dos avisos e saída |
| `filiais/itaguai/estaticos/api/avisos.php` | Avisos diários e limpeza (só linha de comando, cron) |
| `filiais/itaguai/estaticos/api/lib/gravidez.php` | Datas, banco, e-mails e envio pelo Resend |
| `filiais/itaguai/paginas/privacidade.html` | Seção `#gravidez` e Resend como operador |

A página tem `"sem_pixel": true` no `filial.json`: o Pixel da Meta não carrega nela, mesmo com
consentimento (a Meta trata o endereço visitado como dado de saúde). O Google Analytics, com
consentimento, recebe só os eventos `ferramenta_usada`, `agenda_salva` e `cadastro_lembrete`, sem datas
nem e-mail.

## Guia da gravidez (desde 02/12/2026)

Em volta da calculadora há um guia com uma página de entrada e oito matérias, para o Google Ads ter uma
página de destino por grupo de anúncios e para quem chega por uma dúvida (sintomas, vacinas, sinais de
alerta) cair num texto sobre ela e seguir até a calculadora.

| Endereço | Arquivo em `paginas/` | Grupo de anúncios que serve |
| --- | --- | --- |
| `/gravidez/` | `gravidez.html` | Marca e termos gerais ("gravidez", "gestação") |
| `/gravidez/sintomas-de-gravidez/` | `gravidez-sintomas.html` | Sintomas, teste de gravidez |
| `/gravidez/pre-natal/` | `gravidez-pre-natal.html` | Pré-natal, exames, vacinas da gestante |
| `/gravidez/semana-a-semana/` | `gravidez-semana-a-semana.html` | Semanas e meses, trimestres, tamanho do bebê |
| `/gravidez/sinais-de-alerta/` | `gravidez-sinais-de-alerta.html` | Sinais de alerta, pré-eclâmpsia, pressão alta |
| `/gravidez/cuidados-no-dia-a-dia/` | `gravidez-cuidados.html` | Alimentação, enjoo, atividade física |
| `/gravidez/direitos-da-gestante/` | `gravidez-direitos.html` | Direitos, plano de parto, licença-maternidade |
| `/gravidez/trabalho-de-parto/` | `gravidez-trabalho-de-parto.html` | Trabalho de parto, bolsa da maternidade |
| `/gravidez/pos-parto-e-amamentacao/` | `gravidez-pos-parto.html` | Pós-parto, amamentação |

Como as peças se ligam:

- **Calculadora rápida** (`_trechos/calc-rapida.html` e `assets/guia.js`): em cada matéria, a pessoa põe
  o primeiro dia da última menstruação e vai para a calculadora já com o resultado e o cadastro na tela. A
  data passa pelo `sessionStorage` do navegador (chave `cvbi_gr_dum`), é apagada assim que a calculadora a
  lê e nunca vai no endereço, que chegaria ao servidor e ao Analytics.
- **Atalhos**: trilha (Início › Gravidez › matéria, também em JSON-LD), "Continue lendo" com as três
  matérias seguintes (`{{cartoes gravidez 3}}`, que dá a volta), "Leia a matéria completa" no fim de cada
  seção da calculadora, faixa e cartões na home, "Gravidez" no menu.
- **Enviar pelo WhatsApp** (`{{compartilhar}}`): link `wa.me` com o texto de `"compartilhar"` do
  `filial.json` e o endereço da página.
- **Vídeos oficiais** (Ministério da Saúde, Secretaria de Estado de Saúde do RJ, Secretaria Municipal de
  Saúde do Rio e UNICEF Brasil): só um botão até o toque; depois, o player de `youtube-nocookie.com`.
  Nada é pedido ao YouTube antes disso (conferido no navegador). Cada ID foi confirmado pelo oEmbed do
  YouTube em 02/12/2026.
- **Fotos**: 13 fotos de licença livre do Wikimedia Commons (Agência Senado, Marinha do Brasil, Prefeitura
  de Olinda, Governo do Acre e fotógrafos), recortadas em 3:2 e convertidas em WebP, com autor e licença no
  `fotos.json` e na página `/creditos/`. Não há foto livre da Caderneta nem de gestante sendo vacinada no
  Brasil: a da vacina é de Jacarta (Indonésia), com a legenda dizendo isso.
- **Infográfico** (`_trechos/linha-pre-natal.html`): SVG próprio com as datas da Caderneta. Mudou uma
  data do pré-natal, mude aqui também (além de `MARCOS` e `GR_MARCOS`).
- Todas as páginas do guia têm `"sem_pixel": true` e carregam `gravidez.css`, `guia.css` e `guia.js`.
  Medição (GA4, com consentimento): `calculadora_rapida` e `video_iniciado`, sem datas.

O texto de cada matéria sai da Caderneta Brasileira da Gestante (2026) e, nos sintomas e na contagem das
semanas, do Manual MSD; cada matéria lista as suas fontes. Matéria nova entra no `filial.json` com
`"grupo": "gravidez"`, `"cartao"`, `"trilha"`, `"compartilhar"` e `"foto_social"`, na posição em que deve
aparecer no caminho de leitura.

## Como funciona o cadastro

1. A pessoa calcula, deixa o e-mail e marca o aceite. O servidor guarda e-mail, data provável do parto,
   data e versão do aceite e a campanha (utm), e manda **o calendário** na hora. Se o Resend recusar
   (domínio não verificado, serviço fora do ar), o cadastro fica guardado e o `avisos.php` manda o
   calendário na próxima hora em que o envio funcionar, por até 7 dias.
2. O calendário traz o botão **"Quero os avisos"**. Só quem confirma recebe os avisos (proteção contra
   alguém cadastrar o e-mail de outra pessoa).
3. O `avisos.php`, de hora em hora (avisos só das 8h às 20h de Brasília), manda o aviso de cada etapa que chega: 7 semanas (ultrassom), 20
   (dTpa e movimentos do bebê), 24 (glicose), 28 (3º trimestre, VSR, plano de parto), 36 (consultas
   semanais, maternidade, acompanhante) e 37 (sinais do parto). Etapas que já tinham passado no dia do
   cadastro não são mandadas.
4. Todo e-mail tem "cancelar e apagar" (e o cabeçalho de descadastro em um clique). Cancelar apaga o
   registro na hora. O `avisos.php` apaga tudo 30 dias depois da data provável do parto e os cadastros
   não confirmados em 30 dias.
5. Proteções: campo-armadilha para robôs, só aceita pedidos do próprio site, até 5 cadastros por hora
   por endereço (o IP fica só em hash, por 24 horas), mesmo e-mail recebe de novo no máximo a cada 10
   minutos.

## Instalar no servidor (Hostinger, conta da filial)

Nada disso entra no Git. Fazer só com o OK do responsável.

1. O banco fica **fora** do `public_html`, em `domains/cruzvermelhaitaguai.org/dados/`; o próprio PHP cria a
   pasta na primeira vez.
2. Criar `public_html/api/config-gravidez.php` (a API de arquivos da Hostinger só grava dentro do
   `public_html`; o `api/.htaccess` bloqueia `config*.php` pela web, e o arquivo só devolve um array):

   ```php
   <?php
   return [
     'banco' => 'sqlite:/home/<conta>/domains/cruzvermelhaitaguai.org/dados/gravidez.sqlite',
     'segredo' => '<64 caracteres aleatórios>',
     'site' => 'https://cruzvermelhaitaguai.org',
     'remetente' => 'Cruz Vermelha Itaguaí <avisos@cruzvermelhaitaguai.org>',
     'responder_para' => 'contato@cruzvermelhaitaguai.org',
     'resend_chave' => '<chave do Resend da filial>',
   ];
   ```

3. No Resend da filial, verificar o domínio `cruzvermelhaitaguai.org` (registros DNS na Hostinger) antes
   do primeiro envio. Sem domínio verificado, o Resend recusa o remetente.
4. Gerar (`python3 scripts/gerar.py itaguai`) e enviar `dist/itaguai/`, inclusive `api/` com os dois
   `.htaccess` (eles bloqueiam a `lib/` e o `avisos.php` pela web).
5. Cron de hora em hora (hPanel ou API da Hostinger, `cron-jobs`):
   `php /home/<conta>/domains/cruzvermelhaitaguai.org/public_html/api/avisos.php`
6. Conferir: um cadastro de teste com e-mail da equipe, o "Quero os avisos", o "cancelar e apagar", e
   `/api/lib/gravidez.php`, `/api/avisos.php` e `/api/config-gravidez.php` respondendo 403 ou 404.

## Testar sem servidor

Com `CVB_GRAVIDEZ_CONFIG` apontando para uma configuração com `'modo_teste' => true` e
`'pasta_teste' => '/tmp/emails'`, os e-mails viram arquivos HTML em vez de ir para o Resend:

```bash
python3 scripts/gerar.py itaguai
CVB_GRAVIDEZ_CONFIG=/tmp/config-gravidez.php php -S 127.0.0.1:8099 -t dist/itaguai
CVB_GRAVIDEZ_CONFIG=/tmp/config-gravidez.php php dist/itaguai/api/avisos.php
```

## Publicação (30/11/2026)

Pedido do responsável ("sim, pode publicar"), a partir de `c52d1df`, pela API de arquivos da Hostinger
(conta u448697994, credenciais temporárias de envio, não guardadas):

1. Antes: os 18 arquivos que mudariam foram comparados com o ar. Os 10 que já existiam estavam iguais ao
   Git em `ed3a8cd`, a não ser pelas mudanças desta entrega.
2. Enviados, nesta ordem: `api/.htaccess`, `api/lib/.htaccess`, `api/config-gravidez.php` (fora do Git),
   `api/lib/gravidez.php`, `api/gravidez.php`, `api/avisos.php`, `assets/gravidez.css`,
   `assets/gravidez.js`, `calculadora-gestacional/index.html`, `privacidade/index.html`, as outras 8
   páginas (bloco de medição) e `sitemap.xml`. Cache limpo.
3. Conferido no ar: `conferir_no_ar.py itaguai` com os 27 estáticos iguais (os 3 PHP não são servidos como
   texto, de propósito); `api/config-gravidez.php`, `api/lib/`, `api/avisos.php` e as pastas respondendo
   403; cadastro de teste com o endereço de teste do Resend (`delivered@resend.dev`) gravado e na fila
   (`enviado: false`, domínio não verificado); cadastro sem aceite recusado; num navegador de 390 px, a
   calculadora certa, o cadastro visível, sem rolagem lateral, sem erro e sem nenhum pedido à Meta.
4. Cron de hora em hora (minuto 23), uid `aCjOawg3GZ`, com o PHP 8.3 da conta:
   `/opt/alt/php83/usr/bin/php /home/u448697994/domains/cruzvermelhaitaguai.org/public_html/api/avisos.php`.

Para desfazer: gerar a partir de `ed3a8cd` e reenviar as 10 páginas e o `sitemap.xml`; apagar
`calculadora-gestacional/`, `assets/gravidez.*` e `api/` (os `.htaccess` só depois do resto); apagar o cron
`aCjOawg3GZ`. O banco fica em `domains/cruzvermelhaitaguai.org/dados/`.

Não testado: um e-mail chegando na caixa de uma pessoa da equipe e um celular de verdade.

Conferido de novo em 02/12/2026, a partir de `e80ab72`: os 42 arquivos do build estão no ar com o mesmo
tamanho, os 7 PHP com o mesmo conteúdo (lidos pela API de arquivos, sem abrir as configurações); a
página tem todas as seções (sintomas, pré-natal, sinais de alerta, semanas e meses, trimestres, tamanho do
bebê, como a conta é feita, direitos, perguntas) e a data de 1º/12; o `sitemap.xml` lista a calculadora;
`config-gravidez.php`, `lib/` e `avisos.php` respondem 403; o cron rodou às 13h23 (UTC) sem fila nem
falha; num navegador de 390 px, sem rolagem lateral, sem erro e sem pedido à Meta mesmo com tudo aceito.

## Pendências

- Mandar um cadastro com o e-mail de alguém da equipe e conferir que o calendário chega (e não cai no
  spam), o "Quero os avisos" e o "cancelar e apagar".
- Ligar a conta do Grants de Itaguaí no AdCopilot, criar a conversão do cadastro e a campanha.
- Uma enfermeira ou obstetra revisar o texto e aparecer como revisora, com registro profissional: é o
  principal sinal de confiança das páginas que lideram o Google.
- Chaves do Resend: as duas que passaram pelo chat (30/11 e 01/12/2026) ficam em uso, por decisão do responsável em 01/12/2026. A do servidor só envia e-mail.
