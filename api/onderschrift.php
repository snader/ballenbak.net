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
    redirect(url('onderschriften.php'));
}

$fotoId = (int) ($_POST['foto_id'] ?? 0);
$tekst = (string) ($_POST['reactie'] ?? '');
$user = current_user();
$authorName = $user !== null ? (string) $user['nickname'] : trim((string) ($_POST['naam'] ?? 'Anoniem'));
$email = $user !== null ? (string) $user['email'] : '';

$result = add_onderschrift($fotoId, $tekst, $authorName, $email);

if (is_ajax()) {
    if (!$result['ok']) {
        json_response($result, 422);
    }
    $o = $result['onderschrift'];
    json_response([
        'ok' => true,
        'html' => render_onderschrift_item($o, true),
        'message' => 'Onderschrift geplaatst!',
    ]);
}

flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Onderschrift geplaatst!' : ($result['error'] ?? 'Mislukt.'));
redirect(url('onderschriften.php', ['id' => $fotoId]));
