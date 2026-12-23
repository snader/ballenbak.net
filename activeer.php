<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

/**
 * Heractivatie / wachtwoordherstel voor historische Ballenbak.net gebruikers (107 slapende accounts).
 * Verificatie via:
 *   1) Geregistreerd e-mailadres + oude beveiligingsvraag/antwoord (indien aanwezig), OF
 *   2) Geregistreerd e-mailadres + checkcode (indien aanwezig).
 */

$step = 'lookup';
$error = null;
$foundUser = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Ongeldige sessie-token. Probeer het opnieuw.';
    } else {
        $action = (string) ($_POST['action'] ?? 'lookup');

        if ($action === 'lookup') {
            $identifier = trim((string) ($_POST['identifier'] ?? ''));
            $foundUser = find_user_for_activation($identifier);
            if (!$foundUser) {
                $error = 'Geen bal gevonden met die nickname of dat e-mailadres.';
            } else {
                $step = 'verify';
            }
        } elseif ($action === 'activate') {
            $userId = (int) ($_POST['user_id'] ?? 0);
            $emailCheck = strtolower(trim((string) ($_POST['email_confirm'] ?? '')));
            $answer = (string) ($_POST['antwoord'] ?? '');
            $checkcode = trim((string) ($_POST['checkcode'] ?? ''));
            $newPw = (string) ($_POST['new_password'] ?? '');
            $newPw2 = (string) ($_POST['new_password_confirm'] ?? '');

            $stmt = db()->prepare('SELECT ID, nickname, email, vraag, antwoord, checkcode FROM gebruikers WHERE ID = ? LIMIT 1');
            $stmt->execute([$userId]);
            $foundUser = $stmt->fetch() ?: null;

            if (!$foundUser) {
                $error = 'Account niet gevonden.';
            } else {
                $step = 'verify';
                $emailMatches = ($emailCheck !== '' && hash_equals(strtolower(trim((string) $foundUser['email'])), $emailCheck));
                $hasQuestion = (trim((string) $foundUser['vraag']) !== '' && trim((string) $foundUser['antwoord']) !== '');
                $hasCheckcode = (trim((string) $foundUser['checkcode']) !== '');

                $verified = false;
                if ($emailMatches && $hasQuestion && verify_security_answer($answer, (string) $foundUser['antwoord'])) {
                    $verified = true;
                } elseif ($emailMatches && $hasCheckcode && $checkcode !== '' && hash_equals((string) $foundUser['checkcode'], $checkcode)) {
                    $verified = true;
                }

                if (!$verified) {
                    if (!$hasQuestion && !$hasCheckcode) {
                        $error = 'Dit historische account heeft geen beveiligingsvraag of checkcode. Een admin kan het handmatig resetten zodra het CMS live is, of log in als je je oude wachtwoord nog weet.';
                    } else {
                        $error = 'De opgegeven e-mail en het antwoord/checkcode komen niet overeen.';
                    }
                } elseif ($newPw !== $newPw2) {
                    $error = 'De twee nieuwe wachtwoorden komen niet overeen.';
                } else {
                    $res = reactivate_account_with_new_password($userId, $newPw);
                    if ($res['ok']) {
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = $userId;
                        flash('success', 'Hoera! Account "' . $foundUser['nickname'] . '" is opnieuw geactiveerd met een modern wachtwoord.');
                        redirect(url('profiel.php'));
                    }
                    $error = $res['error'] ?? 'Activeren mislukt.';
                }
            }
        }
    }
}

render_page_start('Oud account activeren', 'home');
?>

<section class="bb-block">
    <?= render_section_header('Oud Ballenbak-account opnieuw activeren') ?>

    <p class="bb-muted" style="font-size:13px;margin-top:0;">
        Alle 109 originele Ballenbak-accounts uit 2001–2008 zitten nog in de database!
        Weet je je oude wachtwoord nog? Dan kun je direct <a href="<?= e(url('login.php')) ?>">inloggen</a>.
        Zo niet, vul hieronder je nickname in om te verifiëren met je oude e-mailadres en beveiligingsvraag.
    </p>

    <?php if ($error): ?>
        <div class="bb-alert bb-alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($step === 'lookup' || !$foundUser): ?>
        <form method="post" action="<?= e(url('activeer.php')) ?>" class="bb-form" style="max-width:440px;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="lookup">
            <div class="bb-form-row">
                <label for="act-id">Jouw oude nickname (of e-mailadres)</label>
                <input id="act-id" type="text" name="identifier" required placeholder="Bijv. snader">
            </div>
            <div class="bb-form-actions">
                <button type="submit" class="bb-btn bb-btn-primary">Account opzoeken</button>
            </div>
        </form>
    <?php else: ?>
        <?php
        $hasQuestion = (trim((string) $foundUser['vraag']) !== '' && trim((string) $foundUser['antwoord']) !== '');
        $hasCheckcode = (trim((string) $foundUser['checkcode']) !== '');
        ?>
        <div class="bb-profile-card">
            <strong>Gevonden bal:</strong> <?= e($foundUser['nickname']) ?>
            <?php if ((int) ($foundUser['actief'] ?? 0) === 1): ?>
                <span class="bb-badge bb-badge-active">al actief</span>
            <?php else: ?>
                <span class="bb-badge bb-badge-inactive">slapend</span>
            <?php endif; ?>
        </div>

        <?php if ($hasQuestion || $hasCheckcode): ?>
            <form method="post" action="<?= e(url('activeer.php')) ?>" class="bb-form" style="max-width:500px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="activate">
                <input type="hidden" name="user_id" value="<?= (int) $foundUser['ID'] ?>">

                <div class="bb-form-row">
                    <label for="act-email">Bevestig je geregistreerde e-mailadres *</label>
                    <input id="act-email" type="email" name="email_confirm" required placeholder="naam@voorbeeld.nl">
                </div>

                <?php if ($hasQuestion): ?>
                    <div class="bb-form-row">
                        <label for="act-ans">Beveiligingsvraag: <em><?= e($foundUser['vraag']) ?></em> *</label>
                        <input id="act-ans" type="text" name="antwoord" required placeholder="Jouw antwoord">
                    </div>
                <?php endif; ?>

                <?php if ($hasCheckcode && !$hasQuestion): ?>
                    <div class="bb-form-row">
                        <label for="act-cc">Oude activatie-/checkcode *</label>
                        <input id="act-cc" type="text" name="checkcode" required>
                    </div>
                <?php endif; ?>

                <div class="bb-form-grid">
                    <div class="bb-form-row">
                        <label for="act-pw">Nieuw wachtwoord (min. 8 tekens) *</label>
                        <input id="act-pw" type="password" name="new_password" minlength="8" required autocomplete="new-password">
                    </div>
                    <div class="bb-form-row">
                        <label for="act-pw2">Herhaal nieuw wachtwoord *</label>
                        <input id="act-pw2" type="password" name="new_password_confirm" minlength="8" required autocomplete="new-password">
                    </div>
                </div>

                <div class="bb-form-actions">
                    <button type="submit" class="bb-btn bb-btn-primary">Activeer account!</button>
                    <a href="<?= e(url('activeer.php')) ?>">Andere bal zoeken</a>
                </div>
            </form>
        <?php else: ?>
            <div class="bb-alert bb-alert-info">
                Dit historische account heeft geen beveiligingsvraag of checkcode opgeslagen.
                Weet je je oude wachtwoord nog? Probeer dan <a href="<?= e(url('login.php')) ?>">direct in te loggen</a>.
                Zodra het CMS gebouwd wordt, komt daar een beheeroptie om accounts handmatig te resetten (of stuur een resetmail via SMTP).
            </div>
            <p><a class="bb-btn bb-btn-sm" href="<?= e(url('activeer.php')) ?>">« Terug</a></p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php render_page_end(); ?>
