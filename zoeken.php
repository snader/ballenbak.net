<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$q = trim((string) ($_GET['q'] ?? ''));
$requestedScope = trim((string) ($_GET['scope'] ?? 'alles'));
$scope = in_array($requestedScope, ['alles', 'nieuws', 'krachttermen', 'mededelingen', 'reacties'], true)
    ? $requestedScope
    : 'alles';

$results = $q !== '' ? search_ballenbak($q, $scope, 50) : ['nieuws' => [], 'krachttermen' => [], 'mededelingen' => [], 'reacties' => []];
$totalFound = count($results['nieuws']) + count($results['krachttermen']) + count($results['mededelingen']) + count($results['reacties']);

render_page_start($q !== '' ? 'Zoeken: ' . $q : 'Zoeken', 'home', ['robots' => 'noindex,follow']);
?>

<section class="bb-block">
    <?= render_section_header('Zoeken in Ballenbak.net') ?>

    <form method="get" action="<?= e(url('zoeken.php')) ?>" class="bb-filter-bar">
        <div class="bb-filter-field" style="flex:1 1 220px;">
            <label for="z-q">Zoekterm</label>
            <input id="z-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Zoek in nieuws, krachttermen, reacties..." required>
        </div>
        <div class="bb-filter-field">
            <label for="z-scope">Zoek in</label>
            <select id="z-scope" name="scope">
                <option value="alles"<?= $scope === 'alles' ? ' selected' : '' ?>>Alles (excl. reacties)</option>
                <option value="nieuws"<?= $scope === 'nieuws' ? ' selected' : '' ?>>Nieuws (2001–2006)</option>
                <option value="krachttermen"<?= $scope === 'krachttermen' ? ' selected' : '' ?>>Krachttermen</option>
                <option value="mededelingen"<?= $scope === 'mededelingen' ? ' selected' : '' ?>>Mededelingen</option>
                <option value="reacties"<?= $scope === 'reacties' ? ' selected' : '' ?>>Reacties (40.000+)</option>
            </select>
        </div>
        <button type="submit" class="bb-btn bb-btn-primary bb-btn-sm">Zoek!</button>
    </form>

    <?php if ($q !== ''): ?>
        <?php if (mb_strlen($q, 'UTF-8') < 2): ?>
            <p class="bb-alert bb-alert-info">Vul minimaal 2 tekens in om te zoeken.</p>
        <?php elseif ($totalFound === 0): ?>
            <p class="bb-muted">Geen resultaten gevonden voor "<strong><?= e($q) ?></strong>".</p>
        <?php else: ?>
            <p class="bb-muted" style="font-size:12px;"><strong><?= $totalFound ?></strong> resultaten (max. 50 per categorie) voor "<strong><?= e($q) ?></strong>".</p>

            <?php if (!empty($results['nieuws'])): ?>
                <h2 class="bb-reactions-heading">▸ Nieuwsberichten (<?= count($results['nieuws']) ?>)</h2>
                <?= render_headlines_grouped($results['nieuws']) ?>
            <?php endif; ?>

            <?php if (!empty($results['krachttermen'])): ?>
                <h2 class="bb-reactions-heading">▸ Krachttermen (<?= count($results['krachttermen']) ?>)</h2>
                <ul class="bb-headline-list" style="margin-bottom:16px;">
                    <?php foreach ($results['krachttermen'] as $k): ?>
                        <li>
                            <?= render_smilie_svg('c*') ?>
                            <a href="<?= e(url('krachttermen.php', ['id' => (int) $k['ID']])) ?>"><strong><?= e($k['krachtterm']) ?></strong></a>
                            <span class="bb-comment-count">— <?= e(snippet($k['omschrijving'], 55)) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if (!empty($results['mededelingen'])): ?>
                <h2 class="bb-reactions-heading">▸ Huishoudelijke mededelingen (<?= count($results['mededelingen']) ?>)</h2>
                <ul class="bb-headline-list" style="margin-bottom:16px;">
                    <?php foreach ($results['mededelingen'] as $m): ?>
                        <li>
                            <?= render_smilie_svg('c(*') ?>
                            <a href="<?= e(url('mededelingen.php', ['id' => (int) $m['ID']])) ?>"><?= e($m['kop']) ?></a>
                            <span class="bb-comment-count">(<?= e(format_date_dm($m['datum'])) ?>-'<?= e(substr((string) $m['datum'], 2, 2)) ?>)</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if (!empty($results['reacties'])): ?>
                <h2 class="bb-reactions-heading">▸ Reacties (<?= count($results['reacties']) ?>)</h2>
                <?php foreach ($results['reacties'] as $r): ?>
                    <article class="bb-reaction">
                        <div class="bb-reaction-meta">
                            <span><?= e($r['schrijver']) ?> - <?= e(format_date_nl($r['datum'], true, true)) ?></span>
                            <a href="<?= e(reaction_target_url((string) $r['onderdeel'], (int) $r['onderdeelID']) . '#r-' . (int) $r['ID']) ?>">Ga naar bericht »</a>
                        </div>
                        <div class="bb-reaction-body"><?= e(snippet($r['reactie'], 220)) ?></div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php render_page_end(); ?>
