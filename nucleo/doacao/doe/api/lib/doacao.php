<?php
declare(strict_types=1);

/*
 * Doação online por PIX, pela API Pública da Únicopag (núcleo das filiais).
 *
 * Usado por doe/api/doacao.php (cria a cobrança e mostra o status) e doe/api/webhook.php (aviso da Únicopag).
 * O aviso só dispara a reconsulta: quem decide se a doação foi paga é sempre GET /transactions/{hash}.
 *
 * Fora do Git, só no servidor:
 *   public_html/doe/api/config-doacao.php   chave da Únicopag, banco, segredo, Resend (o .htaccess da pasta bloqueia)
 *   domains/<domínio>/dados/doacoes.sqlite   as doações, FORA do public_html (o PHP cria a pasta)
 * Dados públicos da filial (nome, CNPJ, e-mail, valores): lib/filial.php, gerado por scripts/gerar.py.
 * Funciona em PHP 7.4 ou mais novo. Instalação: docs/doacao-online.md.
 */

const DC_UNICOPAG_URL = 'https://api.cloud.unicopag.com.br/public/v1';
const DC_ACEITE_VERSAO = 'v1-2026-12-01';

final class ErroDoacao extends RuntimeException
{
    /** @var int */
    public $status;

    public function __construct(string $mensagem, int $status = 422)
    {
        parent::__construct($mensagem);
        $this->status = $status;
    }
}

function dc_filial(): array
{
    static $f = null;
    if ($f === null) {
        $f = require __DIR__ . '/filial.php';
    }
    return $f;
}

function dc_config(): array
{
    static $c = null;
    if ($c !== null) {
        return $c;
    }
    $arquivo = getenv('CVB_DOACAO_CONFIG') ?: dirname(__DIR__) . '/config-doacao.php';
    if (!is_file($arquivo)) {
        throw new ErroDoacao('configuração não encontrada', 503);
    }
    $c = require $arquivo;
    foreach (['banco', 'segredo'] as $k) {
        if (empty($c[$k])) {
            throw new ErroDoacao("configuração sem \"$k\"", 503);
        }
    }
    return $c;
}

// A doação online só aparece na página quando a chave da Únicopag está no servidor.
function dc_ativa(): bool
{
    try {
        return trim((string)(dc_config()['unicopag_token'] ?? '')) !== '';
    } catch (Throwable $e) {
        return false;
    }
}

function dc_db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $dsn = dc_config()['banco'];
    if (strncmp($dsn, 'sqlite:', 7) !== 0) {
        throw new ErroDoacao('o banco precisa ser SQLite', 503);
    }
    $pasta = dirname(substr($dsn, 7));
    if (!is_dir($pasta) && !mkdir($pasta, 0700, true) && !is_dir($pasta)) {
        throw new ErroDoacao('não foi possível criar a pasta do banco', 503);
    }
    $pdo = new PDO($dsn, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('CREATE TABLE IF NOT EXISTS dc_doacoes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        token TEXT NOT NULL UNIQUE,
        nome TEXT NOT NULL,
        email TEXT NOT NULL,
        cpf TEXT NOT NULL,
        telefone TEXT NOT NULL,
        valor_centavos INTEGER NOT NULL,
        status TEXT NOT NULL,
        unicopag_hash TEXT,
        unicopag_status TEXT,
        pix_copia_cola TEXT,
        pix_imagem TEXT,
        utm_source TEXT,
        utm_campaign TEXT,
        aceite_versao TEXT NOT NULL,
        criado_em TEXT NOT NULL,
        atualizado_em TEXT NOT NULL,
        consultado_em TEXT,
        pago_em TEXT,
        emails_em TEXT
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS dc_doacoes_hash ON dc_doacoes (unicopag_hash)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS dc_doacoes_cpf ON dc_doacoes (cpf, status, valor_centavos)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS dc_tentativas (chave TEXT NOT NULL, quando INTEGER NOT NULL)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS dc_tentativas_chave ON dc_tentativas (chave, quando)');
    return $pdo;
}

// ---------------------------------------------------------------- validação
function dc_digitos(string $t): string
{
    return preg_replace('/\D+/', '', $t) ?? '';
}

function dc_cpf_valido(string $cpf): bool
{
    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }
    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += (int)$cpf[$i] * (($t + 1) - $i);
        }
        $dv = ((10 * $soma) % 11) % 10;
        if ((int)$cpf[$t] !== $dv) {
            return false;
        }
    }
    return true;
}

function dc_texto($v, int $limite): string
{
    $t = trim(preg_replace('/\s+/u', ' ', (string)$v) ?? '');
    return mb_substr($t, 0, $limite);
}

function dc_brl(int $centavos): string
{
    return 'R$ ' . number_format($centavos / 100, 2, ',', '.');
}

function dc_ip(): string
{
    return (string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
}

// Freio de abuso: no máximo $maximo registros da mesma chave em $janela segundos.
function dc_limitar(string $tipo, string $valor, int $maximo, int $janela): void
{
    if ($valor === '') {
        return;
    }
    $db = dc_db();
    $chave = $tipo . ':' . hash_hmac('sha256', $valor, dc_config()['segredo']);
    $db->prepare('DELETE FROM dc_tentativas WHERE quando < ?')->execute([time() - 86400]);
    $q = $db->prepare('SELECT COUNT(*) FROM dc_tentativas WHERE chave = ? AND quando > ?');
    $q->execute([$chave, time() - $janela]);
    if ((int)$q->fetchColumn() >= $maximo) {
        throw new ErroDoacao('Muitas tentativas seguidas. Aguarde alguns minutos e tente de novo.', 429);
    }
    $db->prepare('INSERT INTO dc_tentativas (chave, quando) VALUES (?, ?)')->execute([$chave, time()]);
}

// ---------------------------------------------------------------- Únicopag
function dc_unicopag(string $metodo, string $caminho, ?array $corpo = null): array
{
    $c = dc_config();
    $ch = curl_init(rtrim($c['unicopag_url'] ?? DC_UNICOPAG_URL, '/') . $caminho);
    $cabecalhos = ['Authorization: Bearer ' . $c['unicopag_token'], 'Accept: application/json'];
    $opcoes = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_CUSTOMREQUEST => $metodo];
    if ($corpo !== null) {
        $cabecalhos[] = 'Content-Type: application/json';
        $opcoes[CURLOPT_POSTFIELDS] = json_encode($corpo, JSON_UNESCAPED_UNICODE);
    }
    $opcoes[CURLOPT_HTTPHEADER] = $cabecalhos;
    curl_setopt_array($ch, $opcoes);
    $resposta = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $erro = curl_error($ch);
    curl_close($ch);
    $dados = json_decode((string)$resposta, true);
    return [$status, is_array($dados) ? $dados : [], $erro];
}

// A situação da Únicopag vira uma das nossas: pendente, pago, falhou, estornado.
function dc_situacao(string $s): string
{
    if ($s === 'paid') {
        return 'pago';
    }
    if (in_array($s, ['refunded', 'chargeback', 'pre_chargeback', 'waiting_refund', 'in_mediation'], true)) {
        return 'estornado';
    }
    if (in_array($s, ['refused', 'failed', 'cancelled', 'checkout_abandoned'], true)) {
        return 'falhou';
    }
    return 'pendente';
}

function dc_por_token(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
        return null;
    }
    $q = dc_db()->prepare('SELECT * FROM dc_doacoes WHERE token = ?');
    $q->execute([$token]);
    $l = $q->fetch();
    return $l ?: null;
}

/** Cria a cobrança PIX (ou devolve o PIX aberto do mesmo CPF e valor, dos últimos 30 minutos). */
function dc_criar(array $e): array
{
    if (!dc_ativa()) {
        throw new ErroDoacao('A doação online ainda não está disponível. Fale com a filial pelo WhatsApp.', 503);
    }
    $f = dc_filial();
    $valor = (int)round(((float)($e['valor_centavos'] ?? 0)));
    if ($valor < (int)$f['minimo'] || $valor > (int)$f['maximo']) {
        throw new ErroDoacao('Escolha um valor entre ' . dc_brl((int)$f['minimo']) . ' e ' . dc_brl((int)$f['maximo']) . '.');
    }
    $nome = dc_texto($e['nome'] ?? '', 120);
    if (mb_strlen($nome) < 5 || strpos($nome, ' ') === false) {
        throw new ErroDoacao('Informe o seu nome completo.');
    }
    $email = mb_strtolower(dc_texto($e['email'] ?? '', 190));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new ErroDoacao('Confira o e-mail: ele parece incompleto.');
    }
    $cpf = dc_digitos((string)($e['cpf'] ?? ''));
    if (!dc_cpf_valido($cpf)) {
        throw new ErroDoacao('CPF inválido. Confira os 11 números.');
    }
    $telefone = dc_digitos((string)($e['telefone'] ?? ''));
    if (strlen($telefone) === 13 && strncmp($telefone, '55', 2) === 0) {
        $telefone = substr($telefone, 2);
    }
    if (strlen($telefone) < 10 || strlen($telefone) > 11) {
        throw new ErroDoacao('Informe o celular com DDD.');
    }
    if (($e['aceite'] ?? false) !== true) {
        throw new ErroDoacao('Confirme que leu o aviso de privacidade.');
    }
    $o = is_array($e['origem'] ?? null) ? $e['origem'] : [];
    $utmSource = dc_texto($o['utm_source'] ?? '', 80) ?: null;
    $utmCampaign = dc_texto($o['utm_campaign'] ?? '', 120) ?: null;

    dc_limitar('ip', dc_ip(), 10, 600);
    dc_limitar('cpf', $cpf, 10, 3600);

    $db = dc_db();
    $q = $db->prepare("SELECT * FROM dc_doacoes WHERE cpf = ? AND valor_centavos = ? AND status = 'pendente' AND pix_copia_cola IS NOT NULL AND criado_em > ? ORDER BY id DESC LIMIT 1");
    $q->execute([$cpf, $valor, gmdate('c', time() - 1800)]);
    $aberta = $q->fetch();
    if ($aberta) {
        $aberta = dc_sincronizar($aberta, true);
        if ($aberta['status'] === 'pendente') {
            return $aberta;
        }
    }

    $token = bin2hex(random_bytes(16));
    $corpo = [
        'payment_method' => 'pix',
        'installments' => 1,
        'cart' => [['hash' => 'doacao-' . $f['slug'], 'title' => 'Doação · ' . $f['nome'], 'price' => $valor, 'quantity' => 1, 'operation_type' => 1]],
        'customer' => ['name' => $nome, 'email' => $email, 'phone_number' => $telefone, 'document' => $cpf],
        'postback_url' => rtrim($f['site'], '/') . '/doe/api/webhook.php',
        'ip_address' => dc_ip(),
        'tracking' => array_filter(['utm_source' => $utmSource, 'utm_campaign' => $utmCampaign]),
        'metadata' => ['token' => $token, 'tipo' => 'doacao'],
    ];
    [$status, $r, $erro] = dc_unicopag('POST', '/payments', $corpo);
    $falha = $r['message'] ?? $r['error'] ?? (is_string($r['errors'] ?? null) ? $r['errors'] : null);
    if ($status < 200 || $status >= 300 || empty($r['hash']) || $falha !== null && empty($r['pix'])) {
        error_log('doacao: Únicopag respondeu ' . $status . ' ' . substr(json_encode($r, JSON_UNESCAPED_UNICODE) ?: $erro, 0, 300));
        throw new ErroDoacao('Não conseguimos gerar o PIX agora. Tente de novo em alguns minutos ou fale com a filial pelo WhatsApp.', 502);
    }
    $pix = is_array($r['pix'] ?? null) ? $r['pix'] : [];
    if (empty($pix['pix_qr_code'])) {
        error_log('doacao: PIX sem código na resposta, venda ' . $r['hash']);
        throw new ErroDoacao('Não conseguimos gerar o PIX agora. Tente de novo em alguns minutos.', 502);
    }
    $agora = gmdate('c');
    $situacao = dc_situacao((string)($r['payment_status'] ?? ''));
    $db->prepare('INSERT INTO dc_doacoes (token, nome, email, cpf, telefone, valor_centavos, status, unicopag_hash, unicopag_status, pix_copia_cola, pix_imagem, utm_source, utm_campaign, aceite_versao, criado_em, atualizado_em, consultado_em) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$token, $nome, $email, $cpf, $telefone, $valor, $situacao === 'pago' ? 'pendente' : $situacao, substr((string)$r['hash'], 0, 64), substr((string)($r['payment_status'] ?? ''), 0, 40),
            (string)$pix['pix_qr_code'], isset($pix['pix_base64']) ? (string)$pix['pix_base64'] : null, $utmSource, $utmCampaign, DC_ACEITE_VERSAO, $agora, $agora, $agora]);
    $nova = dc_por_token($token);
    return $situacao === 'pago' ? dc_sincronizar($nova, true) : $nova;
}

/**
 * Reconsulta a venda na Únicopag (no máximo a cada 8 s, a menos que $forcar) e grava a situação.
 * Quando vira paga, manda o comprovante e o aviso à equipe, uma vez só.
 */
function dc_sincronizar(array $d, bool $forcar = false): array
{
    if ($d['status'] !== 'pendente' || empty($d['unicopag_hash']) || !dc_ativa()) {
        return $d;
    }
    if (!$forcar && $d['consultado_em'] && strtotime($d['consultado_em']) > time() - 8) {
        return $d;
    }
    [$status, $r] = dc_unicopag('GET', '/transactions/' . rawurlencode($d['unicopag_hash']));
    $agora = gmdate('c');
    if ($status !== 200 || empty($r['payment_status'])) {
        dc_db()->prepare('UPDATE dc_doacoes SET consultado_em = ? WHERE id = ?')->execute([$agora, $d['id']]);
        return $d;
    }
    $situacao = dc_situacao((string)$r['payment_status']);
    $db = dc_db();
    $db->prepare('UPDATE dc_doacoes SET status = ?, unicopag_status = ?, consultado_em = ?, atualizado_em = ?, pago_em = COALESCE(pago_em, ?) WHERE id = ?')
        ->execute([$situacao, substr((string)$r['payment_status'], 0, 40), $agora, $agora, $situacao === 'pago' ? $agora : null, $d['id']]);
    $d = dc_por_token($d['token']);
    if ($d['status'] === 'pago' && !$d['emails_em']) {
        // Marca antes de mandar: se dois pedidos chegarem juntos, só um manda.
        $marca = $db->prepare('UPDATE dc_doacoes SET emails_em = ? WHERE id = ? AND emails_em IS NULL');
        $marca->execute([$agora, $d['id']]);
        if ($marca->rowCount() === 1) {
            dc_emails_pago($d);
        }
    }
    return $d;
}

/** O que a página pode ver de uma doação (sem CPF, telefone nem e-mail completo). */
function dc_publica(array $d): array
{
    $saida = ['ok' => true, 'token' => $d['token'], 'status' => $d['status'], 'valor_centavos' => (int)$d['valor_centavos'],
        'primeiro_nome' => explode(' ', $d['nome'])[0], 'criado_em' => $d['criado_em']];
    if ($d['status'] === 'pendente') {
        $saida['pix'] = ['copia_cola' => $d['pix_copia_cola'], 'imagem' => $d['pix_imagem']];
    }
    return $saida;
}

// ---------------------------------------------------------------- e-mails (Resend)
function dc_enviar(string $para, string $assunto, string $html, string $texto): bool
{
    $c = dc_config();
    if (!empty($c['modo_teste'])) {
        $pasta = $c['pasta_teste'] ?? sys_get_temp_dir();
        file_put_contents($pasta . '/doacao-' . date('Ymd-His') . '-' . substr(md5($para . $assunto . microtime()), 0, 6) . '.html', "<!-- para: $para | assunto: $assunto -->\n" . $html);
        return true;
    }
    if (empty($c['resend_chave']) || empty($c['remetente'])) {
        error_log('doacao: sem Resend configurado, e-mail não enviado');
        return false;
    }
    $f = dc_filial();
    $ch = curl_init('https://api.resend.com/emails');
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $c['resend_chave'], 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['from' => $c['remetente'], 'to' => [$para], 'reply_to' => $f['email'], 'subject' => $assunto, 'html' => $html, 'text' => $texto], JSON_UNESCAPED_UNICODE),
    ]);
    $resposta = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($status < 200 || $status >= 300) {
        error_log('doacao: Resend respondeu ' . $status . ' ' . substr((string)$resposta, 0, 200));
        return false;
    }
    return true;
}

function dc_h(string $t): string
{
    return htmlspecialchars($t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dc_emails_pago(array $d): void
{
    $f = dc_filial();
    $nome = explode(' ', $d['nome'])[0];
    $valor = dc_brl((int)$d['valor_centavos']);
    $data = (new DateTimeImmutable($d['pago_em'] ?: 'now'))->setTimezone(new DateTimeZone('America/Sao_Paulo'))->format('d/m/Y H:i');
    $protocolo = strtoupper(substr($d['token'], 0, 8));
    $site = rtrim($f['site'], '/');
    $miolo = '<p style="margin:0 0 12px">Recebemos a sua doação de <b>' . $valor . '</b> por PIX. Ela vai para a conta da filial e sustenta o trabalho humanitário da Cruz Vermelha em ' . dc_h(str_replace('Cruz Vermelha ', '', $f['curto'])) . '.</p>'
        . '<table role="presentation" style="width:100%;border-collapse:collapse;margin:12px 0;font-size:16px">'
        . '<tr><td style="padding:6px 0;color:#5a6577">Valor</td><td style="padding:6px 0;text-align:right"><b>' . $valor . '</b></td></tr>'
        . '<tr><td style="padding:6px 0;color:#5a6577">Data</td><td style="padding:6px 0;text-align:right">' . $data . '</td></tr>'
        . '<tr><td style="padding:6px 0;color:#5a6577">Forma</td><td style="padding:6px 0;text-align:right">PIX</td></tr>'
        . '<tr><td style="padding:6px 0;color:#5a6577">Protocolo</td><td style="padding:6px 0;text-align:right">' . $protocolo . '</td></tr>'
        . '<tr><td style="padding:6px 0;color:#5a6577">Recebedora</td><td style="padding:6px 0;text-align:right">' . dc_h($f['nome']) . '<br>CNPJ ' . dc_h($f['cnpj']) . '</td></tr></table>'
        . '<p style="margin:12px 0 0">A doação é voluntária e não dá direito a produto ou serviço. Guarde este e-mail como comprovante. Dúvidas? Responda esta mensagem.</p>';
    $html = '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>'
        . '<body style="margin:0;background:#f7f8fa;font-family:Arial,Helvetica,sans-serif;color:#1a202c;font-size:17px;line-height:1.55"><div style="max-width:560px;margin:0 auto;padding:24px 16px">'
        . '<p style="margin:0 0 16px;color:#cc0000;font-weight:bold;letter-spacing:.04em">' . dc_h(mb_strtoupper($f['curto'])) . '</p>'
        . '<div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:24px"><h1 style="font-size:24px;line-height:1.2;margin:0 0 12px">Obrigado, ' . dc_h($nome) . '!</h1>' . $miolo . '</div>'
        . '<p style="font-size:14px;color:#5a6577;margin:20px 0 0">' . dc_h($f['nome']) . ' · CNPJ ' . dc_h($f['cnpj']) . ' · <a href="' . $site . '/privacidade/#doacao" style="color:#5a6577">Privacidade</a></p></div></body></html>';
    $texto = "Obrigado, $nome!\n\nRecebemos a sua doação de $valor por PIX em $data. Protocolo $protocolo.\nRecebedora: {$f['nome']}, CNPJ {$f['cnpj']}.\nA doação é voluntária e não dá direito a produto ou serviço. Guarde este e-mail como comprovante.\n";
    dc_enviar($d['email'], "Obrigado, $nome! Sua doação de $valor foi confirmada", $html, $texto);
    $equipe = 'Doação confirmada: ' . $valor . ' por PIX em ' . $data . ' (protocolo ' . $protocolo . ', ' . $d['nome'] . ', ' . $d['email'] . ').'
        . ($d['utm_source'] ? ' Origem: ' . $d['utm_source'] . ($d['utm_campaign'] ? '/' . $d['utm_campaign'] : '') . '.' : '');
    dc_enviar($f['email'], 'Nova doação confirmada: ' . $valor, '<p>' . dc_h($equipe) . '</p>', $equipe . "\n");
}
