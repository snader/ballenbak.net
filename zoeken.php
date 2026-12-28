<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$q = trim((string) ($_GET['q'] ?? ''));
$requestedScope = trim((string) ($_GET['scope'] ?? 'alles'));
$scope = in_array($requestedScope, ['alles', 'nieuws', 'krachttermen', 'mededelingen', 'onderschriften', 'recensies', 'linkies', 'faq', 'teksten', 'gebruikers'], true)
    ? $requestedScope
    : 'alles';

$results = $q !== '' ? search_ballenbak($q, $scope, 50) : search_empty_results();
$totalFound = array_sum(array_map('count', $results));

render_page_start($q !== '' ? 'Zoeken: ' . $q : 'Zoeken', 'home', ['robots' => 'noindex,follow']);
?>

<section class="bb-block">
    <?= render_section_header('Zoeken in Ballenbak.net') ?>

    <form method="get" action="<?= e(url('zoeken.php')) ?>" class="bb-filter-bar">
        <div class="bb-filter-field" style="flex:1 1 220px;">
            <label for="z-q">Zoekterm</label>
            <input id="z-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Zoek door de hele Ballenbak..." required>
        </div>
        <div class="bb-filter-field">
            <label for="z-scope">Zoek in</label>
            <select id="z-scope" name="scope">
                <option value="alles"<?= $scope === 'alles' ? ' selected' : '' ?>>Hele site (excl. reacties)</option>
                <option value="nieuws"<?= $scope === 'nieuws' ? ' selected' : '' ?>>Nieuws (2001–2006)</option>
                <option value="krachttermen"<?= $scope === 'krachttermen' ? ' selected' : '' ?>>Krachttermen</option>
                <option value="mededelingen"<?= $scope === 'mededelingen' ? ' selected' : '' ?>>Mededelingen</option>
                <option value="onderschriften"<?= $scope === 'onderschriften' ? ' selected' : '' ?>>Onderschriftenfoto’s</option>
                <option value="recensies"<?= $scope === 'recensies' ? ' selected' : '' ?>>Recensies</option>
                <option value="linkies"<?= $scope === 'linkies' ? ' selected' : '' ?>>Linkies</option>
                <option value="faq"<?= $scope === 'faq' ? ' selected' : '' ?>>FAQ</option>
                <option value="teksten"<?= $scope === 'teksten' ? ' selected' : '' ?>>Pagina-teksten</option>
                <option value="gebruikers"<?= $scope === 'gebruikers' ? ' selected' : '' ?>>Gebruikers</option>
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

            <?php if (!empty($results['onderschriften'])): ?>
                <h2 class="bb-reactions-heading">▸ Onderschriftenfoto’s (<?= count($results['onderschriften']) ?>)</h2>
                <ul class="bb-headline-list">
                    <?php foreach ($results['onderschriften'] as $f): ?>
                        <li><a href="<?= e(url('onderschriften.php', ['id' => (int) $f['ID']])) ?>"><?= e($f['foto']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if (!empty($results['recensies'])): ?>
                <h2 class="bb-reactions-heading">▸ Recensies (<?= count($results['recensies']) ?>)</h2>
                <ul class="bb-headline-list">
                    <?php foreach ($results['recensies'] as $r): ?>
                        <li><a href="<?= e(url('recensies.php', ['id' => (int) $r['ID']])) ?>"><?= e($r['kop']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if (!empty($results['linkies'])): ?>
                <h2 class="bb-reactions-heading">▸ Linkies (<?= count($results['linkies']) ?>)</h2>
                <ul class="bb-headline-list">
                    <?php foreach ($results['linkies'] as $l): ?>
                        <li><a href="<?= e(url('linkies.php')) ?>"><?= e($l['linknaam']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if (!empty($results['faq'])): ?>
                <h2 class="bb-reactions-heading">▸ FAQ (<?= count($results['faq']) ?>)</h2>
                <ul class="bb-headline-list">
                    <?php foreach ($results['faq'] as $faq): ?>
                        <li><a href="<?= e(url('faq.php')) ?>"><?= e($faq['vraag']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if (!empty($results['teksten'])): ?>
                <h2 class="bb-reactions-heading">▸ Pagina-teksten (<?= count($results['teksten']) ?>)</h2>
                <ul class="bb-headline-list">
                    <?php foreach ($results['teksten'] as $text): ?>
                        <li><?= e($text['titel'] ?: $text['item']) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if (!empty($results['gebruikers'])): ?>
                <h2 class="bb-reactions-heading">▸ Gebruikers (<?= count($results['gebruikers']) ?>)</h2>
                <ul class="bb-headline-list">
                    <?php foreach ($results['gebruikers'] as $user): ?>
                        <li><a href="<?= e(url('gebruikers.php', ['id' => (int) $user['ID']])) ?>"><?= e($user['nickname']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php render_page_end(); ?>
