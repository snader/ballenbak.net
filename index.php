<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

// Ondersteun alle historische Ballenbak.net URL-generaties (?onfo=..., ?info=..., ?o=..., ?bal=...)
$legacyTarget = resolve_legacy_query_route($_GET);
if ($legacyTarget !== null) {
    redirect($legacyTarget);
}

// Dispatch clean URLs (bijv. /krachttermen/uit-je-snaar-jodelen, /nieuws/<titel>, /faq/disclaimer, /api/headlines)
$cleanRoute = resolve_clean_route();
if ($cleanRoute !== null) {
    if (!empty($cleanRoute['not_found'])) {
        http_response_code(404);
        render_page_start('Pagina niet gevonden', 'home');
        echo render_section_header('404 — Niet gevonden');
        echo '<p>Deze pagina bestaat niet (meer) in de Ballenbak.</p>';
        echo '<p><a href="' . e(url('index.php')) . '">▸ Terug naar de voorpagina</a></p>';
        render_page_end();
        exit;
    }
    if (!empty($cleanRoute['params'])) {
        $_GET = array_merge($_GET, $cleanRoute['params']);
    }
    if (!defined('BB_ROUTED')) {
        define('BB_ROUTED', true);
    }
    require $cleanRoute['file'];
    exit;
}

$options = (array) app_config('app.headlines_options', [10, 20, 30, 50]);
$defaultLimit = (int) app_config('app.headlines_default', 10);
$limit = isset($_GET['items']) ? (int) $_GET['items'] : (int) ($_SESSION['_headlines_limit'] ?? $defaultLimit);
if (!in_array($limit, $options, true)) {
    $limit = $defaultLimit;
}
$_SESSION['_headlines_limit'] = $limit;

$headlines = get_latest_news($limit);
$foto = get_latest_onderschrift_foto();
$mededelingen = get_latest_mededelingen(1, 0);
if (empty($mededelingen)) {
    $mededelingen = get_latest_mededelingen(1);
}
$mededeling = $mededelingen[0] ?? null;

render_page_start('', 'home');
?>

<section class="bb-block">
    <?= render_section_header('Van alles en nog minder') ?>
    <div id="js-headlines-container">
        <?= render_headlines_grouped($headlines) ?>
    </div>
    <div class="bb-headlines-controls">
        <form method="get" action="<?= e(url('index.php')) ?>" class="js-headlines-form">
            <label for="js-headlines-limit">Laat</label>
            <select id="js-headlines-limit" name="items">
                <?php foreach ($options as $opt): ?>
                    <option value="<?= (int) $opt ?>"<?= $limit === (int) $opt ? ' selected' : '' ?>><?= (int) $opt ?></option>
                <?php endforeach; ?>
            </select>
            <span>items tegelijk zien.</span>
            <noscript><button type="submit" class="bb-btn bb-btn-sm">Toon</button></noscript>
        </form>
        <a href="<?= e(url('archief.php')) ?>">▸ Volledig nieuwsarchief (2001–2006)</a>
    </div>
</section>

<?php if ($foto): ?>
<section class="bb-block">
    <?= render_section_header('Dit was geen nieuws / schrijf de kop / kalk het onderschrift') ?>
    <div class="bb-caption-feature">
        <a href="<?= e(url('onderschriften.php', ['id' => (int) $foto['ID']])) ?>">
            <?= render_onderschrift_media($foto) ?>
        </a>
        <div class="bb-home-caption-copy">
            <?php if (!empty($foto['laatste_onderschrift'])): ?>
                <div class="bb-newspaper-headline bb-home-caption-headline">
                    <div class="bb-nw-kicker">Laatste kop</div>
                    <p class="bb-nw-title">"<?= e($foto['laatste_onderschrift']) ?>"</p>
                </div>
            <?php else: ?>
                <p class="bb-caption-quote bb-muted">Nog geen onderschrift geplaatst!</p>
            <?php endif; ?>
            <ul class="bb-caption-links">
                <li>▸ <a href="<?= e(url('onderschriften.php', ['id' => (int) $foto['ID']])) ?>">overige lezen (<?= (int) $foto['aantal_onderschriften'] ?>)</a></li>
                <li>▸ <a href="<?= e(url('onderschriften.php', ['id' => (int) $foto['ID']])) ?>#plaats">onderschrift poneren</a></li>
                <li>▸ <a href="<?= e(url('onderschriften.php')) ?>">alle foto's bekijken</a></li>
            </ul>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($mededeling): ?>
<section class="bb-block">
    <?= render_section_header('Huishoudelijke mededelingen') ?>
    <article>
        <h2 class="bb-article-title"><?= e($mededeling['kop']) ?></h2>
        <div class="bb-article-meta">
            <?= render_smilie_svg('c(*') ?>
            <span>Ponatie door <a href="<?= e(url('gebruikers.php', ['id' => (int) $mededeling['schrijverID']])) ?>"><?= e($mededeling['schrijver']) ?></a> - <?= e(format_date_nl($mededeling['datum'], true, true)) ?> - <a href="<?= e(url('mededelingen.php', ['id' => (int) $mededeling['ID']])) ?>#reacties">Reageren? (<?= (int) $mededeling['reacties'] ?>)</a></span>
        </div>
        <div class="bb-article-body">
            <?= format_bbcode($mededeling['nieuws']) ?>
        </div>
        <?= render_archive_disclaimer($mededeling['datum'] ?? null) ?>
        <p style="margin-top:10px;font-size:12px;">
            ▸ <a href="<?= e(url('mededelingen.php')) ?>">Alle huishoudelijke mededelingen bekijken</a>
        </p>
    </article>
</section>
<?php endif; ?>

<?php render_page_end(); ?>
