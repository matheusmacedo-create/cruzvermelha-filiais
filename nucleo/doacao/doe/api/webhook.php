<?php
declare(strict_types=1);

/*
 * postback_url das doações: a Únicopag avisa aqui cada mudança da venda (criada, paga, estornada…).
 * O aviso só serve de gatilho: a venda é reconsultada em GET /transactions/{hash}, e é a resposta da API
 * que decide. Precisa responder em menos de 10 segundos.
 */

require __DIR__ . '/lib/doacao.php';

header('Content-Type: application/json; charset=utf-8');
try {
    $e = json_decode(file_get_contents('php://input', false, null, 0, 65536) ?: '', true);
    $hash = is_array($e) ? (string)($e['hash'] ?? $e['id'] ?? ($e['data']['hash'] ?? '')) : '';
    if ($hash !== '' && preg_match('/^[A-Za-z0-9_-]{4,64}$/', $hash)) {
        $q = dc_db()->prepare('SELECT * FROM dc_doacoes WHERE unicopag_hash = ?');
        $q->execute([$hash]);
        $d = $q->fetch();
        if ($d) {
            dc_sincronizar($d, true);
        }
    }
    echo '{"ok":true}';
} catch (Throwable $erro) {
    error_log('doacao webhook: ' . get_class($erro) . ': ' . $erro->getMessage());
    http_response_code(500);
    echo '{"ok":false}';
}
