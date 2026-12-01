# Doação online por PIX (Únicopag)

Criada em 01/12/2026, começando por Itaguaí: é o item 1 dos "Próximos passos" do README. **Publicada em
Itaguaí em 01/12/2026, desligada:** falta colar a chave da Únicopag da filial no servidor (ver "Publicação").
Enquanto isso, a página `/doe/` mostra só os outros caminhos (WhatsApp, e-mail, itens), sem formulário.

## Como funciona

1. A página `/doe/` pergunta à API se a doação online está ligada (`/doe/api/doacao.php?acao=info`).
2. A pessoa escolhe o valor (R$ 20, 50, 100, 200 ou outro, de R$ 5 a R$ 5.000), informa nome, e-mail, CPF e
   celular (a Únicopag exige os quatro para gerar o PIX) e marca que leu o aviso de privacidade.
3. O servidor cria a cobrança em `POST /payments` da API Pública da Únicopag e devolve o código PIX. A página
   mostra primeiro o botão **Copiar código PIX** (no celular, o QR não serve) e depois o QR code, para quem está
   no computador. O endereço ganha `?t=<token>`: recarregar ou voltar não perde o PIX.
4. A página consulta a situação a cada 5 segundos; o servidor reconsulta a Únicopag em
   `GET /transactions/{hash}` (no máximo a cada 8 segundos). O aviso da Únicopag (`/doe/api/webhook.php`, o
   `postback_url` de cada venda) também dispara a reconsulta: **quem decide se foi paga é sempre a resposta da
   API**, nunca o corpo do aviso.
5. Paga: agradecimento na tela, comprovante por e-mail para quem doou (valor, data, protocolo, CNPJ da filial)
   e aviso para o e-mail da filial, uma vez só.

Proteções: o mesmo CPF com o mesmo valor reaproveita o PIX aberto dos últimos 30 minutos; até 10 pedidos por
IP em 10 minutos e 10 por CPF por hora (os dois guardados só em hash, por 24 horas); campo-armadilha para
robôs; só aceita pedidos do próprio site. Só PIX por enquanto: cartão passando pelo servidor exige
conformidade PCI DSS.

Medição (GA4, só com a estatística aceita): `begin_checkout` ao gerar o PIX e `purchase` quando o pagamento
entra, com o valor em reais. É a conversão a importar no Google Ads da filial.

## Arquivos

| Arquivo | Papel |
| --- | --- |
| `nucleo/doacao/assets/doacao.css`, `doacao.js` | A página: valor, dados, PIX, agradecimento |
| `nucleo/doacao/doe/api/doacao.php` | Informações, criação do PIX e situação |
| `nucleo/doacao/doe/api/webhook.php` | Aviso da Únicopag (gatilho da reconsulta) |
| `nucleo/doacao/doe/api/lib/doacao.php` | Banco SQLite, Únicopag, e-mails |
| `doe/api/lib/filial.php` (gerado) | Nome, CNPJ, e-mail, site e limites da filial, do `filial.json` |
| `filiais/itaguai/paginas/doe.html` | O texto da página de Itaguaí |
| `filiais/itaguai/paginas/privacidade.html` | Seção `#doacao` e a Únicopag como operadora |

O núcleo só vai para a filial que tem `"doacao": {"minimo": 500, "maximo": 500000}` no `filial.json`
(centavos). Petrópolis não tem, e o site dela não muda.

## O que a filial precisa antes de ligar

1. **Conta de vendedor própria na Únicopag, no CNPJ da filial** (17.119.229/0001-42 em Itaguaí), com conta
   bancária no nome da filial e o PIX habilitado. A conta da Únicopag que estava ligada a esta sessão do Claude
   em 01/12/2026 é de outro vendedor e não serve.
2. O **Token de Integração API** dessa conta (painel da Únicopag, Configurações > API). Ele vai direto para o
   arquivo de configuração do servidor; não precisa passar pelo chat.

## Instalar no servidor

1. Publicar (com o OK do responsável) os arquivos novos e alterados de `dist/itaguai/`: `doe/api/.htaccess` e
   `doe/api/lib/.htaccess` primeiro, depois `doe/api/lib/doacao.php`, `doe/api/lib/filial.php`,
   `doe/api/doacao.php`, `doe/api/webhook.php`, `assets/doacao.css`, `assets/doacao.js`, `doe/index.html`,
   `privacidade/index.html` e `sitemap.xml`. Limpar o cache.
2. Criar `public_html/doe/api/config-doacao.php` (o `.htaccess` da pasta bloqueia `config*.php` pela web):

   ```php
   <?php
   // Reaproveita a chave do Resend da calculadora gestacional (mesmo domínio, já verificado).
   $g = require __DIR__ . '/../../api/config-gravidez.php';
   return [
     'unicopag_token' => '',   // ← colar aqui o Token de Integração API da conta da filial
     'banco' => 'sqlite:/home/<conta>/domains/cruzvermelhaitaguai.org/dados/doacoes.sqlite',
     'segredo' => '<64 caracteres aleatórios>',
     'resend_chave' => $g['resend_chave'],
     'remetente' => 'Cruz Vermelha Itaguaí <doacoes@cruzvermelhaitaguai.org>',
   ];
   ```

   Com `unicopag_token` vazio, a página fica como hoje (sem formulário). Para ligar, basta colar o token no
   gerenciador de arquivos do hPanel e salvar.
3. Testar com um PIX de R$ 5 pago de verdade e conferir: o agradecimento na tela, o comprovante no e-mail, o
   aviso no `contato@`. Depois, reembolsar pelo painel da Únicopag (ou `POST /payments/{hash}/refund`).
4. Conferir `/doe/api/config-doacao.php` e `/doe/api/lib/` respondendo 403.

## Testar sem a Únicopag

`unicopag_url` na configuração aponta para um simulador local, e `modo_teste` grava os e-mails em arquivo:

```php
return ['unicopag_token' => 'token-de-teste', 'unicopag_url' => 'http://127.0.0.1:8098/public/v1',
  'banco' => 'sqlite:/tmp/doacoes.sqlite', 'segredo' => 'teste', 'modo_teste' => true,
  'pasta_teste' => '/tmp/emails', 'origem_teste' => 'http://127.0.0.1:8099'];
```

```bash
CVB_DOACAO_CONFIG=/tmp/config-doacao.php php -S 127.0.0.1:8099 -t dist/itaguai
```

Testado assim em 01/12/2026, num navegador de 390 px: valores e "outro valor", máscaras de CPF e celular,
recusas (CPF inválido, valor fora dos limites, sem aceite, outra origem), PIX na tela, reaproveitamento do PIX
aberto, aviso da Únicopag, agradecimento, os dois e-mails, recarregar com `?t=`, os eventos `begin_checkout` e
`purchase`, e a página desligada (sem token) mostrando só o WhatsApp. **Não testado:** a API real da Únicopag
e um PIX pago de verdade.

## Publicação em Itaguaí (01/12/2026)

Pedido do responsável ("sim, pode publicar"), a partir de `4518e83`, pela API de arquivos da Hostinger
(credenciais temporárias, não guardadas). Antes, o ar foi comparado com o build: mudavam só `doe/index.html`,
`privacidade/index.html` e `sitemap.xml` (cópias guardadas), e havia 8 arquivos novos.

1. Enviados: `doe/api/.htaccess`, `doe/api/lib/.htaccess`, `doe/api/config-doacao.php` (fora do Git, com
   `unicopag_token` vazio e a chave do Resend lida de `api/config-gravidez.php`), `doe/api/lib/filial.php`,
   `doe/api/lib/doacao.php`, `doe/api/doacao.php`, `doe/api/webhook.php`, `assets/doacao.css`,
   `assets/doacao.js`, `doe/index.html`, `privacidade/index.html`, `sitemap.xml`. Cache limpo.
2. Conferido no ar: a configuração, as pastas `doe/api/` e `doe/api/lib/` e os arquivos da `lib/` respondem
   403; `?acao=info` diz `ativa: false`; `?t=` com um token inexistente responde "Doação não encontrada" (a
   configuração carrega e o banco foi criado); `conferir_no_ar.py itaguai` com os estáticos iguais (os PHP não
   são servidos como texto); num navegador de 390 px, `/doe/` mostra o WhatsApp, sem o formulário nem as
   perguntas do PIX, sem rolagem lateral e sem erro; a política tem a seção `#doacao`.

**Para ligar:** no gerenciador de arquivos do hPanel, abrir
`domains/cruzvermelhaitaguai.org/public_html/doe/api/config-doacao.php`, colar o Token de Integração API entre
as aspas de `'unicopag_token' => ''` e salvar. Depois, um PIX de teste de R$ 5 (passo 3 de "Instalar no
servidor").

## Para desfazer

Esvaziar `unicopag_token` no `config-doacao.php` desliga o formulário na hora (a página volta ao WhatsApp).
Para tirar tudo: republicar `doe/index.html`, `privacidade/index.html` e `sitemap.xml` gerados a partir do
commit anterior e apagar `doe/api/` e `assets/doacao.*` (os `.htaccess` por último).
