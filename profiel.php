<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (!is_logged_in()) {
    flash('info', 'Log eerst in om je profiel te bekijken of aan te passen.');
    redirect(url('login.php', ['next' => url('profiel.php')]));
}

$user = current_user();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Ongeldige sessie-token.';
    } else {
        $woonplaats = mb_substr(trim((string) ($_POST['woonplaats'] ?? '')), 0, 50, 'UTF-8');
        $homepage = mb_substr(trim((string) ($_POST['homepage'] ?? '')), 0, 75, 'UTF-8');
        $geboortejaar = preg_replace('/[^0-9]/', '', (string) ($_POST['geboortejaar'] ?? ''));
        $geboortejaar = substr((string) $geboortejaar, 0, 4);
        $genderOptions = ['Man', 'Medium', 'Vrouw', 'Non-binair', 'In onderhoud', 'Zeg ik liever niet'];
        $geslacht = trim((string) ($_POST['geslacht'] ?? ''));
        if (!in_array($geslacht, $genderOptions, true)) {
            $geslacht = 'Zeg ik liever niet';
        }
        $eetvoorkeurRaw = trim((string) ($_POST['eetvoorkeur'] ?? ''));
        $eetvoorkeur = eetvoorkeur_label($eetvoorkeurRaw) !== '' ? $eetvoorkeurRaw : (string) ($user['eetvoorkeur'] ?? '');
        $opmerking = mb_substr(trim((string) ($_POST['opmerking'] ?? '')), 0, 255, 'UTF-8');
        $zichtbaar = ($_POST['zichtbaar'] ?? 'n') === 'y' ? 'y' : 'n';
        $nb = ($_POST['nb'] ?? 'n') === 'y' ? 'y' : 'n';
        $vraag = mb_substr(trim((string) ($_POST['vraag'] ?? '')), 0, 150, 'UTF-8');
        $antwoordRaw = trim((string) ($_POST['antwoord'] ?? ''));

        $pdo = db();
        $stmt = $pdo->prepare(
            'UPDATE gebruikers
             SET woonplaats = ?, homepage = ?, geboortejaar = ?, geslacht = ?, eetvoorkeur = ?,
                 opmerking = ?, zichtbaar = ?, nb = ?, vraag = ?
             WHERE ID = ?'
        );
        $stmt->execute([$woonplaats, $homepage, $geboortejaar, $geslacht, $eetvoorkeur, $opmerking, $zichtbaar, $nb, $vraag, (int) $user['ID']]);

        if ($antwoordRaw !== '' && password_column_ready()) {
            $ah = password_hash(mb_strtolower($antwoordRaw, 'UTF-8'), PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE gebruikers SET antwoord = ? WHERE ID = ?')->execute([$ah, (int) $user['ID']]);
        }

        // Optionele wachtwoordwijziging
        $newPw = (string) ($_POST['new_password'] ?? '');
        $newPw2 = (string) ($_POST['new_password_confirm'] ?? '');
        if ($newPw !== '') {
            if (strlen($newPw) < 8) {
                $error = 'Profiel opgeslagen, maar het nieuwe wachtwoord moet minimaal 8 tekens zijn.';
            } elseif ($newPw !== $newPw2) {
                $error = 'Profiel opgeslagen, maar de twee nieuwe wachtwoorden komen niet overeen.';
            } elseif (!password_column_ready()) {
                $error = 'Profiel opgeslagen, maar voer eerst sql/upgrade_modern.sql uit om wachtwoorden te kunnen wijzigen.';
            } else {
                $hash = password_hash($newPw, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE gebruikers SET wachtwoord = ? WHERE ID = ?')->execute([$hash, (int) $user['ID']]);
            }
        }

        if ($error === null) {
            flash('success', 'Je profiel is bijgewerkt!');
            redirect(url('profiel.php'));
        }
    }
}

$intro = get_tekst('profiel');
render_page_start('Mijn profiel', 'gebruikers');
?>

<section class="bb-block">
    <?= render_section_header('Profiel van ' . $user['nickname']) ?>

    <?php if ($intro && !empty($intro['tekst'])): ?>
        <p class="bb-muted" style="font-size:12px;margin-top:0;"><?= format_bbcode($intro['tekst']) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="bb-alert bb-alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('profiel.php')) ?>" class="bb-form" style="max-width:560px;">
        <?= csrf_field() ?>
        <div class="bb-form-grid">
            <div class="bb-form-row">
                <label>Nickname</label>
                <input type="text" value="<?= e($user['nickname']) ?>" disabled>
            </div>
            <div class="bb-form-row">
                <label>Rang</label>
                <input type="text" value="<?= e(user_rang_label($user['rang'])) ?>" disabled>
            </div>
        </div>
        <?php
        $userBallen = (int) ($user['ballen'] ?? 1);
        $userBallenNounPlural = ballen_noun($user['eetvoorkeur'] ?? '', true);
        $userBallenLabel = $userBallen . ' ' . ballen_noun($user['eetvoorkeur'] ?? '', $userBallen !== 1);
        $canModerate = $user['rang'] === 'a' || $userBallen >= 25;
        $meatballUrl = resolve_local_asset_url('images', 'meatball1.png') ?: url('assets/images/meatball1.png');
        ?>
        <div class="bb-form-row">
            <label>Balletjes</label>
            <div class="bb-form-note" style="margin:2px 0 0 0;">
                <?php if ($userBallen > 0): ?>
                    <img class="bb-meatball" src="<?= e($meatballUrl) ?>" alt="" aria-hidden="true">
                <?php endif; ?>
                <strong><?= e($userBallenLabel) ?></strong>
                — <?= $canModerate ? 'je mag reacties modereren' : 'vanaf 25 ' . e($userBallenNounPlural) . ' mag je reacties modereren' ?>
            </div>
        </div>
        <div class="bb-form-grid">
            <div class="bb-form-row">
                <label for="p-city">Woonplaats</label>
                <input id="p-city" type="text" name="woonplaats" value="<?= e($user['woonplaats']) ?>" maxlength="50">
            </div>
            <div class="bb-form-row">
                <label for="p-year">Geboortejaar</label>
                <input id="p-year" type="text" name="geboortejaar" value="<?= e($user['geboortejaar']) ?>" maxlength="4" pattern="[0-9]{0,4}">
            </div>
        </div>
        <div class="bb-form-row">
            <label for="p-hp">Homepage</label>
            <input id="p-hp" type="text" name="homepage" value="<?= e($user['homepage']) ?>" maxlength="75" placeholder="https://...">
        </div>
        <div class="bb-form-grid">
            <div class="bb-form-row">
                <label for="p-gender">Geslacht</label>
                <?php
                $genderOptions = ['Man', 'Medium', 'Vrouw', 'Non-binair', 'In onderhoud', 'Zeg ik liever niet'];
                $currentGender = (string) ($user['geslacht'] ?? '');
                if (!in_array($currentGender, $genderOptions, true)) {
                    $currentGender = 'Zeg ik liever niet';
                }
                ?>
                <select id="p-gender" name="geslacht">
                    <?php foreach ($genderOptions as $genderOption): ?>
                        <option value="<?= e($genderOption) ?>"<?= $currentGender === $genderOption ? ' selected' : '' ?>><?= e($genderOption) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="bb-form-row">
                <label for="eetvoorkeur">Wat eet je?</label>
                <?php $currentFood = (string) ($user['eetvoorkeur'] ?? ''); ?>
                <select id="eetvoorkeur" name="eetvoorkeur">
                    <option value="" disabled<?= eetvoorkeur_label($currentFood) === '' ? ' selected' : '' ?>>Kies je culinaire identiteit...</option>
                    <?php foreach (eetvoorkeur_options() as $groupLabel => $groupItems): ?>
                        <optgroup label="<?= e($groupLabel) ?>">
                            <?php foreach ($groupItems as $foodKey => $foodLabel): ?>
                                <option value="<?= e($foodKey) ?>"<?= $currentFood === $foodKey ? ' selected' : '' ?>><?= e($foodLabel) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="bb-form-row">
            <label for="p-note">Opmerking / motto</label>
            <textarea id="p-note" name="opmerking" rows="3" maxlength="255"><?= e($user['opmerking']) ?></textarea>
        </div>
        <div class="bb-form-row">
            <label style="display:flex;align-items:center;gap:6px;font-weight:500;">
                <input type="checkbox" name="zichtbaar" value="y"<?= $user['zichtbaar'] === 'y' ? ' checked' : '' ?>>
                Toon mijn homepage openbaar op mijn ballenkaart
            </label>
            <label style="display:flex;align-items:center;gap:6px;font-weight:500;margin-top:4px;">
                <input type="checkbox" name="nb" value="y"<?= $user['nb'] === 'y' ? ' checked' : '' ?>>
                Nieuwsbrief / meellijst ontvangen
            </label>
        </div>

        <hr style="border:0;border-top:1px solid #d7dbe7;margin:16px 0;">
        <h3 style="margin:0 0 8px 0;font-size:14px;">Beveiligingsvraag & nieuw wachtwoord (optioneel)</h3>
        <div class="bb-form-grid">
            <div class="bb-form-row">
                <label for="p-q">Beveiligingsvraag</label>
                <input id="p-q" type="text" name="vraag" value="<?= e($user['vraag']) ?>" maxlength="150">
            </div>
            <div class="bb-form-row">
                <label for="p-a">Nieuw antwoord (leeg = behouden)</label>
                <input id="p-a" type="text" name="antwoord" maxlength="100">
            </div>
        </div>
        <div class="bb-form-grid">
            <div class="bb-form-row">
                <label for="p-pw">Nieuw wachtwoord (min. 8 tekens)</label>
                <input id="p-pw" type="password" name="new_password" minlength="8" autocomplete="new-password">
            </div>
            <div class="bb-form-row">
                <label for="p-pw2">Herhaal nieuw wachtwoord</label>
                <input id="p-pw2" type="password" name="new_password_confirm" minlength="8" autocomplete="new-password">
            </div>
        </div>

        <div class="bb-form-actions">
            <button type="submit" class="bb-btn bb-btn-primary">Profiel opslaan</button>
            <a href="<?= e(url('gebruikers.php', ['id' => (int) $user['ID']])) ?>">Bekijk mijn ballenkaart</a>
        </div>
    </form>
</section>

<?php render_page_end(); ?>
