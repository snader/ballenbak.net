<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$linkies = get_linkies();
render_page_start('Linke linkies', 'linkies');
?>

<section class="bb-block">
    <?= render_section_header('Linke linkies (' . count($linkies) . ')') ?>
    <p class="bb-muted" style="font-size:12.5px;margin-top:0;">
        Een greep uit de historische links die op de oude Ballenbak.net stonden. Let op: sommige externe sites uit 2006 bestaan mogelijk niet meer.
    </p>
    <ul class="bb-headline-list">
        <?php foreach ($linkies as $l): ?>
            <?php $href = safe_url($l['link']); if (!$href) continue; ?>
            <li style="padding:5px 0;border-bottom:1px solid #eef0f6;">
                <?= render_smilie_svg('w(*') ?>
                <a href="<?= e($href) ?>"<?= $l['newbrowser'] === 'y' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><strong><?= e($l['linknaam']) ?></strong></a>
                <span class="bb-comment-count">— <?= e($href) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<?php render_page_end(); ?>
