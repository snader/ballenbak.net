<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Alleen POST toegestaan.'], 405);
}

if (!verify_csrf()) {
    if (is_ajax()) {
        json_response(['ok' => false, 'error' => 'Ongeldige sessie-token. Vernieuw de pagina.'], 403);
    }
    flash('error', 'Ongeldige sessie-token.');
    redirect(url('index.php'));
}

$pollId = (int) ($_POST['poll_id'] ?? 0);
$choice = (int) ($_POST['choice'] ?? 0);
$result = vote_poll($pollId, $choice);

if (is_ajax()) {
    if (!$result['ok']) {
        json_response($result, 422);
    }
    json_response([
        'ok' => true,
        'html' => render_poll_widget($result['poll']),
        'message' => 'Je stem is opgeslagen!',
    ]);
}

flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Je stem is opgeslagen!' : ($result['error'] ?? 'Stemmen mislukt.'));
redirect($_SERVER['HTTP_REFERER'] ?? url('index.php'));
