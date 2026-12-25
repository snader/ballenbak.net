<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);

if ($id > 0) {
    $item = get_mededeling_by_id($id);
    if (!$item) {
        http_response_code(404);
        render_page_start('Mededeling niet gevonden', 'mededelingen');
        echo render_section_header('Niet gevonden');
        echo '<p>Deze mededeling bestaat niet.</p>';
        render_page_end();
        exit;
    }
    $reactions = get_reactions('g', $id);
    render_page_start((string) $item['kop'], 'mededelingen');
    ?>
    <article class="bb-block">
        <p style="font-size:12px;margin:0 0 6px 0;"><a href="<?= e(url('mededelingen.php')) ?>">« Alle huishoudelijke mededelingen</a></p>
        <h1 class="bb-article-title"><?= e($item['kop']) ?></h1>
        <div class="bb-article-meta">
            <?= render_smilie_svg('c(*') ?>
            <span>
                Ponatie door <a href="<?= e(url('gebruikers.php', ['id' => (int) $item['schrijverID']])) ?>"><strong><?= e($item['schrijver']) ?></strong></a>
                - <?= e(format_date_nl($item['datum'], false, true)) ?>
                <span class="bb-badge bb-badge-status"><?= e(frontpage_status_label((int) $item['status'])) ?></span>
            </span>
        </div>
        <div class="bb-article-body">
            <?= format_bbcode($item['nieuws']) ?>
        </div>
        <?= render_archive_disclaimer($item['datum'] ?? null) ?>
    </article>

    <?= render_reactions_section('g', $id, $reactions, (string) ($item['datum'] ?? '')) ?>
    <?php
    render_page_end();
    exit;
}

$statusFilter = isset($_GET['status']) && $_GET['status'] !== '' ? (int) $_GET['status'] : null;
$items = get_latest_mededelingen(200, $statusFilter);
render_page_start('Huishoudelijke mededelingen', 'mededelingen');
?>

<section class="bb-block">
    <?= render_section_header('Huishoudelijke mededelingen & columns (' . count($items) . ')') ?>

    <form method="get" action="<?= e(url('mededelingen.php')) ?>" class="bb-filter-bar">
        <div class="bb-filter-field">
            <label for="m-status">Soort</label>
            <select id="m-status" name="status">
                <option value="">Alle soorten</option>
                <?php for ($s = 0; $s <= 3; $s++): ?>
                    <option value="<?= $s ?>"<?= $statusFilter === $s ? ' selected' : '' ?>><?= e(frontpage_status_label($s)) ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <button type="submit" class="bb-btn bb-btn-primary bb-btn-sm">Filteren</button>
    </form>

    <div class="bb-table-wrap">
        <table class="bb-table">
            <thead>
                <tr>
                    <th>Datum</th>
                    <th>Titel</th>
                    <th>Soort</th>
                    <th>Door</th>
                    <th>Reacties</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $m): ?>
                    <tr>
                        <td style="white-space:nowrap;"><?= e(format_date_nl($m['datum'], true, true)) ?></td>
                        <td><a href="<?= e(url('mededelingen.php', ['id' => (int) $m['ID']])) ?>"><strong><?= e($m['kop']) ?></strong></a></td>
                        <td><span class="bb-badge bb-badge-status"><?= e(frontpage_status_label((int) $m['status'])) ?></span></td>
                        <td><a href="<?= e(url('gebruikers.php', ['id' => (int) $m['schrijverID']])) ?>"><?= e($m['schrijver']) ?></a></td>
                        <td><?= (int) $m['reacties'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php render_page_end(); ?>
