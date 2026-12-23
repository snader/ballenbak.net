<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (isset($_GET['logout'])) {
    logout_user();
    flash('info', 'Je bent uitgelogd. Tot de volgende ponatie!');
    redirect(url('index.php'));
}

$next = (string) ($_POST['next'] ?? $_GET['next'] ?? url('index.php'));
// Voorkom open redirects
if (!str_starts_with($next, '/') || str_starts_with($next, '//')) {
    $next = url('index.php');
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Ongeldige sessie-token. Probeer het opnieuw.';
    } else {
        $result = attempt_login((string) ($_POST['identifier'] ?? ''), (string) ($_POST['password'] ?? ''));
        if ($result['ok']) {
            $msg = 'Welkom terug, ' . $result['nickname'] . '!';
            if (!empty($result['reactivated'])) {
                $msg .= ' Je oude account is weer actief gezet.';
            }
            if (!empty($result['upgraded_hash'])) {
                $msg .= ' Je wachtwoord is direct gemoderniseerd.';
            }
            flash('success', $msg);
            redirect($next);
        }
        $error = $result['error'] ?? 'Inloggen mislukt.';
    }
}

render_page_start('Inloggen', 'home');
?>

<section class="bb-block">
    <?= render_section_header('Inloggen bij Ballenbak.net') ?>

    <?php if ($error): ?>
        <div class="bb-alert bb-alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('login.php')) ?>" class="bb-form" style="max-width:420px;">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="bb-form-row">
            <label for="l-id">Nickname of e-mailadres</label>
            <input id="l-id" type="text" name="identifier" required autocomplete="username" autofocus>
        </div>
        <div class="bb-form-row">
            <label for="l-pw">Wachtwoord</label>
            <input id="l-pw" type="password" name="password" required autocomplete="current-password">
        </div>
        <div class="bb-form-actions">
            <button type="submit" class="bb-btn bb-btn-primary">Inloggen</button>
        </div>
    </form>

    <div class="bb-reply-box" style="margin-top:20px;">
        <h3 class="bb-reply-title">Oud account uit 2001–2007?</h3>
        <p style="margin:0 0 8px 0;font-size:13px;">
            Weet je je oude wachtwoord nog? Log dan gewoon hierboven in — je account wordt automatisch weer actief gezet en je wachtwoord wordt veilig geüpgraded naar bcrypt.
            Weet je je wachtwoord niet meer? Gebruik dan de heractivatiepagina.
        </p>
        <p style="margin:0;">
            <a class="bb-btn bb-btn-sm" href="<?= e(url('activeer.php')) ?>">Oud account heractiveren</a>
            <a class="bb-btn bb-btn-sm" href="<?= e(url('register.php')) ?>">Nieuwe bal aanmaken</a>
        </p>
    </div>
</section>

<?php render_page_end(); ?>
