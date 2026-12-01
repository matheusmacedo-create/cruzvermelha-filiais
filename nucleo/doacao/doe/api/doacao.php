<?php
declare(strict_types=1);

/*
 * Doação online por PIX.
 *   GET  ?acao=info     {ok, ativa, minimo, maximo}: a página só mostra o formulário com ativa = true
 *   POST {acao:"criar", valor_centavos, nome, email, cpf, telefone, aceite:true, site:"", origem:{…}}
 *        cria o PIX na Únicopag e devolve o código (QR e copia e cola) e o token da doação
 *   GET  ?t=<token>     situação da doação; enquanto pendente, reconsulta a Únicopag (no máximo a cada 8 s)
 */

require __DIR__ . '/lib/doacao.php';

function dc_json(array $dados, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
try {
    if ($metodo === 'GET' && ($_GET['acao'] ?? '') === 'info') {
        $f = dc_filial();
        dc_json(['ok' => true, 'ativa' => dc_ativa(), 'minimo' => (int)$f['minimo'], 'maximo' => (int)$f['maximo']]);
    }
    if ($metodo === 'GET' && isset($_GET['t'])) {
        $d = dc_por_token((string)$_GET['t']);
        if (!$d) {
            dc_json(['ok' => false, 'erro' => 'Doação não encontrada.'], 404);
        }
        dc_json(dc_publica(dc_sincronizar($d)));
    }
    if ($metodo === 'POST') {
        $origem = $_SERVER['HTTP_ORIGIN'] ?? '';
        $permitidas = [rtrim(dc_filial()['site'], '/'), rtrim((string)(dc_config()['origem_teste'] ?? ''), '/')];
        if ($origem !== '' && !in_array(rtrim($origem, '/'), $permitidas, true)) {
            dc_json(['ok' => false, 'erro' => 'Origem não permitida.'], 403);
        }
        $e = json_decode(file_get_contents('php://input', false, null, 0, 8192) ?: '', true);
        if (!is_array($e) || ($e['acao'] ?? '') !== 'criar') {
            dc_json(['ok' => false, 'erro' => 'Pedido inválido.'], 400);
        }
        // Campo armadilha: escondido na página; robô que preenche o formulário inteiro cai aqui.
        if (trim((string)($e['site'] ?? '')) !== '') {
            dc_json(['ok' => false, 'erro' => 'Não foi possível processar a doação. Tente novamente.'], 422);
        }
        dc_json(dc_publica(dc_criar($e)));
    }
    dc_json(['ok' => false, 'erro' => 'Pedido inválido.'], 400);
} catch (ErroDoacao $erro) {
    if ($erro->status >= 500) {
        error_log('doacao: ' . $erro->getMessage());
    }
    $mensagem = $erro->status === 503 && strpos($erro->getMessage(), 'configuração') !== false
        ? 'A doação online está fora do ar agora. Fale com a filial pelo WhatsApp.' : $erro->getMessage();
    dc_json(['ok' => false, 'erro' => $mensagem], $erro->status);
} catch (Throwable $erro) {
    error_log('doacao: ' . get_class($erro) . ': ' . $erro->getMessage());
    dc_json(['ok' => false, 'erro' => 'Não conseguimos processar agora. Tente de novo em alguns minutos.'], 500);
}
