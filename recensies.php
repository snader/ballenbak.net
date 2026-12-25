<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);

if ($id > 0) {
    $rec = get_recensie_by_id($id);
    if (!$rec) {
        http_response_code(404);
        render_page_start('Recensie niet gevonden', 'recensies');
        echo render_section_header('Niet gevonden');
        echo '<p>Deze ballenrecensie bestaat niet.</p>';
        render_page_end();
        exit;
    }
    $reactions = get_reactions('r', $id);
    render_page_start((string) $rec['kop'], 'recensies');
    ?>
    <article class="bb-block">
        <p style="font-size:12px;margin:0 0 6px 0;"><a href="<?= e(url('recensies.php')) ?>">« Alle ballenrecensies</a></p>
        <h1 class="bb-article-title"><?= e($rec['kop']) ?></h1>
        <div class="bb-article-meta">
            <?= render_smilie_svg('b++') ?>
            <span>
                Recensie door <a href="<?= e(url('gebruikers.php', ['id' => (int) $rec['schrijverID']])) ?>"><strong><?= e($rec['schrijver']) ?></strong></a>
                - <?= e(format_date_nl($rec['datum'], false, true)) ?>
            </span>
        </div>
        <div class="bb-article-body">
            <?= render_category_image($rec['afb'] ?? null) ?>
            <?= format_bbcode($rec['nieuws']) ?>
        </div>
        <?= render_archive_disclaimer($rec['datum'] ?? null) ?>
    </article>

    <?= render_reactions_section('r', $id, $reactions, (string) ($rec['datum'] ?? '')) ?>
    <?php
    render_page_end();
    exit;
}

$items = get_recensies();
$uitleg = get_tekst('ballenrecensie_huh');
render_page_start('Ballenrecensies', 'recensies');
?>

<section class="bb-block">
    <?= render_section_header('Ballenrecensies (' . count($items) . ')') ?>
    <?php if ($uitleg && !empty($uitleg['tekst'])): ?>
        <p class="bb-muted" style="font-size:12.5px;margin-top:0;"><?= format_bbcode($uitleg['tekst']) ?></p>
    <?php endif; ?>

    <?php if (empty($items)): ?>
        <p class="bb-muted">Nog geen ballenrecensies aanwezig.</p>
    <?php else: ?>
        <?php foreach ($items as $r): ?>
            <article class="bb-reaction">
                <h2 style="margin:0 0 4px 0;font-size:16px;"><a href="<?= e(url('recensies.php', ['id' => (int) $r['ID']])) ?>"><?= e($r['kop']) ?></a></h2>
                <div class="bb-card-meta" style="margin-bottom:6px;">
                    Door <?= e($r['schrijver']) ?> · <?= e(format_date_nl($r['datum'], true, true)) ?> · <?= (int) $r['reacties'] ?> reacties
                </div>
                <p style="margin:0;font-size:13px;"><?= e(snippet($r['nieuws'], 220)) ?></p>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<?php render_page_end(); ?>
