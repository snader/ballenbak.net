<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(url('profiel.php'));
}

$error = null;
$old = [
    'nickname' => trim((string) ($_POST['nickname'] ?? '')),
    'email' => trim((string) ($_POST['email'] ?? '')),
    'woonplaats' => trim((string) ($_POST['woonplaats'] ?? '')),
    'vraag' => trim((string) ($_POST['vraag'] ?? '')),
    'nb' => ($_POST['nb'] ?? 'n') === 'y' ? 'y' : 'n',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Ongeldige sessie-token. Probeer het opnieuw.';
    } else {
        $res = register_user($_POST);
        if ($res['ok']) {
            flash('success', 'Welkom in de Ballenbak, ' . $res['nickname'] . '! Je account is direct actief.');
            redirect(url('profiel.php'));
        }
        $error = $res['error'] ?? 'Registreren mislukt.';
    }
}

$intro = get_tekst('registeren');
render_page_start('Registreren', 'home');
?>

<section class="bb-block">
    <?= render_section_header('Registreren als nieuwe bal') ?>

    <?php if ($intro && !empty($intro['tekst'])): ?>
        <p class="bb-muted" style="font-size:12.5px;margin-top:0;"><?= format_bbcode($intro['tekst']) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="bb-alert bb-alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('register.php')) ?>" class="bb-form" style="max-width:540px;">
        <?= csrf_field() ?>
        <div class="bb-form-grid">
            <div class="bb-form-row">
                <label for="reg-nick">Nickname *</label>
                <input id="reg-nick" type="text" name="nickname" value="<?= e($old['nickname']) ?>" maxlength="30" required>
            </div>
            <div class="bb-form-row">
                <label for="reg-email">E-mailadres *</label>
                <input id="reg-email" type="email" name="email" value="<?= e($old['email']) ?>" maxlength="100" required>
            </div>
        </div>
        <div class="bb-form-grid">
            <div class="bb-form-row">
                <label for="reg-pw">Wachtwoord * (min. 8 tekens)</label>
                <input id="reg-pw" type="password" name="password" minlength="8" required autocomplete="new-password">
            </div>
            <div class="bb-form-row">
                <label for="reg-pw2">Herhaal wachtwoord *</label>
                <input id="reg-pw2" type="password" name="password_confirm" minlength="8" required autocomplete="new-password">
            </div>
        </div>
        <div class="bb-form-row">
            <label for="reg-city">Woonplaats (optioneel)</label>
            <input id="reg-city" type="text" name="woonplaats" value="<?= e($old['woonplaats']) ?>" maxlength="50">
        </div>
        <div class="bb-form-grid">
            <div class="bb-form-row">
                <label for="reg-q">Beveiligingsvraag (optioneel)</label>
                <input id="reg-q" type="text" name="vraag" value="<?= e($old['vraag']) ?>" maxlength="150" placeholder="Bijv. Naam van je eerste huisdier">
            </div>
            <div class="bb-form-row">
                <label for="reg-a">Antwoord</label>
                <input id="reg-a" type="text" name="antwoord" maxlength="100">
            </div>
        </div>
        <div class="bb-form-row">
            <label style="display:flex;align-items:center;gap:6px;font-weight:500;">
                <input type="checkbox" name="nb" value="y"<?= $old['nb'] === 'y' ? ' checked' : '' ?>>
                Ja, zet mij op de Ballenbak meellijst.
            </label>
        </div>
        <div class="bb-form-actions">
            <button type="submit" class="bb-btn bb-btn-primary">Word een bal!</button>
            <a href="<?= e(url('login.php')) ?>">Ik heb al een account</a>
        </div>
    </form>
</section>

<?php render_page_end(); ?>
