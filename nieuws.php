<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? $_GET['bericht'] ?? 0);
if ($id <= 0) {
    redirect(url('archief.php'));
}

$article = get_news_by_id($id);
if (!$article) {
    http_response_code(404);
    render_page_start('Bericht niet gevonden', 'archief');
    echo render_section_header('Oeps!');
    echo '<p>Dit nieuwsbericht bestaat niet (meer) in het Ballenbak-archief.</p>';
    echo '<p><a href="' . e(url('archief.php')) . '">▸ Terug naar het nieuwsarchief</a></p>';
    render_page_end();
    exit;
}

$reactions = get_reactions('n', $id);
$adjacent = get_adjacent_news($id, (string) $article['datum']);
$sourceUrl = safe_url($article['BronURL'] ?? '');
$sourceName = trim((string) ($article['Bron'] ?? ''));

render_page_start((string) $article['kop'], 'archief', [
    'description' => snippet((string) ($article['nieuws'] ?? ''), 160),
]);
?>

<article class="bb-block">
    <h1 class="bb-article-title"><?= e($article['kop']) ?></h1>
    <div class="bb-article-meta">
        <?= news_item_icon(
            $id,
            count($reactions),
            isset($article['icoon']) ? (string) $article['icoon'] : null,
            (string) ($article['kop'] ?? ''),
            (string) ($article['nieuws'] ?? ''),
            isset($article['afb']) ? (string) $article['afb'] : null
        ) ?>
        <span>
            Geschreven door
            <?php if ((int) $article['schrijverID'] > 0): ?>
                <a href="<?= e(url('gebruikers.php', ['id' => (int) $article['schrijverID']])) ?>"><strong><?= e($article['schrijver']) ?></strong></a>
            <?php else: ?>
                <strong><?= e($article['schrijver']) ?></strong>
            <?php endif; ?>
            - <?= e(format_date_nl($article['datum'], false, true)) ?>
            - <a href="#reageer"><em>Reageer (<?= count($reactions) ?> <?= count($reactions) === 1 ? 'item' : 'items' ?>)</em></a>
            <?php if ($article['bron_tabel'] === 'archief'): ?>
                <span class="bb-badge bb-badge-status">archief</span>
            <?php endif; ?>
        </span>
    </div>

    <div class="bb-article-body">
        <?= render_category_image($article['afb'] ?? null) ?>
        <?= format_bbcode($article['nieuws']) ?>
    </div>

    <?php if ($sourceName !== '' || $sourceUrl !== null): ?>
        <div class="bb-article-source">
            <strong>Bron:</strong>
            <?php if ($sourceUrl !== null): ?>
                <a href="<?= e($sourceUrl) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e($sourceName !== '' ? $sourceName : $sourceUrl) ?></a>
            <?php else: ?>
                <?= e($sourceName) ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?= render_archive_disclaimer($article['datum'] ?? null) ?>
</article>

<nav class="bb-adjacent-nav" aria-label="Vorige en volgende berichten">
    <div>
        <?php if ($adjacent['prev']): ?>
            « <a href="<?= e(url('nieuws.php', ['id' => (int) $adjacent['prev']['ID']])) ?>"><?= e(snippet($adjacent['prev']['kop'], 40)) ?></a>
        <?php endif; ?>
    </div>
    <div>
        <?php if ($adjacent['next']): ?>
            <a href="<?= e(url('nieuws.php', ['id' => (int) $adjacent['next']['ID']])) ?>"><?= e(snippet($adjacent['next']['kop'], 40)) ?></a> »
        <?php endif; ?>
    </div>
</nav>

<?= render_reactions_section('n', $id, $reactions, (string) ($article['datum'] ?? '')) ?>

<?php render_page_end(); ?>
