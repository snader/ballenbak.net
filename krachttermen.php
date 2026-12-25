<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? $_GET['bericht'] ?? 0);

if ($id > 0) {
    $kt = get_krachtterm_by_id($id);
    if (!$kt) {
        http_response_code(404);
        render_page_start('Krachtterm niet gevonden', 'krachttermen');
        echo render_section_header('Krachtterm niet gevonden');
        echo '<p>Deze krachtterm staat niet in het Ballenbak woordenboek.</p>';
        echo '<p><a href="' . e(url('krachttermen.php')) . '">▸ Terug naar alle krachttermen</a></p>';
        render_page_end();
        exit;
    }

    $reactions = get_reactions('k', $id);
    render_page_start('"' . $kt['krachtterm'] . '"', 'krachttermen');
    ?>
    <article class="bb-block">
        <p style="font-size:12px;margin:0 0 6px 0;"><a href="<?= e(url('krachttermen.php')) ?>">« Alle krachttermen</a></p>
        <h1 class="bb-article-title">"<?= e($kt['krachtterm']) ?>"</h1>
        <div class="bb-article-meta">
            <?= render_smilie_svg('c*') ?>
            <span>
                Krachtterm geponeerd door
                <a href="<?= e(url('gebruikers.php', ['id' => (int) $kt['schrijverID']])) ?>"><strong><?= e($kt['schrijver']) ?></strong></a>
                - <?= e(format_date_nl($kt['datum'], false, true)) ?>
            </span>
        </div>
        <div class="bb-article-body">
            <?= format_bbcode($kt['omschrijving']) ?>
        </div>
        <?= render_archive_disclaimer($kt['datum'] ?? null) ?>
    </article>

    <?= render_reactions_section('k', $id, $reactions, (string) ($kt['datum'] ?? '')) ?>
    <?php
    render_page_end();
    exit;
}

$all = get_latest_krachttermen(500);
$uitleg = get_tekst('krachtterm_huh');
render_page_start('Krachttermen', 'krachttermen');
?>

<section class="bb-block">
    <?= render_section_header('Krachttermen (' . count($all) . ')') ?>
    <?php if ($uitleg && !empty($uitleg['tekst'])): ?>
        <p class="bb-muted" style="margin-top:0;font-size:12.5px;"><?= format_bbcode($uitleg['tekst']) ?></p>
    <?php endif; ?>

    <div class="bb-table-wrap">
        <table class="bb-table">
            <thead>
                <tr>
                    <th>Datum</th>
                    <th>Krachtterm</th>
                    <th>Omschrijving</th>
                    <th>Door</th>
                    <th>Reacties</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($all as $k): ?>
                    <tr>
                        <td style="white-space:nowrap;"><?= e(format_date_dm($k['datum'])) ?>-'<?= e(substr((string) $k['datum'], 2, 2)) ?></td>
                        <td><a href="<?= e(url('krachttermen.php', ['id' => (int) $k['ID']])) ?>"><strong><?= e($k['krachtterm']) ?></strong></a></td>
                        <td><?= e(snippet($k['omschrijving'], 75)) ?></td>
                        <td><a href="<?= e(url('gebruikers.php', ['id' => (int) $k['schrijverID']])) ?>"><?= e($k['schrijver']) ?></a></td>
                        <td><?= (int) $k['reacties'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php render_page_end(); ?>
