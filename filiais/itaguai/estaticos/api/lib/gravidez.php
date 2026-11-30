<?php
declare(strict_types=1);

/*
 * Calendário da gestação (Cruz Vermelha Brasileira – Filial de Itaguaí).
 *
 * Usado por api/gravidez.php (cadastro, confirmação e saída) e por api/avisos.php (avisos diários, cron).
 * Segredos e dados ficam fora do Git:
 *   public_html/api/config-gravidez.php                         chave do Resend, segredo, banco (o .htaccess
 *                                                                da pasta bloqueia o acesso pela web; a API de
 *                                                                arquivos da Hostinger só grava no public_html)
 *   domains/cruzvermelhaitaguai.org/dados/gravidez.sqlite        os cadastros, FORA do public_html (a pasta é
 *                                                                criada pelo próprio PHP na primeira vez)
 * Funciona em PHP 7.4 ou mais novo.
 * Passo a passo da instalação: docs/gravidez-itaguai.md, no repositório cruzvermelha-filiais.
 *
 * As datas do pré-natal (GR_MARCOS) são as mesmas de assets/gravidez.js: mudou lá, muda aqui.
 * Fonte: Caderneta Brasileira da Gestante, Ministério da Saúde, 1ª edição, 2026.
 */

const GR_FILIAL = 'Cruz Vermelha Brasileira – Filial do Município de Itaguaí';
const GR_CNPJ = '17.119.229/0001-42';
const GR_ACEITE_VERSAO = 'v1-2026-11-30';
const GR_PAGINA = '/calculadora-gestacional/';

// de / ate: dias desde o primeiro dia da última menstruação. aviso: manda e-mail quando a data chega.
// resumo: o texto do calendário (igual ao da página); texto: o do e-mail de aviso, mandado quando a etapa chega.
const GR_MARCOS = [
    ['id' => 'ultrassom', 'resumo' => 'O ideal é entre 7 e 12 semanas. Peça na consulta de pré-natal.', 'de' => 49, 'ate' => 90, 'aviso' => true,
        'assunto' => '7 semanas: hora de pedir o primeiro ultrassom',
        'titulo' => 'Ultrassom obstétrico',
        'texto' => 'O ideal é entre 7 e 12 semanas. Peça na consulta de pré-natal. E, se ainda não começou o pré-natal, procure a UBS mais perto de casa: de preferência até a 12ª semana, e no SUS é gratuito.'],
    ['id' => 'dtpa', 'resumo' => 'A partir da 20ª semana, em toda gestação, mesmo que já tenha tomado em outra gravidez. Protege você e o bebê contra coqueluche, difteria e tétano.', 'de' => 140, 'aviso' => true,
        'assunto' => '20 semanas: hora da vacina dTpa',
        'titulo' => 'Vacina dTpa',
        'texto' => 'A partir da 20ª semana, em toda gestação, mesmo que já tenha tomado em outra gravidez. Protege você e o bebê contra coqueluche, difteria e tétano. A partir de agora, preste atenção aos movimentos do bebê: se ficar mais de 4 horas sem se mexer, procure atendimento.'],
    ['id' => 'glicose', 'resumo' => 'De preferência entre 24 e 28 semanas.', 'de' => 168, 'ate' => 202, 'aviso' => true,
        'assunto' => '24 semanas: teste da glicose',
        'titulo' => 'Teste oral de tolerância à glicose (75 g)',
        'texto' => 'De preferência entre 24 e 28 semanas. Pergunte na próxima consulta de pré-natal.'],
    ['id' => 'terceiro', 'resumo' => 'A partir da 28ª semana. A vacina contra o vírus sincicial respiratório protege o bebê da bronquiolite nos primeiros meses.', 'de' => 196, 'aviso' => true,
        'assunto' => '28 semanas: começou o 3º trimestre',
        'titulo' => '3º trimestre: consultas a cada 15 dias e vacina contra o VSR',
        'texto' => 'A partir da 28ª semana, as consultas passam a ser a cada 15 dias. É também a hora da vacina contra o vírus sincicial respiratório (VSR), que protege o bebê da bronquiolite nos primeiros meses. Se quiser, comece o seu plano de parto: a Caderneta da Gestante traz um modelo.'],
    ['id' => 'semanais', 'resumo' => 'A partir da 36ª semana, até o parto.', 'de' => 252, 'aviso' => true,
        'assunto' => '36 semanas: consultas toda semana',
        'titulo' => 'Consultas toda semana',
        'texto' => 'A partir da 36ª semana, até o parto. Confirme com a equipe qual é a sua maternidade de referência e quem será o seu acompanhante: ter acompanhante de sua escolha é um direito garantido por lei.'],
    ['id' => 'sinais', 'resumo' => 'Costumam aparecer a partir das 37 semanas: contrações irregulares de treinamento e, às vezes, a saída do tampão mucoso.', 'de' => 259, 'aviso' => true,
        'assunto' => '37 semanas: sinais de que o parto se aproxima',
        'titulo' => 'Sinais de que o parto se aproxima',
        'texto' => 'Costumam aparecer a partir das 37 semanas: contrações irregulares de treinamento, que vêm e vão, e às vezes a saída do tampão mucoso. Na dúvida, fale com a sua equipe de saúde.'],
    ['id' => 'dpp', 'resumo' => '40 semanas depois do primeiro dia da última menstruação. É uma estimativa: a equipe de saúde pode ajustá-la pelo ultrassom.', 'de' => 280, 'aviso' => false,
        'assunto' => '', 'titulo' => 'Data provável do parto',
        'texto' => '40 semanas depois do primeiro dia da última menstruação. É uma estimativa: a equipe de saúde pode ajustá-la pelo ultrassom.'],
];

const GR_SINAIS = [
    'Pressão acima de 14 por 9 ou mais alta que o habitual',
    'Sangramento vaginal',
    'Dor forte ou que não passa na barriga',
    'Febre de 37,8 °C ou mais',
    'Dor de cabeça forte, visão turva, pontos cegos ou flashes',
    'Inchaço de repente no rosto, nas mãos ou nas pernas',
    'O bebê se mexendo menos ou sem se mexer',
    'Falta de ar, dor forte no peito, convulsão ou desmaio',
];

final class ErroGravidez extends RuntimeException {}

function gr_config(): array
{
    static $c = null;
    if ($c !== null) {
        return $c;
    }
    $arquivo = getenv('CVB_GRAVIDEZ_CONFIG') ?: dirname(__DIR__) . '/config-gravidez.php';
    if (!is_file($arquivo)) {
        throw new ErroGravidez('configuração não encontrada');
    }
    $c = require $arquivo;
    foreach (['banco', 'segredo', 'site', 'remetente'] as $k) {
        if (empty($c[$k])) {
            throw new ErroGravidez("configuração sem \"$k\"");
        }
    }
    if (empty($c['modo_teste']) && empty($c['resend_chave'])) {
        throw new ErroGravidez('configuração sem a chave do Resend');
    }
    return $c;
}

function gr_db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $dsn = gr_config()['banco'];
    if (strncmp($dsn, 'sqlite:', 7) !== 0) {
        throw new ErroGravidez('o banco precisa ser SQLite (sqlite:/caminho/fora/do/public_html)');
    }
    $pasta = dirname(substr($dsn, 7));
    if (!is_dir($pasta) && !mkdir($pasta, 0700, true) && !is_dir($pasta)) {
        throw new ErroGravidez('não foi possível criar a pasta do banco');
    }
    $pdo = new PDO($dsn, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('CREATE TABLE IF NOT EXISTS gr_cadastros (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT NOT NULL UNIQUE,
        dpp TEXT NOT NULL,
        token TEXT NOT NULL UNIQUE,
        criado_em TEXT NOT NULL,
        aceite_versao TEXT NOT NULL,
        aceite_em TEXT NOT NULL,
        calendario_enviado_em TEXT,
        confirmado_em TEXT,
        ultimo_marco TEXT,
        ultimo_envio TEXT,
        origem TEXT NOT NULL DEFAULT \'\'
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS gr_tentativas (ip_hash TEXT NOT NULL, quando INTEGER NOT NULL)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS gr_tentativas_ip ON gr_tentativas (ip_hash, quando)');
    return $pdo;
}

// ---------------------------------------------------------------- datas (dias inteiros desde 1970, sem fuso)
function gr_hoje(): int
{
    $agora = new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo'));
    return gr_dia($agora->format('Y-m-d'));
}

function gr_dia(string $ymd): int
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
        throw new ErroGravidez('data inválida');
    }
    return intdiv(gmmktime(0, 0, 0, (int)$m[2], (int)$m[3], (int)$m[1]), 86400);
}

function gr_ymd(int $dia): string
{
    return gmdate('Y-m-d', $dia * 86400);
}

function gr_data_extenso(int $dia): string
{
    static $meses = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
    $t = $dia * 86400;
    return (int)gmdate('j', $t) . ' de ' . $meses[(int)gmdate('n', $t) - 1] . ' de ' . gmdate('Y', $t);
}

function gr_data_curta(int $dia): string
{
    return gmdate('d/m', $dia * 86400);
}

// O último aviso cuja data já chegou (ou null). Serve para não mandar avisos atrasados de quem se cadastra no meio da gestação.
function gr_marco_vencido(int $ig): ?array
{
    $achado = null;
    foreach (GR_MARCOS as $m) {
        if ($m['aviso'] && $ig >= $m['de']) {
            $achado = $m;
        }
    }
    return $achado;
}

function gr_ordem(?string $id): int
{
    foreach (GR_MARCOS as $i => $m) {
        if ($m['id'] === $id) {
            return $i;
        }
    }
    return -1;
}

// ---------------------------------------------------------------- utilidades
function gr_token(): string
{
    return bin2hex(random_bytes(16));
}

function gr_ip_hash(): string
{
    $ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    return hash_hmac('sha256', $ip, gr_config()['segredo']);
}

function gr_h(string $t): string
{
    return htmlspecialchars($t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function gr_link(string $acao, string $token): string
{
    return rtrim(gr_config()['site'], '/') . '/api/gravidez.php?acao=' . $acao . '&t=' . $token;
}

// ---------------------------------------------------------------- e-mails
function gr_enviar(string $para, string $assunto, string $html, string $texto, string $token): bool
{
    $c = gr_config();
    $sair = gr_link('sair', $token);
    if (!empty($c['modo_teste'])) {
        $pasta = $c['pasta_teste'] ?? sys_get_temp_dir();
        $nome = $pasta . '/' . date('Ymd-His') . '-' . substr(hash('sha256', $para . $assunto . microtime()), 0, 8) . '.html';
        file_put_contents($nome, "<!-- para: $para | assunto: $assunto | sair: $sair -->\n" . $html);
        return true;
    }
    $corpo = [
        'from' => $c['remetente'],
        'to' => [$para],
        'subject' => $assunto,
        'html' => $html,
        'text' => $texto,
        'headers' => ['List-Unsubscribe' => '<' . $sair . '>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click'],
    ];
    if (!empty($c['responder_para'])) {
        $corpo['reply_to'] = $c['responder_para'];
    }
    $ch = curl_init('https://api.resend.com/emails');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $c['resend_chave'], 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($corpo, JSON_UNESCAPED_UNICODE),
    ]);
    $resposta = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($status < 200 || $status >= 300) {
        error_log('gravidez: Resend respondeu ' . $status . ' ' . substr((string)$resposta, 0, 300));
        return false;
    }
    return true;
}

function gr_moldura(string $titulo, string $miolo, string $token): string
{
    $site = rtrim(gr_config()['site'], '/');
    $sinais = '';
    foreach (GR_SINAIS as $s) {
        $sinais .= '<li>' . gr_h($s) . '</li>';
    }
    return '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . gr_h($titulo) . '</title></head>'
        . '<body style="margin:0;background:#f7f8fa;font-family:Arial,Helvetica,sans-serif;color:#1a202c;font-size:17px;line-height:1.55">'
        . '<div style="max-width:560px;margin:0 auto;padding:24px 16px">'
        . '<p style="margin:0 0 16px;color:#cc0000;font-weight:bold;letter-spacing:.04em">CRUZ VERMELHA BRASILEIRA · ITAGUAÍ</p>'
        . '<div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;padding:24px">'
        . '<h1 style="font-size:24px;line-height:1.2;margin:0 0 12px;color:#0f1318">' . gr_h($titulo) . '</h1>'
        . $miolo
        . '<div style="margin-top:24px;padding:16px;border-radius:10px;background:#fff5f5;border:1px solid #f3c7c7">'
        . '<p style="margin:0 0 8px;font-weight:bold">Procure atendimento imediatamente se tiver:</p><ul style="margin:0;padding-left:20px">' . $sinais . '</ul>'
        . '<p style="margin:8px 0 0">Em emergência, ligue <b>192</b> (SAMU). <a href="' . $site . GR_PAGINA . '#sinais-de-alerta" style="color:#cc0000">Lista completa</a></p></div>'
        . '</div>'
        . '<p style="font-size:14px;color:#5a6577;margin:20px 0 6px">Este e-mail informa; ele não substitui o pré-natal nem a sua equipe de saúde. Datas da Caderneta Brasileira da Gestante (Ministério da Saúde, 2026).</p>'
        . '<p style="font-size:14px;color:#5a6577;margin:0 0 6px">Se algo mudou na sua gestação ou você não quer mais receber, <a href="' . gr_link('sair', $token) . '" style="color:#5a6577">cancele e apague os seus dados aqui</a>.</p>'
        . '<p style="font-size:14px;color:#5a6577;margin:0">' . gr_h(GR_FILIAL) . ' · CNPJ ' . GR_CNPJ . ' · <a href="' . $site . '/privacidade/#gravidez" style="color:#5a6577">Privacidade</a></p>'
        . '</div></body></html>';
}

function gr_botao(string $href, string $rotulo): string
{
    return '<p style="margin:20px 0"><a href="' . gr_h($href) . '" style="display:inline-block;background:#cc0000;color:#ffffff;text-decoration:none;font-weight:bold;padding:14px 24px;border-radius:999px">' . gr_h($rotulo) . '</a></p>';
}

// Primeiro e-mail: o calendário inteiro e o botão para confirmar os avisos.
function gr_email_calendario(array $cad): array
{
    $dpp = gr_dia($cad['dpp']);
    $dum = $dpp - 280;
    $ig = gr_hoje() - $dum;
    $linhas = '';
    $texto = "Data provável do parto: " . gr_data_extenso($dpp) . "\n\n";
    foreach (GR_MARCOS as $m) {
        $quando = isset($m['ate']) ? gr_data_curta($dum + $m['de']) . ' a ' . gr_data_curta($dum + $m['ate'])
            : ($m['id'] === 'dpp' ? gr_data_extenso($dum + $m['de']) : 'A partir de ' . gr_data_curta($dum + $m['de']));
        $passou = isset($m['ate']) ? $ig > $m['ate'] : false;
        $cor = $passou ? '#5a6577' : '#a30000';
        $linhas .= '<tr><td style="padding:10px 0;border-bottom:1px solid #e2e8f0;vertical-align:top">'
            . '<b style="color:' . $cor . '">' . gr_h($quando) . '</b><br><b>' . gr_h($m['titulo']) . '</b><br>' . gr_h($m['resumo']) . '</td></tr>';
        $texto .= $quando . ' — ' . $m['titulo'] . ': ' . $m['resumo'] . "\n";
    }
    $s = intdiv(max(0, $ig), 7);
    $d = max(0, $ig) % 7;
    $agora = $s . ' semana' . ($s === 1 ? '' : 's') . ($d ? ' e ' . $d . ' dia' . ($d === 1 ? '' : 's') : '');
    $miolo = '<p style="margin:0 0 8px">Hoje você está com <b>' . gr_h($agora) . '</b>. A data provável do parto é <b>' . gr_h(gr_data_extenso($dpp)) . '</b>.</p>'
        . '<p style="margin:0 0 8px">Estas são as datas do seu pré-natal. Pré-natal no SUS é gratuito: procure a UBS mais perto de casa.</p>'
        . '<table role="presentation" style="width:100%;border-collapse:collapse;margin:8px 0 4px">' . $linhas . '</table>'
        . '<p style="margin:20px 0 0"><b>Quer um aviso antes de cada etapa?</b> Toque no botão. Sem ele, este é o único e-mail que você recebe.</p>'
        . gr_botao(gr_link('confirmar', $cad['token']), 'Quero os avisos')
        . '<p style="margin:0;font-size:15px;color:#5a6577">Não foi você que pediu? <a href="' . gr_link('sair', $cad['token']) . '" style="color:#5a6577">Apague este cadastro</a>.</p>';
    $texto .= "\nQuer um aviso antes de cada etapa? Abra: " . gr_link('confirmar', $cad['token'])
        . "\nNão foi você? Apague o cadastro: " . gr_link('sair', $cad['token']) . "\nEm emergência, ligue 192 (SAMU).\n";
    return ['Seu calendário da gravidez', gr_moldura('Seu calendário da gravidez', $miolo, $cad['token']), $texto];
}

function gr_email_marco(array $cad, array $m): array
{
    $dum = gr_dia($cad['dpp']) - 280;
    $site = rtrim(gr_config()['site'], '/');
    $miolo = '<p style="margin:0 0 8px"><b>' . gr_h($m['titulo']) . '</b></p><p style="margin:0 0 8px">' . gr_h($m['texto']) . '</p>'
        . '<p style="margin:0 0 8px">Data provável do parto: <b>' . gr_h(gr_data_extenso($dum + 280)) . '</b>.</p>'
        . gr_botao($site . GR_PAGINA . '#pre-natal', 'Ver o pré-natal mês a mês');
    $texto = $m['titulo'] . "\n\n" . $m['texto'] . "\n\nData provável do parto: " . gr_data_extenso($dum + 280)
        . "\nMais: " . $site . GR_PAGINA . "\nEm emergência, ligue 192 (SAMU).\nCancelar e apagar os dados: " . gr_link('sair', $cad['token']) . "\n";
    return [$m['assunto'], gr_moldura($m['assunto'], $miolo, $cad['token']), $texto];
}

// Manda o calendário e registra o envio. Se o Resend recusar (domínio não verificado, fora do ar), o
// cadastro fica na fila e o avisos.php tenta de novo.
function gr_mandar_calendario(array $cad): bool
{
    [$assunto, $html, $texto] = gr_email_calendario($cad);
    if (!gr_enviar($cad['email'], $assunto, $html, $texto, $cad['token'])) {
        return false;
    }
    $agora = gmdate('c');
    gr_db()->prepare('UPDATE gr_cadastros SET calendario_enviado_em = ?, ultimo_envio = ? WHERE token = ?')->execute([$agora, $agora, $cad['token']]);
    return true;
}

// ---------------------------------------------------------------- páginas simples (confirmar, sair)
function gr_pagina(string $titulo, string $miolo, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex');
    header('Cache-Control: no-store');
    $site = '';
    try {
        $site = rtrim(gr_config()['site'], '/');
    } catch (Throwable $e) {
    }
    echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">'
        . '<title>' . gr_h($titulo) . ' – Cruz Vermelha Itaguaí</title>'
        . '<style>body{margin:0;font-family:Arial,Helvetica,sans-serif;background:#f7f8fa;color:#1a202c;font-size:18px;line-height:1.55}'
        . '.c{max-width:560px;margin:0 auto;padding:32px 16px}.b{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:24px}'
        . 'h1{font-size:26px;line-height:1.2;margin:0 0 12px}button,.l{display:inline-block;min-height:52px;padding:0 24px;border:0;border-radius:999px;background:#cc0000;color:#fff;font:inherit;font-weight:bold;cursor:pointer;text-decoration:none;line-height:52px}'
        . 'a{color:#cc0000}.p{font-size:15px;color:#5a6577}</style></head><body><div class="c">'
        . '<p style="color:#cc0000;font-weight:bold;letter-spacing:.04em">CRUZ VERMELHA BRASILEIRA · ITAGUAÍ</p><div class="b"><h1>' . gr_h($titulo) . '</h1>' . $miolo . '</div>'
        . '<p class="p"><a href="' . $site . GR_PAGINA . '">Calculadora gestacional</a> · <a href="' . $site . '/privacidade/#gravidez">Privacidade</a></p></div></body></html>';
    exit;
}
