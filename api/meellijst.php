<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Alleen POST toegestaan.'], 405);
}

if (!verify_csrf()) {
    if (is_ajax()) {
        json_response(['ok' => false, 'error' => 'Ongeldige sessie-token.'], 403);
    }
    flash('error', 'Ongeldige sessie-token.');
    redirect(url('index.php'));
}

$email = (string) ($_POST['email'] ?? '');
$result = subscribe_meellijst($email);

if (is_ajax()) {
    json_response($result, $result['ok'] ? 200 : 422);
}

flash($result['ok'] ? 'success' : 'error', $result['ok'] ? $result['message'] : $result['error']);
redirect($_SERVER['HTTP_REFERER'] ?? url('index.php'));
