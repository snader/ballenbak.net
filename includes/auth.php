<?php
declare(strict_types=1);

/**
 * Authenticatie en accountbeheer met veilige migratie voor oude Ballenbak.net gebruikers.
 * Ondersteunt:
 * - Moderne password_hash() (bcrypt / argon2id)
 * - Legacy 32-teken MD5 hashes (automatisch geüpgraded bij succesvolle login)
 * - Legacy 4/5-teken plaintext codes (automatisch geüpgraded bij succesvolle login)
 */

function current_user(): ?array
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }

    $uid = (int) ($_SESSION['user_id'] ?? 0);
    if ($uid <= 0) {
        $cached = null;
        return null;
    }

    $stmt = db()->prepare(
        'SELECT ID, nickname, email, zichtbaar, actief, rang, woonplaats, homepage,
                geboortejaar, geslacht, eetvoorkeur, opmerking, totaal, stemmen, tijd, vraag, rechten, nb, ballen
         FROM gebruikers WHERE ID = ? LIMIT 1'
    );
    $stmt->execute([$uid]);
    $user = $stmt->fetch() ?: null;

    if (!$user || (int) $user['actief'] !== 1) {
        unset($_SESSION['user_id']);
        $cached = null;
        return null;
    }

    $cached = $user;
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && ($u['rang'] === 'a');
}

function is_editor(): bool
{
    $u = current_user();
    return $u !== null && in_array($u['rang'], ['a', 'u'], true);
}

/**
 * Controleer een wachtwoord tegen zowel moderne hashes als historische formaten.
 * Retourneert ['ok' => bool, 'needs_rehash' => bool].
 */
function verify_legacy_or_modern_password(string $input, string $stored): array
{
    if ($stored === '' || $input === '') {
        return ['ok' => false, 'needs_rehash' => false];
    }

    // 1. Moderne password_hash (bcrypt $2y$/$2b$/$2a$, argon2)
    if (str_starts_with($stored, '$2') || str_starts_with($stored, '$argon2')) {
        $ok = password_verify($input, $stored);
        return ['ok' => $ok, 'needs_rehash' => $ok && password_needs_rehash($stored, PASSWORD_DEFAULT)];
    }

    // 2. Legacy MD5 (exact 32 hex tekens)
    if (strlen($stored) === 32 && ctype_xdigit($stored)) {
        $ok = hash_equals(strtolower($stored), md5($input));
        return ['ok' => $ok, 'needs_rehash' => $ok];
    }

    // 3. Legacy korte plaintext wachtwoorden/codes uit 2001-2006
    $ok = hash_equals($stored, $input);
    return ['ok' => $ok, 'needs_rehash' => $ok];
}

/**
 * Log gebruiker in op basis van nickname of e-mailadres.
 */
function attempt_login(string $identifier, string $password): array
{
    $identifier = trim($identifier);
    if ($identifier === '' || $password === '') {
        return ['ok' => false, 'error' => 'Vul zowel je nickname (of e-mail) als wachtwoord in.'];
    }

    $stmt = db()->prepare(
        'SELECT ID, nickname, wachtwoord, email, actief, rang, tijd, ballen, laatste_ballen_toekenning
         FROM gebruikers
         WHERE nickname = ? OR email = ?
         ORDER BY actief DESC, ID ASC
         LIMIT 1'
    );
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();

    if (!$user) {
        return ['ok' => false, 'error' => 'Onbekende bal of onjuist wachtwoord.'];
    }

    $check = verify_legacy_or_modern_password($password, (string) $user['wachtwoord']);
    if (!$check['ok']) {
        return ['ok' => false, 'error' => 'Onbekende bal of onjuist wachtwoord.'];
    }

    $now = time();
    $previousLogin = (int) $user['tijd'];
    $ballen = (int) ($user['ballen'] ?? 0);

    // Bij een langdurige afwezigheid wordt een gebruiker met meer dan 10 balletjes gehalveerd.
    if ($ballen > 10 && $previousLogin > 0 && $now - $previousLogin > 7 * 86400) {
        $ballen = (int) ceil($ballen / 2);
    }

    // Maximaal eenmaal per 24 uur; alleen als de vorige login minder dan 48 uur geleden was.
    $lastAward = (int) ($user['laatste_ballen_toekenning'] ?? 0);
    if ($previousLogin > 0
        && $now - $previousLogin <= 48 * 86400
        && ($lastAward === 0 || $now - $lastAward >= 86400)) {
        $ballen++;
    }

    // Upgrade wachtwoord direct naar bcrypt/argon2 indien het een legacy formaat was
    if ($check['needs_rehash']) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $upd = db()->prepare('UPDATE gebruikers SET wachtwoord = ?, tijd = ?, ballen = ?, laatste_ballen_toekenning = ? WHERE ID = ?');
        $awardAt = ($previousLogin > 0 && $now - $previousLogin <= 48 * 86400
            && ($lastAward === 0 || $now - $lastAward >= 86400)) ? $now : $lastAward;
        $upd->execute([$newHash, $now, $ballen, $awardAt, (int) $user['ID']]);
    } else {
        $upd = db()->prepare('UPDATE gebruikers SET tijd = ?, ballen = ?, laatste_ballen_toekenning = ? WHERE ID = ?');
        $awardAt = ($previousLogin > 0 && $now - $previousLogin <= 48 * 86400
            && ($lastAward === 0 || $now - $lastAward >= 86400)) ? $now : $lastAward;
        $upd->execute([$now, $ballen, $awardAt, (int) $user['ID']]);
    }

    // Oude accounts met actief=0 mogen direct opnieuw actief worden na een geldige wachtwoordcheck
    $wasInactive = ((int) $user['actief'] !== 1);
    if ($wasInactive) {
        $act = db()->prepare('UPDATE gebruikers SET actief = 1, checkcode = NULL WHERE ID = ?');
        $act->execute([(int) $user['ID']]);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['ID'];

    return [
        'ok' => true,
        'reactivated' => $wasInactive,
        'upgraded_hash' => $check['needs_rehash'],
        'nickname' => $user['nickname'],
    ];
}

function logout_user(): void
{
    unset($_SESSION['user_id']);
    session_regenerate_id(true);
}

/**
 * Controleer of `gebruikers.wachtwoord` al groot genoeg is voor password_hash().
 */
function password_column_ready(): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    try {
        $stmt = db()->query("SHOW COLUMNS FROM gebruikers LIKE 'wachtwoord'");
        $col = $stmt->fetch();
        if ($col && preg_match('/varchar\((\d+)\)/i', (string) $col['Type'], $m)) {
            $ready = ((int) $m[1] >= 60);
            return $ready;
        }
    } catch (Throwable) {
    }
    $ready = false;
    return false;
}

/**
 * Registreer een nieuwe gebruiker ("bal").
 */
function register_user(array $data): array
{
    $nickname = trim((string) ($data['nickname'] ?? ''));
    $email = trim((string) ($data['email'] ?? ''));
    $password = (string) ($data['password'] ?? '');
    $password2 = (string) ($data['password_confirm'] ?? '');
    $woonplaats = trim((string) ($data['woonplaats'] ?? ''));
    $vraag = trim((string) ($data['vraag'] ?? ''));
    $antwoord = trim((string) ($data['antwoord'] ?? ''));
    $nb = ($data['nb'] ?? 'n') === 'y' ? 'y' : 'n';

    if (mb_strlen($nickname, 'UTF-8') < 2 || mb_strlen($nickname, 'UTF-8') > 30) {
        return ['ok' => false, 'error' => 'Nickname moet tussen 2 en 30 tekens lang zijn.'];
    }
    if (!preg_match('/^[a-zA-Z0-9._\-\s]+$/u', $nickname)) {
        return ['ok' => false, 'error' => 'Gebruik alleen letters, cijfers, spaties, punt, liggend streepje of streepje.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Vul een geldig e-mailadres in.'];
    }
    if (strlen($password) < 8) {
        return ['ok' => false, 'error' => 'Kies een wachtwoord van minimaal 8 tekens.'];
    }
    if ($password !== $password2) {
        return ['ok' => false, 'error' => 'De twee wachtwoorden komen niet overeen.'];
    }

    $chk = db()->prepare('SELECT ID FROM gebruikers WHERE nickname = ? LIMIT 1');
    $chk->execute([$nickname]);
    if ($chk->fetch()) {
        return ['ok' => false, 'error' => 'Deze nickname is al bezet door een andere bal!'];
    }

    if (!password_column_ready()) {
        return ['ok' => false, 'error' => 'Database-upgrade (sql/upgrade_modern.sql) is nog niet uitgevoerd.'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $antwoordHash = $antwoord !== '' ? password_hash(mb_strtolower($antwoord, 'UTF-8'), PASSWORD_DEFAULT) : '';

    $stmt = db()->prepare(
        'INSERT INTO gebruikers
         (nickname, wachtwoord, email, zichtbaar, actief, ip, rang, woonplaats, homepage,
          geboortejaar, geslacht, opmerking, checkcode, totaal, stemmen, tijd, vraag, antwoord, rechten, nb, ballen, laatste_ballen_toekenning)
         VALUES (?, ?, ?, \'y\', 1, ?, \'\', ?, \'\', \'\', \'\', \'\', NULL, 0, 0, ?, ?, ?, \'000000\', ?, 1, ?)'
    );
    $stmt->execute([
        $nickname,
        $hash,
        $email,
        client_ip(),
        mb_substr($woonplaats, 0, 50, 'UTF-8'),
        time(),
        mb_substr($vraag, 0, 150, 'UTF-8'),
        $antwoordHash,
        $nb,
        time(),
    ]);

    $newId = (int) db()->lastInsertId();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $newId;

    return ['ok' => true, 'user_id' => $newId, 'nickname' => $nickname];
}

/**
 * Zoek een oud account op om te heractiveren (geeft alleen publieke/niet-gevoelige statusvelden terug).
 */
function find_user_for_activation(string $identifier): ?array
{
    $identifier = trim($identifier);
    if ($identifier === '') {
        return null;
    }
    $stmt = db()->prepare(
        'SELECT ID, nickname, email, actief, vraag, antwoord, checkcode
         FROM gebruikers
         WHERE nickname = ? OR email = ?
         ORDER BY ID ASC
         LIMIT 1'
    );
    $stmt->execute([$identifier, $identifier]);
    return $stmt->fetch() ?: null;
}

/**
 * Verifieer antwoord op de oude beveiligingsvraag (of e-mail + checkcode) en activeer account met nieuw wachtwoord.
 */
function verify_security_answer(string $input, string $stored): bool
{
    $inputNorm = mb_strtolower(trim($input), 'UTF-8');
    $stored = trim($stored);
    if ($inputNorm === '' || $stored === '') {
        return false;
    }
    if (str_starts_with($stored, '$2') || str_starts_with($stored, '$argon2')) {
        return password_verify($inputNorm, $stored);
    }
    return hash_equals(mb_strtolower($stored, 'UTF-8'), $inputNorm);
}

function reactivate_account_with_new_password(int $userId, string $newPassword): array
{
    if (strlen($newPassword) < 8) {
        return ['ok' => false, 'error' => 'Kies een nieuw wachtwoord van minimaal 8 tekens.'];
    }
    if (!password_column_ready()) {
        return ['ok' => false, 'error' => 'Database-upgrade (sql/upgrade_modern.sql) is nog niet uitgevoerd.'];
    }
    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = db()->prepare(
        'UPDATE gebruikers SET wachtwoord = ?, actief = 1, checkcode = NULL, tijd = ? WHERE ID = ?'
    );
    $stmt->execute([$hash, time(), $userId]);
    return ['ok' => true];
}
