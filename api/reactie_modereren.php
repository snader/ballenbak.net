<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Alleen POST toegestaan.'], 405);
}
if (!verify_csrf()) {
    json_response(['ok' => false, 'error' => 'Ongeldige sessie-token. Vernieuw de pagina.'], 403);
}

$user = current_user();
if ($user === null) {
    json_response(['ok' => false, 'error' => 'Je moet ingelogd zijn.'], 401);
}
$canModerate = $user['rang'] === 'a' || (int) ($user['ballen'] ?? 0) >= 25;
if (!$canModerate) {
    json_response(['ok' => false, 'error' => 'Je hebt onvoldoende balletjes om te modereren.'], 403);
}

$source = (string) ($_POST['bron'] ?? 'reacties');
if (!in_array($source, ['reacties', 'archief_reacties'], true)) {
    json_response(['ok' => false, 'error' => 'Ongeldige reactietabel.'], 422);
}
$id = (int) ($_POST['id'] ?? 0);
$points = (int) ($_POST['punten'] ?? 99);
if ($id <= 0 || !in_array($points, [-2, -1, 0, 1, 2], true)) {
    json_response(['ok' => false, 'error' => 'Ongeldige moderatie.'], 422);
}

$pdo = db();
$table = $source;
$stmt = $pdo->prepare("SELECT ballen, schrijverID FROM {$table} WHERE ID = ? LIMIT 1");
$stmt->execute([$id]);
$reaction = $stmt->fetch();
if (!$reaction) {
    json_response(['ok' => false, 'error' => 'Reactie niet gevonden.'], 404);
}
$authorId = isset($reaction['schrijverID']) && $reaction['schrijverID'] !== null ? (int) $reaction['schrijverID'] : 0;

$stmt = $pdo->prepare(
    'SELECT punten FROM reactie_moderaties WHERE bron = ? AND reactieID = ? AND moderatorID = ? LIMIT 1'
);
$stmt->execute([$source, $id, (int) $user['ID']]);
$oldRow = $stmt->fetchColumn();
$oldPoints = $oldRow === false ? null : (int) $oldRow;

$pdo->beginTransaction();
try {
    if ($oldPoints === null) {
        $insert = $pdo->prepare(
            'INSERT INTO reactie_moderaties (bron, reactieID, moderatorID, punten, gewijzigd_op) VALUES (?, ?, ?, ?, ?)'
        );
        $insert->execute([$source, $id, (int) $user['ID'], $points, time()]);
    } else {
        $update = $pdo->prepare(
            'UPDATE reactie_moderaties SET punten = ?, gewijzigd_op = ? WHERE bron = ? AND reactieID = ? AND moderatorID = ?'
        );
        $update->execute([$points, time(), $source, $id, (int) $user['ID']]);
    }
    $delta = $points - ($oldPoints ?? 0);
    $updateScore = $pdo->prepare("UPDATE {$table} SET ballen = COALESCE(ballen, 1) + ? WHERE ID = ?");
    $updateScore->execute([$delta, $id]);
    if ($delta !== 0 && $authorId > 0) {
        $updateAuthorBalls = $pdo->prepare('UPDATE gebruikers SET ballen = COALESCE(ballen, 1) + ? WHERE ID = ?');
        $updateAuthorBalls->execute([$delta, $authorId]);
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_response(['ok' => false, 'error' => 'Moderatie kon niet worden opgeslagen.'], 500);
}

$stmt = $pdo->prepare("SELECT ballen FROM {$table} WHERE ID = ? LIMIT 1");
$stmt->execute([$id]);
json_response(['ok' => true, 'score' => (int) $stmt->fetchColumn(), 'punten' => $points]);
