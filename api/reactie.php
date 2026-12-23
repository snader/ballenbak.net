<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Alleen POST toegestaan.'], 405);
}

if (is_ip_blocked(client_ip())) {
    if (is_ajax()) {
        json_response(['ok' => false, 'error' => 'Je IP-adres is geblokkeerd.'], 403);
    }
    flash('error', 'Je IP-adres is geblokkeerd.');
    redirect(url('index.php'));
}

if (!verify_csrf()) {
    if (is_ajax()) {
        json_response(['ok' => false, 'error' => 'Ongeldige sessie-token. Vernieuw de pagina.'], 403);
    }
    flash('error', 'Ongeldige sessie-token.');
    redirect($_SERVER['HTTP_REFERER'] ?? url('index.php'));
}

$onderdeel = (string) ($_POST['onderdeel'] ?? 'n');
$onderdeelId = (int) ($_POST['onderdeelID'] ?? 0);
$body = (string) ($_POST['reactie'] ?? '');

$user = current_user();
$allowGuest = (bool) app_config('app.allow_guest_reactions', false);

if ($user === null && !$allowGuest) {
    $msg = 'Je moet ingelogd zijn als actieve bal om te reageren.';
    if (is_ajax()) {
        json_response(['ok' => false, 'error' => $msg], 401);
    }
    flash('error', $msg);
    redirect(url('login.php'));
}

$authorName = $user !== null ? (string) $user['nickname'] : trim((string) ($_POST['naam'] ?? 'Anoniem'));
$authorId = $user !== null ? (int) $user['ID'] : null;
$email = $user !== null ? (string) $user['email'] : '';

$result = add_reaction($onderdeel, $onderdeelId, $body, $authorName, $authorId, $email);

if (is_ajax()) {
    if (!$result['ok']) {
        json_response($result, 422);
    }
    $reaction = $result['reaction'];
    $reaction['user_rang'] = $user['rang'] ?? '';
    $reaction['bron_tabel'] = 'reacties';
    json_response([
        'ok' => true,
        'html' => render_single_reaction($reaction, true),
        'message' => 'Je reactie is geponeerd!',
    ]);
}

if ($result['ok']) {
    flash('success', 'Je reactie is geponeerd!');
} else {
    flash('error', $result['error'] ?? 'Reactie plaatsen mislukt.');
}
redirect(reaction_target_url($onderdeel, $onderdeelId) . '#reacties');
