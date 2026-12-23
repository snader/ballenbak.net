<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Alleen POST toegestaan.'], 405);
}

if (!is_admin()) {
    if (is_ajax()) {
        json_response(['ok' => false, 'error' => 'Alleen admins mogen onderschriften verwijderen.'], 403);
    }
    flash('error', 'Alleen admins mogen onderschriften verwijderen.');
    redirect($_SERVER['HTTP_REFERER'] ?? url('onderschriften.php'));
}

if (!verify_csrf()) {
    if (is_ajax()) {
        json_response(['ok' => false, 'error' => 'Ongeldige sessie-token. Vernieuw de pagina.'], 403);
    }
    flash('error', 'Ongeldige sessie-token.');
    redirect($_SERVER['HTTP_REFERER'] ?? url('onderschriften.php'));
}

$id = (int) ($_POST['id'] ?? 0);
$result = delete_onderschrift($id);

if (is_ajax()) {
    json_response($result, $result['ok'] ? 200 : 422);
}

flash($result['ok'] ? 'success' : 'error', $result['ok'] ? $result['message'] : ($result['error'] ?? 'Verwijderen mislukt.'));
if (!empty($result['foto_id'])) {
    redirect(url('onderschriften.php', ['id' => (int) $result['foto_id']]));
}
redirect($_SERVER['HTTP_REFERER'] ?? url('onderschriften.php'));
