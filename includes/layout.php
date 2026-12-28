<?php
declare(strict_types=1);

/**
 * Hoofdlayout: klassieke Ballenbak.net portal, opgebouwd met modern responsive
 * CSS Grid en mobiele navigatie.
 */

function render_page_start(string $title, string $activeNav = 'home', array $meta = []): void
{
    $siteName = (string) app_config('app.name', 'Ballenbak.net');
    $tagline = (string) app_config('app.tagline', 'Onzin met een verlengsnoer');
    $fullTitle = $title === '' ? $siteName . ' — ' . $tagline : $title . ' · ' . $siteName;
    $description = trim((string) ($meta['description'] ?? ($title === ''
        ? 'Ballen, nieuws, krachttermen, recensies en andere Nederlandse onzin uit het Ballenbak.net archief.'
        : $title . ' — ' . $tagline . ' op ' . $siteName)));
    $description = mb_substr($description, 0, 160, 'UTF-8');
    $robots = trim((string) ($meta['robots'] ?? 'index,follow,max-image-preview:large'));
    $publicUrl = rtrim((string) app_config('app.public_url', ''), '/');
    if ($publicUrl === '') {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $publicUrl = ($isHttps ? 'https://' : 'http://') . (string) ($_SERVER['HTTP_HOST'] ?? 'ballenbak.net');
    }
    $canonicalPath = current_request_path();
    $canonical = rtrim($publicUrl, '/') . ($canonicalPath === '/' ? '/' : '/' . ltrim($canonicalPath, '/'));
    $jsonName = $title === '' ? $siteName : $title;
    $structuredData = [
        '@context' => 'https://schema.org',
        '@type' => $activeNav === 'home' ? 'WebSite' : 'WebPage',
        'name' => $jsonName,
        'description' => $description,
        'url' => $canonical,
    ];
    if ($activeNav === 'home') {
        $structuredData['publisher'] = [
            '@type' => 'Organization',
            'name' => $siteName,
            'url' => rtrim($publicUrl, '/') . '/',
        ];
    }
    $user = current_user();

    $navItems = [
        'home' => ['Voorpagina', url('index.php')],
        'archief' => ['Nieuwsarchief', url('archief.php')],
        'krachttermen' => ['Krachttermen', url('krachttermen.php')],
        'onderschriften' => ['Onderschriften', url('onderschriften.php')],
        'mededelingen' => ['Mededelingen', url('mededelingen.php')],
        'recensies' => ['Recensies', url('recensies.php')],
        'gebruikers' => ['Ballen', url('gebruikers.php')],
        'linkies' => ['Linkies', url('linkies.php')],
        'faq' => ['FAQ', url('faq.php')],
    ];
    ?><!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($description) ?>">
    <meta name="robots" content="<?= e($robots) ?>">
    <link rel="canonical" href="<?= e($canonical) ?>">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="nl_NL">
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:title" content="<?= e($fullTitle) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="<?= e($fullTitle) ?>">
    <meta name="twitter:description" content="<?= e($description) ?>">
    <link rel="sitemap" type="application/xml" href="<?= e(rtrim($publicUrl, '/') . '/sitemap.xml') ?>">
    <script type="application/ld+json"><?= json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($fullTitle) ?></title>
    <?php $cssVer = (int) @filemtime(dirname(__DIR__) . '/assets/css/ballenbak.css'); ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/ballenbak.css', ['v' => $cssVer])) ?>">
</head>
<body>
<div class="bb-shell">
    <header class="bb-topbar">
        <div class="bb-brand-strip">
            <a href="<?= e(url('index.php')) ?>" class="bb-logo">
                <span class="bb-logo-name">Ballenbak<span class="bb-logo-tld">.net</span></span>
                <span class="bb-logo-star" aria-hidden="true">★</span>
                <span class="bb-logo-tagline"><?= e($tagline) ?></span>
            </a>
            <button type="button" class="bb-mobile-toggle" id="js-mobile-toggle" aria-label="Menu openen" aria-expanded="false">
                ☰ Menu
            </button>
        </div>
<!-- SPONSOR / RECLAME -->
        <div class="bb-sponsor-banner" aria-label="Sponsor"></div>
    </header>

    <nav class="bb-topnav" id="js-topnav" aria-label="Hoofdnavigatie">
        <ul class="bb-topnav-list">
            <?php foreach ($navItems as $key => [$label, $href]): ?>
                <li><a href="<?= e($href) ?>" class="<?= $activeNav === $key ? 'is-active' : '' ?>"><?= e($label) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <div class="bb-topnav-auth">
            <?php if ($user !== null): ?>
                <a href="<?= e(url('profiel.php')) ?>" class="bb-nav-user">● <?= e($user['nickname']) ?></a>
                <a href="<?= e(url('login.php', ['logout' => 1])) ?>">Uitloggen</a>
            <?php else: ?>
                <a href="<?= e(url('login.php')) ?>">Inloggen</a>
                <a href="<?= e(url('activeer.php')) ?>">Oud account?</a>
            <?php endif; ?>
        </div>
    </nav>

    <div class="bb-layout">
        <?php render_left_sidebar(); ?>
        <main class="bb-main" id="content">
            <?php foreach (get_flashes() as $fl): ?>
                <div class="bb-alert bb-alert-<?= e($fl['type']) ?>"><?= e($fl['message']) ?></div>
            <?php endforeach; ?>
<?php
}

function render_left_sidebar(): void
{
    $news = get_latest_news((int) app_config('app.sidebar_news_count', 10));
    $reactions = get_latest_reactions((int) app_config('app.sidebar_reactions_count', 20));
    $krachttermen = get_latest_krachttermen((int) app_config('app.sidebar_krachttermen_count', 10));
    $mededelingen = get_latest_mededelingen((int) app_config('app.sidebar_mededelingen_count', 10));
    $query = trim((string) ($_GET['q'] ?? ''));
    ?>
        <aside class="bb-sidebar-left" aria-label="Recente updates">
            <section class="bb-mini-list-block">
                <h2 class="bb-mini-heading"><a href="<?= e(url('archief.php')) ?>">Laatste nieuws</a></h2>
                <ul class="bb-mini-list">
                    <?php foreach ($news as $n): ?>
                        <li>
                            <span class="bb-mini-date"><?= e(format_date_dm($n['datum'])) ?></span>
                            <a href="<?= e(url('nieuws.php', ['id' => (int) $n['ID']])) ?>"><?= e(snippet($n['kop'], 42)) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <section class="bb-mini-list-block">
                <h2 class="bb-mini-heading">Laatste reacties</h2>
                <ul class="bb-mini-list">
                    <?php $previousReactionDate = null; ?>
                    <?php foreach ($reactions as $r): ?>
                        <?php
                        $reactionDate = substr((string) $r['datum'], 0, 10);
                        if ($reactionDate !== $previousReactionDate):
                        ?>
                            <li class="bb-mini-date-separator" role="separator">
                                <span><?= e(relative_date_label($reactionDate)) ?></span>
                            </li>
                        <?php endif; ?>
                        <?php $previousReactionDate = $reactionDate; ?>
                        <?php $timeTxt = trim((string) $r['tijd']) !== '' ? trim((string) $r['tijd']) : '—'; ?>
                        <li>
                            <span class="bb-mini-date"><?= e($timeTxt) ?></span>
                            <a href="<?= e(reaction_target_url((string) $r['onderdeel'], (int) $r['onderdeelID']) . '#r-' . (int) $r['ID']) ?>"><?= e(snippet($r['reactie'], 42)) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <section class="bb-mini-list-block">
                <h2 class="bb-mini-heading"><a href="<?= e(url('krachttermen.php')) ?>">Krachttermen</a></h2>
                <ul class="bb-mini-list">
                    <?php foreach ($krachttermen as $k): ?>
                        <li>
                            <span class="bb-mini-date"><?= e(format_date_dm($k['datum'])) ?></span>
                            <a href="<?= e(url('krachttermen.php', ['id' => (int) $k['ID']])) ?>"><?= e(snippet($k['krachtterm'], 40)) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <section class="bb-mini-list-block">
                <h2 class="bb-mini-heading"><a href="<?= e(url('mededelingen.php')) ?>">Mededelingen</a></h2>
                <ul class="bb-mini-list">
                    <?php foreach ($mededelingen as $m): ?>
                        <li>
                            <span class="bb-mini-date"><?= e(format_date_dm($m['datum'])) ?></span>
                            <a href="<?= e(url('mededelingen.php', ['id' => (int) $m['ID']])) ?>"><?= e(snippet($m['kop'], 40)) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <section class="bb-search-widget">
                <form action="<?= e(url('zoeken.php')) ?>" method="get" class="bb-search-form">
                    <input type="search" name="q" value="<?= e($query) ?>" placeholder="Zoeken..." aria-label="Zoek in Ballenbak.net">
                    <button type="submit" class="bb-btn bb-btn-sm">Zoek!</button>
                </form>
            </section>
        </aside>
<?php
}

function render_right_sidebar(): void
{
    $poll = get_active_poll();
    $linkies = get_linkies();
    $user = current_user();
    $stats = get_site_stats();
    ?>
        <aside class="bb-sidebar-right" aria-label="Peiling en extra's">
            <section class="bb-sidebox">
                <?= render_section_header('Peiling', '') ?>
                <div class="bb-sidebox-body">
                    <?= render_poll_widget($poll) ?>
                </div>
            </section>

            <section class="bb-sidebox">
                <?= render_section_header('Account', '') ?>
                <div class="bb-sidebox-body bb-account-box">
                    <?php if ($user !== null): ?>
                        <p class="bb-account-hi">Hoi <strong><?= e($user['nickname']) ?></strong>!</p>
                        <ul class="bb-plain-links">
                            <li>▸ <a href="<?= e(url('profiel.php')) ?>">Mijn profiel</a></li>
                            <li>▸ <a href="<?= e(url('gebruikers.php', ['id' => (int) $user['ID']])) ?>">Mijn ballenkaart</a></li>
                            <li>▸ <a href="<?= e(url('login.php', ['logout' => 1])) ?>">Uitloggen</a></li>
                        </ul>
                    <?php else: ?>
                        <form method="post" action="<?= e(url('login.php')) ?>" class="bb-mini-login">
                            <?= csrf_field() ?>
                            <input type="hidden" name="next" value="<?= e($_SERVER['REQUEST_URI'] ?? '/') ?>">
                            <input type="text" name="identifier" placeholder="Nickname / e-mail" required>
                            <input type="password" name="password" placeholder="Wachtwoord" required>
                            <button type="submit" class="bb-btn bb-btn-sm bb-btn-primary">Log in</button>
                        </form>
                        <p class="bb-mini-links">
                            <a href="<?= e(url('register.php')) ?>">Registreren</a> ·
                            <a href="<?= e(url('activeer.php')) ?>">Oud account?</a>
                        </p>
                    <?php endif; ?>
                </div>
            </section>

            <section class="bb-sidebox">
                <?= render_section_header('Meellijst', '') ?>
                <div class="bb-sidebox-body">
                    <p class="bb-side-copy">Nog geen lid van de Ballenbak.net meellijst?</p>
                    <form method="post" action="<?= e(url('api/meellijst.php')) ?>" class="js-meellijst-form bb-meellijst-form">
                        <?= csrf_field() ?>
                        <label for="ml-email" class="bb-sr-only">E-mail</label>
                        <input id="ml-email" type="email" name="email" placeholder="E-mailadres" required>
                        <button type="submit" class="bb-btn bb-btn-sm">Aanmelden</button>
                        <div class="bb-form-status js-meellijst-status" role="status" aria-live="polite"></div>
                    </form>
                </div>
            </section>

            <section class="bb-sidebox">
                <?= render_section_header('Linke linkies', '') ?>
                <div class="bb-sidebox-body">
                    <ul class="bb-plain-links">
                        <?php foreach (array_slice($linkies, 0, 7) as $l): ?>
                            <?php $href = safe_url($l['link']); if (!$href) continue; ?>
                            <li>▸ <a href="<?= e($href) ?>"<?= $l['newbrowser'] === 'y' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($l['linknaam']) ?></a></li>
                        <?php endforeach; ?>
                        <li>▸ <a href="<?= e(url('linkies.php')) ?>"><em>Alle linkies…</em></a></li>
                    </ul>
                </div>
            </section>

            <section class="bb-sidebox">
                <?= render_section_header('Archiefcijfers', '') ?>
                <div class="bb-sidebox-body bb-stats-box">
                    <div><span>Nieuwsberichten</span><strong><?= number_format($stats['nieuws'], 0, ',', '.') ?></strong></div>
                    <div><span>Reacties</span><strong><?= number_format($stats['reacties'], 0, ',', '.') ?></strong></div>
                    <div><span>Krachttermen</span><strong><?= number_format($stats['krachttermen'], 0, ',', '.') ?></strong></div>
                    <div><span>Onderschriften</span><strong><?= number_format($stats['onderschriften'], 0, ',', '.') ?></strong></div>
                    <div><span>Ballen (users)</span><strong><?= number_format($stats['users'], 0, ',', '.') ?></strong></div>
                </div>
            </section>
        </aside>
<?php
}

function render_page_end(): void
{
    ?>
        </main>
    </div>

    <footer class="bb-footer">
        <div class="bb-footer-links">
            <a href="<?= e(url('faq.php', ['tekst' => 'disclaimer'])) ?>">Disclaimer</a> ·
            <a href="<?= e(url('faq.php', ['tekst' => 'voorwaarden'])) ?>">Voorwaarden</a> ·
            <a href="<?= e(url('faq.php', ['tekst' => 'privacy'])) ?>">Privacy</a> ·
            <a href="<?= e(url('faq.php', ['tekst' => 'hulp'])) ?>">Hulp</a> ·
            <a href="<?= e(url('faq.php')) ?>">FAQ</a> ·
            <a href="<?= e(url('gebruikers.php')) ?>">Ballen</a> ·
            <a href="<?= e(url('archief.php')) ?>">Volledig archief</a>
        </div>
        <div class="bb-footer-copy">
            <strong>Ballenbak.net</strong> — onzin met een verlengsnoer · Historisch archief (2001–2007) en 50ers geneuzel.
        </div>
    </footer>
</div>

<?php $dialogUser = current_user(); ?>
<?php if ($dialogUser !== null && ($dialogUser['rang'] === 'a' || (int) ($dialogUser['ballen'] ?? 0) >= 25)): ?>
<dialog id="js-confirm-dialog" class="bb-dialog" aria-labelledby="js-confirm-title">
    <div class="bb-dialog-header">
        <span id="js-confirm-title">Bevestiging</span>
    </div>
    <div class="bb-dialog-body">
        <p id="js-confirm-message" class="bb-dialog-message">Weet je zeker dat je dit wilt verwijderen?</p>
        <div class="bb-dialog-actions">
            <button type="button" class="bb-btn" id="js-confirm-cancel">Annuleren</button>
            <button type="button" class="bb-btn bb-btn-danger" id="js-confirm-ok">Ja, verwijderen</button>
        </div>
    </div>
</dialog>
<?php endif; ?>

<?php $jsVer = (int) @filemtime(dirname(__DIR__) . '/assets/js/ballenbak.js'); ?>
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="<?= e(url('assets/js/ballenbak.js', ['v' => $jsVer])) ?>"></script>
</body>
</html>
<?php
}
