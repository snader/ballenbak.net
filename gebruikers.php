<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);

if ($id > 0) {
    $u = get_public_user_by_id($id);
    if (!$u) {
        http_response_code(404);
        render_page_start('Bal niet gevonden', 'gebruikers');
        echo render_section_header('Niet gevonden');
        echo '<p>Deze bal staat niet in de Ballenbak.</p>';
        render_page_end();
        exit;
    }

    $recentNews = get_news_archive(['author_id' => $id], 15, 0)['items'];
    $homepage = safe_url($u['homepage'] ?? '');
    render_page_start('Bal: ' . $u['nickname'], 'gebruikers');
    ?>
    <section class="bb-block">
        <p style="font-size:12px;margin:0 0 8px 0;"><a href="<?= e(url('gebruikers.php')) ?>">« Alle ballen</a></p>
        <?= render_section_header('Ballenkaart van ' . $u['nickname']) ?>

        <div class="bb-profile-card">
            <dl class="bb-profile-dl">
                <dt>Nickname</dt>
                <dd>
                    <strong><?= e($u['nickname']) ?></strong>
                    <?php if ($u['rang'] === 'a'): ?><span class="bb-badge bb-badge-admin">admin</span><?php endif; ?>
                    <?php if ($u['rang'] === 'u'): ?><span class="bb-badge bb-badge-editor">redacteur</span><?php endif; ?>
                    <?php if ((int) $u['actief'] === 1): ?>
                        <span class="bb-badge bb-badge-active">actief</span>
                    <?php else: ?>
                        <span class="bb-badge bb-badge-inactive">slapend account</span>
                    <?php endif; ?>
                </dd>
                <dt>Rang</dt>
                <dd><?= e(user_rang_label($u['rang'])) ?></dd>
                <?php if (!empty($u['woonplaats'])): ?>
                    <dt>Woonplaats</dt>
                    <dd><?= e($u['woonplaats']) ?></dd>
                <?php endif; ?>
                <?php if (!empty($u['geboortejaar']) && $u['geboortejaar'] !== '0'): ?>
                    <dt>Geboortejaar</dt>
                    <dd><?= e($u['geboortejaar']) ?></dd>
                <?php endif; ?>
                <?php if (!empty($u['geslacht'])): ?>
                    <dt>Geslacht</dt>
                    <dd><?= e($u['geslacht']) ?></dd>
                <?php endif; ?>
                <?php $foodLabel = eetvoorkeur_label($u['eetvoorkeur'] ?? ''); ?>
                <?php if ($foodLabel !== ''): ?>
                    <dt>Wat eet je?</dt>
                    <dd><?= e($foodLabel) ?></dd>
                <?php endif; ?>
                <?php if ($homepage !== null && $u['zichtbaar'] === 'y'): ?>
                    <dt>Homepage</dt>
                    <dd><a href="<?= e($homepage) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e($homepage) ?></a></dd>
                <?php endif; ?>
                <dt>Ponaties (reacties)</dt>
                <dd><?= (int) $u['totaal'] ?></dd>
                <dt><?= e(ucfirst(ballen_noun($u['eetvoorkeur'] ?? '', true))) ?></dt>
                <dd>
                    <?php
                    $profileBallen = (int) ($u['ballen'] ?? 1);
                    $meatballUrl = resolve_local_asset_url('images', 'meatball1.png') ?: url('assets/images/meatball1.png');
                    ?>
                    <?php if ($profileBallen > 0): ?>
                        <img class="bb-meatball" src="<?= e($meatballUrl) ?>" alt="" aria-hidden="true">
                    <?php endif; ?>
                    <strong><?= $profileBallen ?></strong>
                </dd>
                <dt>Nieuwsberichten</dt>
                <dd><?= (int) $u['aantal_nieuws'] ?> <a href="<?= e(url('archief.php', ['auteur' => $id])) ?>">(bekijk alle)</a></dd>
                <dt>Krachttermen</dt>
                <dd><?= (int) $u['aantal_krachttermen'] ?></dd>
                <?php if (!empty($u['opmerking'])): ?>
                    <dt>Opmerking</dt>
                    <dd><?= format_bbcode($u['opmerking']) ?></dd>
                <?php endif; ?>
            </dl>
        </div>

        <?php if (!empty($recentNews)): ?>
            <h2 class="bb-reactions-heading">▸ Recente nieuwsberichten van <?= e($u['nickname']) ?></h2>
            <?= render_headlines_grouped($recentNews) ?>
        <?php endif; ?>
    </section>
    <?php
    render_page_end();
    exit;
}

$users = get_public_users(300);
$activeCount = count(array_filter($users, static fn(array $u): bool => (int) $u['actief'] === 1));
render_page_start('Ballen (gebruikers)', 'gebruikers');
?>

<section class="bb-block">
    <?= render_section_header('Alle ballen in de bak (' . count($users) . ')') ?>
    <p class="bb-muted" style="font-size:12.5px;margin-top:0;">
        Momenteel zijn <strong><?= $activeCount ?></strong> van de <strong><?= count($users) ?></strong> historische accounts actief.
        Heb je nog een oud account uit 2001–2007? <a href="<?= e(url('activeer.php')) ?>"><strong>Activeer het hier opnieuw!</strong></a>
    </p>

    <div class="bb-table-wrap">
        <table class="bb-table">
            <thead>
                <tr>
                    <th>Nickname</th>
                    <th>Status</th>
                    <th>Woonplaats</th>
                    <th>Nieuws</th>
                    <th>Krachttermen</th>
                    <th>Ponaties</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('gebruikers.php', ['id' => (int) $u['ID']])) ?>"><strong><?= e($u['nickname']) ?></strong></a>
                            <?php if ($u['rang'] === 'a'): ?><span class="bb-badge bb-badge-admin">admin</span><?php endif; ?>
                            <?php if ($u['rang'] === 'u'): ?><span class="bb-badge bb-badge-editor">red</span><?php endif; ?>
                        </td>
                        <td>
                            <?php if ((int) $u['actief'] === 1): ?>
                                <span class="bb-badge bb-badge-active">actief</span>
                            <?php else: ?>
                                <span class="bb-badge bb-badge-inactive">slapend</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($u['woonplaats'] !== '' ? $u['woonplaats'] : '—') ?></td>
                        <td><?= (int) $u['aantal_nieuws'] ?></td>
                        <td><?= (int) $u['aantal_krachttermen'] ?></td>
                        <td><?= (int) $u['totaal'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php render_page_end(); ?>
