<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$year = isset($_GET['jaar']) && $_GET['jaar'] !== '' ? (int) $_GET['jaar'] : null;
$month = isset($_GET['maand']) && $_GET['maand'] !== '' ? (int) $_GET['maand'] : null;
$source = in_array($_GET['bron'] ?? '', ['nieuws', 'archief'], true) ? (string) $_GET['bron'] : null;
$authorId = isset($_GET['auteur']) && $_GET['auteur'] !== '' ? (int) $_GET['auteur'] : null;
$page = max(1, (int) ($_GET['p'] ?? 1));
$perPage = (int) app_config('app.archive_per_page', 30);

$filters = [
    'year' => $year,
    'month' => $month,
    'source' => $source,
    'author_id' => $authorId,
];

$years = get_news_years();
$result = get_news_archive($filters, $perPage, ($page - 1) * $perPage);
$meta = pagination_meta($result['total'], $perPage, $page);

$params = array_filter([
    'jaar' => $year,
    'maand' => $month,
    'bron' => $source,
    'auteur' => $authorId,
], static fn($v): bool => $v !== null);

render_page_start('Nieuwsarchief', 'archief');
?>

<section class="bb-block">
    <?= render_section_header('Volledig nieuwsarchief (2001–2006)') ?>

    <form method="get" action="<?= e(url('archief.php')) ?>" class="bb-filter-bar">
        <div class="bb-filter-field">
            <label for="f-jaar">Jaar</label>
            <select id="f-jaar" name="jaar">
                <option value="">Alle jaren</option>
                <?php foreach ($years as $y): ?>
                    <option value="<?= (int) $y['jaar'] ?>"<?= $year === (int) $y['jaar'] ? ' selected' : '' ?>><?= (int) $y['jaar'] ?> (<?= (int) $y['aantal'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="bb-filter-field">
            <label for="f-maand">Maand</label>
            <select id="f-maand" name="maand">
                <option value="">Alle maanden</option>
                <?php foreach (nl_months() as $mNum => $mName): ?>
                    <option value="<?= (int) $mNum ?>"<?= $month === (int) $mNum ? ' selected' : '' ?>><?= e(ucfirst($mName)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="bb-filter-field">
            <label for="f-bron">Tabel</label>
            <select id="f-bron" name="bron">
                <option value="">Alles gecombineerd</option>
                <option value="nieuws"<?= $source === 'nieuws' ? ' selected' : '' ?>>Nieuws (2003–2006)</option>
                <option value="archief"<?= $source === 'archief' ? ' selected' : '' ?>>Archief (2001–apr 2003)</option>
            </select>
        </div>
        <button type="submit" class="bb-btn bb-btn-primary bb-btn-sm">Filteren</button>
        <?php if (!empty($params)): ?>
            <a href="<?= e(url('archief.php')) ?>" class="bb-btn bb-btn-sm">Reset</a>
        <?php endif; ?>
    </form>

    <p class="bb-muted" style="margin:0 0 10px 0;font-size:12px;">
        <strong><?= number_format($result['total'], 0, ',', '.') ?></strong> nieuwsberichten gevonden · pagina <?= (int) $meta['page'] ?> van <?= (int) $meta['total_pages'] ?>.
    </p>

    <?= render_headlines_grouped($result['items']) ?>
    <?= render_pagination($meta, 'archief.php', $params) ?>
</section>

<?php render_page_end(); ?>
