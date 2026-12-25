<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);

if ($id > 0) {
    $foto = get_onderschrift_foto_by_id($id);
    if (!$foto) {
        http_response_code(404);
        render_page_start('Foto niet gevonden', 'onderschriften');
        echo render_section_header('Niet gevonden');
        echo '<p>Deze onderschriftfoto bestaat niet.</p>';
        render_page_end();
        exit;
    }

    $onderschriften = get_onderschriften_for_foto($id);
    $captionsStatus = check_comments_open((string) ($foto['datum'] ?? ''), $onderschriften, 'onderschrift', 'onderschriften');
    $user = current_user();
    render_page_start('Onderschrift: ' . $foto['foto'], 'onderschriften');
    ?>
    <section class="bb-block">
        <p style="font-size:12px;margin:0 0 8px 0;"><a href="<?= e(url('onderschriften.php')) ?>">« Alle onderschriftfoto's</a></p>
        <?= render_section_header('Dit was geen nieuws / schrijf het onderschrift') ?>

        <div style="margin-bottom:14px;">
            <?= render_onderschrift_media($foto) ?>
            <p class="bb-muted" style="font-size:12px;margin:6px 0 0 0;">
                Geplaatst op <?= e(format_date_nl($foto['datum'], false, true)) ?>
                <?php if (!empty($foto['bron'])): ?>
                    · Bron: <?= e($foto['bron']) ?>
                <?php endif; ?>
                · Bestandsnaam: <code><?= e($foto['foto']) ?></code>
            </p>
            <?= render_archive_disclaimer($foto['datum'] ?? null) ?>
        </div>

        <h2 class="bb-reactions-heading">▸ Geplaatste onderschriften (<span class="js-caption-count"><?= count($onderschriften) ?></span>)</h2>
        <div id="js-captions-list">
            <?php if (empty($onderschriften)): ?>
                <p class="bb-muted js-empty-captions">Nog geen onderschriften geplaatst.</p>
            <?php else: ?>
                <?php foreach ($onderschriften as $idx => $o): ?>
                    <?= render_onderschrift_item($o, $idx === 0) ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="bb-reply-box" id="plaats">
            <?php if (!$captionsStatus['open']): ?>
                <h3 class="bb-reply-title">Onderschriften gesloten</h3>
                <div class="bb-alert bb-alert-info" style="margin-bottom:0;"><?= e($captionsStatus['reason']) ?></div>
            <?php else: ?>
                <h3 class="bb-reply-title">Onderschrift poneren</h3>
                <form method="post" action="<?= e(url('api/onderschrift.php')) ?>" class="js-caption-form bb-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="foto_id" value="<?= $id ?>">
                    <?php if ($user === null): ?>
                        <div class="bb-form-row">
                            <label for="o-naam">Naam</label>
                            <input id="o-naam" type="text" name="naam" maxlength="50" required placeholder="Jouw nickname">
                        </div>
                    <?php else: ?>
                        <p class="bb-form-note">Ingelogd als <strong><?= e($user['nickname']) ?></strong></p>
                    <?php endif; ?>
                    <div class="bb-form-row">
                        <label for="o-tekst">Jouw onderschrift</label>
                        <input id="o-tekst" type="text" name="reactie" maxlength="500" required placeholder="Bijv. 'Is dat effe balen!'">
                    </div>
                    <div class="bb-form-actions">
                        <button type="submit" class="bb-btn bb-btn-primary">Poneer onderschrift!</button>
                        <span class="bb-form-status js-caption-status" role="status" aria-live="polite"></span>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </section>
    <?php
    render_page_end();
    exit;
}

$fotos = get_onderschrift_fotos(100);
render_page_start('Dit was geen nieuws', 'onderschriften');
?>

<section class="bb-block">
    <?= render_section_header('Dit was geen nieuws — alle foto\'s (' . count($fotos) . ')') ?>
    <div class="bb-card-grid">
        <?php foreach ($fotos as $f): ?>
            <article class="bb-card">
                <a href="<?= e(url('onderschriften.php', ['id' => (int) $f['ID']])) ?>">
                    <?= render_onderschrift_media($f, 'is-thumb') ?>
                </a>
                <div class="bb-card-meta">
                    <?= e(format_date_nl($f['datum'], true, true)) ?> · <strong><?= (int) $f['aantal_onderschriften'] ?></strong> onderschriften
                </div>
                <?php if (!empty($f['laatste_onderschrift'])): ?>
                    <div style="font-size:12px;font-weight:700;">"<?= e(snippet($f['laatste_onderschrift'], 65)) ?>"</div>
                <?php endif; ?>
                <div style="font-size:12px;margin-top:auto;">
                    <a href="<?= e(url('onderschriften.php', ['id' => (int) $f['ID']])) ?>">▸ Lees alle onderschriften</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<?php render_page_end(); ?>
