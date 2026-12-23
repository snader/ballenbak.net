<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Alleen POST toegestaan.'], 405);
}

if (!is_admin()) {
    if (is_ajax()) {
        json_response(['ok' => false, 'error' => 'Alleen admins mogen reacties verwijderen.'], 403);
    }
    flash('error', 'Alleen admins mogen reacties verwijderen.');
    redirect($_SERVER['HTTP_REFERER'] ?? url('index.php'));
}

if (!verify_csrf()) {
    if (is_ajax()) {
        json_response(['ok' => false, 'error' => 'Ongeldige sessie-token. Vernieuw de pagina.'], 403);
    }
    flash('error', 'Ongeldige sessie-token.');
    redirect($_SERVER['HTTP_REFERER'] ?? url('index.php'));
}

$id = (int) ($_POST['id'] ?? 0);
$source = (string) ($_POST['bron'] ?? 'reacties');
$result = delete_reaction($id, $source);

if (is_ajax()) {
    json_response($result, $result['ok'] ? 200 : 422);
}

flash($result['ok'] ? 'success' : 'error', $result['ok'] ? $result['message'] : ($result['error'] ?? 'Verwijderen mislukt.'));
if (!empty($result['onderdeel']) && !empty($result['onderdeelID'])) {
    redirect(reaction_target_url((string) $result['onderdeel'], (int) $result['onderdeelID']) . '#reacties');
}
redirect($_SERVER['HTTP_REFERER'] ?? url('index.php'));
