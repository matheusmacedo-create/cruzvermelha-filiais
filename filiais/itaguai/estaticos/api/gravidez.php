<?php
declare(strict_types=1);

/*
 * Calendário da gestação: cadastro (POST JSON da calculadora), confirmação dos avisos e saída.
 *
 *   POST {acao:"cadastro", email, dpp:"AAAA-MM-DD", aceite:true, site:"", origem:{utm_source, utm_campaign}}
 *   GET  ?acao=confirmar&t=…   página com o botão que confirma os avisos (POST, para robôs de e-mail não confirmarem sozinhos)
 *   GET  ?acao=sair&t=…        página com o botão que apaga o cadastro (POST); o POST "List-Unsubscribe=One-Click"
 *                              dos programas de e-mail apaga direto.
 */

require __DIR__ . '/lib/gravidez.php';

function gr_json(array $dados, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

function gr_cadastro_por_token(string $t): ?array
{
    if (!preg_match('/^[a-f0-9]{32}$/', $t)) {
        return null;
    }
    $q = gr_db()->prepare('SELECT * FROM gr_cadastros WHERE token = ?');
    $q->execute([$t]);
    return $q->fetch() ?: null;
}

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$acao = (string)($_GET['acao'] ?? $_POST['acao'] ?? '');

try {
    gr_config();

    // ------------------------------------------------------------ cadastro (vem da calculadora)
    if ($metodo === 'POST' && $acao === '') {
        $origem = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($origem !== '' && rtrim($origem, '/') !== rtrim(gr_config()['site'], '/')) {
            gr_json(['ok' => false, 'erro' => 'Origem não permitida.'], 403);
        }
        $bruto = file_get_contents('php://input', false, null, 0, 4096) ?: '';
        $e = json_decode($bruto, true);
        if (!is_array($e) || ($e['acao'] ?? '') !== 'cadastro') {
            gr_json(['ok' => false, 'erro' => 'Pedido inválido.'], 400);
        }
        // Armadilha para robôs: o campo "site" fica escondido; gente de verdade não preenche.
        if (trim((string)($e['site'] ?? '')) !== '') {
            gr_json(['ok' => true]);
        }
        if (($e['aceite'] ?? false) !== true) {
            gr_json(['ok' => false, 'erro' => 'Para receber, marque a autorização.'], 422);
        }
        $email = mb_strtolower(trim((string)($e['email'] ?? '')));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            gr_json(['ok' => false, 'erro' => 'Confira o e-mail: ele parece incompleto.'], 422);
        }
        $hoje = gr_hoje();
        $dpp = gr_dia((string)($e['dpp'] ?? ''));
        if ($dpp < $hoje - 14 || $dpp > $hoje + 280) {
            gr_json(['ok' => false, 'erro' => 'Confira a data da calculadora e tente de novo.'], 422);
        }
        $o = is_array($e['origem'] ?? null) ? $e['origem'] : [];
        $limpa = static fn($v) => substr(preg_replace('/[^\w.\-]/u', '', (string)$v) ?? '', 0, 60);
        $origemTxt = trim($limpa($o['utm_source'] ?? '') . '/' . $limpa($o['utm_campaign'] ?? ''), '/');

        $db = gr_db();
        // Limite: 5 cadastros por hora por endereço (o IP fica só em hash, por 24 h).
        $ip = gr_ip_hash();
        $db->prepare('DELETE FROM gr_tentativas WHERE quando < ?')->execute([time() - 86400]);
        $q = $db->prepare('SELECT COUNT(*) FROM gr_tentativas WHERE ip_hash = ? AND quando > ?');
        $q->execute([$ip, time() - 3600]);
        if ((int)$q->fetchColumn() >= 5) {
            gr_json(['ok' => false, 'erro' => 'Muitos pedidos seguidos. Tente de novo daqui a uma hora.'], 429);
        }
        $db->prepare('INSERT INTO gr_tentativas (ip_hash, quando) VALUES (?, ?)')->execute([$ip, time()]);

        $agora = gmdate('c');
        $ig = $hoje - ($dpp - 280);
        $vencido = gr_marco_vencido($ig);
        $q = $db->prepare('SELECT * FROM gr_cadastros WHERE email = ?');
        $q->execute([$email]);
        $existe = $q->fetch();
        if ($existe) {
            // Mesmo e-mail de novo: atualiza a data e reenvia o calendário, no máximo uma vez a cada 10 minutos.
            if ($existe['ultimo_envio'] && strtotime($existe['ultimo_envio']) > time() - 600) {
                gr_json(['ok' => true]);
            }
            $db->prepare('UPDATE gr_cadastros SET dpp = ?, aceite_versao = ?, aceite_em = ?, ultimo_marco = ?, origem = ? WHERE id = ?')
                ->execute([gr_ymd($dpp), GR_ACEITE_VERSAO, $agora, $vencido['id'] ?? null, $origemTxt, $existe['id']]);
            $cad = array_merge($existe, ['dpp' => gr_ymd($dpp)]);
        } else {
            $cad = ['email' => $email, 'dpp' => gr_ymd($dpp), 'token' => gr_token()];
            $db->prepare('INSERT INTO gr_cadastros (email, dpp, token, criado_em, aceite_versao, aceite_em, ultimo_marco, origem) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$email, $cad['dpp'], $cad['token'], $agora, GR_ACEITE_VERSAO, $agora, $vencido['id'] ?? null, $origemTxt]);
        }
        [$assunto, $html, $texto] = gr_email_calendario($cad);
        if (!gr_enviar($email, $assunto, $html, $texto, $cad['token'])) {
            if (!$existe) {
                $db->prepare('DELETE FROM gr_cadastros WHERE token = ?')->execute([$cad['token']]);
            }
            gr_json(['ok' => false, 'erro' => 'Não conseguimos enviar o e-mail agora. Tente de novo em alguns minutos.'], 502);
        }
        $db->prepare('UPDATE gr_cadastros SET ultimo_envio = ? WHERE token = ?')->execute([$agora, $cad['token']]);
        gr_json(['ok' => true]);
    }

    // ------------------------------------------------------------ confirmar os avisos
    if ($acao === 'confirmar') {
        $t = (string)($_GET['t'] ?? $_POST['t'] ?? '');
        $cad = gr_cadastro_por_token($t);
        if (!$cad) {
            gr_pagina('Cadastro não encontrado', '<p>Este link não vale mais: o cadastro pode ter sido apagado. Para receber de novo, use a calculadora.</p>', 404);
        }
        if ($metodo === 'POST') {
            if (!$cad['confirmado_em']) {
                gr_db()->prepare('UPDATE gr_cadastros SET confirmado_em = ? WHERE id = ?')->execute([gmdate('c'), $cad['id']]);
            }
            gr_pagina('Pronto, avisos confirmados', '<p>Você vai receber um e-mail antes de cada etapa do pré-natal, até a data provável do parto. Todo e-mail traz um link para cancelar.</p>');
        }
        gr_pagina('Receber os avisos da gestação', '<p>Toque no botão para receber um e-mail antes de cada etapa: ultrassom, vacina dTpa, teste da glicose, 3º trimestre e reta final.</p>'
            . '<form method="post" action="?acao=confirmar"><input type="hidden" name="t" value="' . gr_h($t) . '"><button type="submit">Quero os avisos</button></form>');
    }

    // ------------------------------------------------------------ cancelar e apagar
    if ($acao === 'sair') {
        $t = (string)($_GET['t'] ?? $_POST['t'] ?? '');
        if ($metodo === 'POST') {
            gr_db()->prepare('DELETE FROM gr_cadastros WHERE token = ?')->execute([$t]);
            if (($_POST['List-Unsubscribe'] ?? '') === 'One-Click') {
                http_response_code(200);
                exit;
            }
            gr_pagina('Pronto, apagamos os seus dados', '<p>O seu e-mail e a data da gestação foram apagados, e você não recebe mais nada. Se quiser, volte à calculadora quando precisar.</p>');
        }
        if (!gr_cadastro_por_token($t)) {
            gr_pagina('Nada a apagar', '<p>Não há cadastro com este link: os seus dados já foram apagados.</p>');
        }
        gr_pagina('Cancelar e apagar os seus dados', '<p>Ao confirmar, apagamos o seu e-mail e a data da gestação, e você não recebe mais nenhum e-mail.</p>'
            . '<form method="post" action="?acao=sair"><input type="hidden" name="t" value="' . gr_h($t) . '"><button type="submit">Cancelar e apagar</button></form>');
    }

    gr_json(['ok' => false, 'erro' => 'Pedido inválido.'], 400);
} catch (ErroGravidez $erro) {
    error_log('gravidez: ' . $erro->getMessage());
    if ($metodo === 'POST' && $acao === '') {
        gr_json(['ok' => false, 'erro' => 'O cadastro está fora do ar agora. Tente de novo mais tarde.'], 503);
    }
    gr_pagina('Fora do ar', '<p>Não conseguimos atender agora. Tente de novo mais tarde.</p>', 503);
} catch (Throwable $erro) {
    error_log('gravidez: ' . get_class($erro) . ': ' . $erro->getMessage());
    if ($metodo === 'POST' && $acao === '') {
        gr_json(['ok' => false, 'erro' => 'Não conseguimos registrar agora. Tente de novo em alguns minutos.'], 500);
    }
    gr_pagina('Fora do ar', '<p>Não conseguimos atender agora. Tente de novo mais tarde.</p>', 500);
}
