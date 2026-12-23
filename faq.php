<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$tekstKey = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($_GET['tekst'] ?? '')));

if ($tekstKey !== '') {
    $t = get_tekst($tekstKey);
    if (!$t) {
        http_response_code(404);
        render_page_start('Pagina niet gevonden', 'faq');
        echo render_section_header('Niet gevonden');
        echo '<p>Deze tekst bestaat niet in het archief.</p>';
        render_page_end();
        exit;
    }

    render_page_start((string) $t['titel'], 'faq');
    ?>
    <article class="bb-block">
        <p style="font-size:12px;margin:0 0 6px 0;"><a href="<?= e(url('faq.php')) ?>">« Terug naar FAQ & info</a></p>
        <?= render_section_header(strip_tags(format_bbcode($t['titel'], false))) ?>
        <div class="bb-article-body">
            <?= format_bbcode($t['tekst']) ?>
        </div>
    </article>
    <?php
    render_page_end();
    exit;
}

$grouped = get_faq_grouped();
$infoKeys = ['disclaimer' => 'Disclaimer', 'voorwaarden' => 'Voorwaarden', 'privacy' => 'Privacy', 'hulp' => 'Hulp', 'registeren' => 'Registreren?'];
render_page_start('FAQ & Info', 'faq');
?>

<section class="bb-block">
    <?= render_section_header('Knagende vragen en aangevroten antwoorden (FAQ)') ?>

    <p style="font-size:12.5px;margin-top:0;">
        Snelle info:
        <?php foreach ($infoKeys as $key => $label): ?>
            <a href="<?= e(url('faq.php', ['tekst' => $key])) ?>"><?= e($label) ?></a><?= $key !== 'registeren' ? ' · ' : '' ?>
        <?php endforeach; ?>
    </p>

    <?php foreach ($grouped as $g): ?>
        <h2 class="bb-reactions-heading">▸ <?= e($g['groep']) ?></h2>
        <?php foreach ($g['items'] as $item): ?>
            <details class="bb-faq-item">
                <summary><?= e($item['vraag']) ?></summary>
                <div class="bb-faq-body"><?= format_bbcode($item['antwoord']) ?></div>
            </details>
        <?php endforeach; ?>
    <?php endforeach; ?>
</section>

<?php render_page_end(); ?>
