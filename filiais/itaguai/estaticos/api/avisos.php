<?php
declare(strict_types=1);

/*
 * Avisos do calendário da gestação. Roda uma vez por dia pelo cron da Hostinger (só na linha de comando):
 *   php /home/<conta>/domains/cruzvermelhaitaguai.org/public_html/api/avisos.php
 *
 * 1. Para cada cadastro confirmado, manda o aviso da etapa que chegou (um por dia, no máximo; etapas que
 *    já tinham passado no dia do cadastro não são mandadas).
 * 2. Apaga cadastros 30 dias depois da data provável do parto e cadastros não confirmados em 30 dias.
 * 3. Apaga as tentativas (IP em hash) com mais de 24 horas.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/lib/gravidez.php';

$db = gr_db();
$hoje = gr_hoje();
$enviados = $falhas = 0;

$q = $db->query('SELECT * FROM gr_cadastros WHERE confirmado_em IS NOT NULL');
foreach ($q->fetchAll() as $cad) {
    $ig = $hoje - (gr_dia($cad['dpp']) - 280);
    $m = gr_marco_vencido($ig);
    if (!$m || gr_ordem($m['id']) <= gr_ordem($cad['ultimo_marco'])) {
        continue;
    }
    [$assunto, $html, $texto] = gr_email_marco($cad, $m);
    if (gr_enviar($cad['email'], $assunto, $html, $texto, $cad['token'])) {
        $db->prepare('UPDATE gr_cadastros SET ultimo_marco = ?, ultimo_envio = ? WHERE id = ?')->execute([$m['id'], gmdate('c'), $cad['id']]);
        $enviados++;
    } else {
        $falhas++;
    }
}

$apagados = $db->prepare('DELETE FROM gr_cadastros WHERE dpp < ?');
$apagados->execute([gr_ymd($hoje - 30)]);
$naoConfirmados = $db->prepare('DELETE FROM gr_cadastros WHERE confirmado_em IS NULL AND criado_em < ?');
$naoConfirmados->execute([gmdate('c', time() - 30 * 86400)]);
$db->prepare('DELETE FROM gr_tentativas WHERE quando < ?')->execute([time() - 86400]);

printf("%s avisos enviados: %d, falhas: %d, apagados depois do parto: %d, não confirmados apagados: %d\n",
    gmdate('c'), $enviados, $falhas, $apagados->rowCount(), $naoConfirmados->rowCount());
exit($falhas > 0 ? 1 : 0);
