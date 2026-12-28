<?php
declare(strict_types=1);

/**
 * Herbruikbare HTML view-helpers.
 */

function render_section_header(string $title, ?string $rightHtml = null): string
{
    $right = $rightHtml !== null
        ? $rightHtml
        : '<span class="bb-sec-icon" aria-hidden="true">≡</span>';
    return '<div class="bb-sec-header"><span class="bb-sec-title">' . e($title) . '</span>' . $right . '</div>';
}

/**
 * Headlines gegroepeerd per dag (zoals in screenshots 3, 4 en 5!).
 */
function render_headlines_grouped(array $items): string
{
    if (empty($items)) {
        return '<p class="bb-muted">Geen nieuwsberichten gevonden.</p>';
    }

    $groups = [];
    foreach ($items as $item) {
        $d = (string) ($item['datum'] ?? '');
        $groups[$d][] = $item;
    }

    $html = '';
    foreach ($groups as $datum => $rows) {
        $label = format_date_nl($datum, false, (substr($datum, 0, 4) !== '2003' ? true : true));
        $html .= '<div class="bb-day-group">';
        $html .= '<h3 class="bb-day-heading">▸ Headlines van ' . e($label) . '</h3>';
        $html .= '<ul class="bb-headline-list">';
        foreach ($rows as $row) {
            $id = (int) $row['ID'];
            $reacties = (int) ($row['reacties'] ?? 0);
            $icon = news_item_icon(
                $id,
                $reacties,
                isset($row['icoon']) ? (string) $row['icoon'] : null,
                (string) ($row['kop'] ?? '')
            );
            $html .= '<li>';
            $html .= $icon . ' ';
            $html .= '<a href="' . e(url('nieuws.php', ['id' => $id])) . '">' . e($row['kop']) . '</a>';
            $html .= ' <span class="bb-comment-count">(' . $reacties . ')</span>';
            $html .= '</li>';
        }
        $html .= '</ul>';
        $html .= '</div>';
    }
    return $html;
}

/**
 * Onderschriftfoto of elegante retro-placeholder wanneer het originele .jpg bestand nog ontbreekt.
 */
function render_onderschrift_media(array $foto, string $extraClass = ''): string
{
    $filename = basename((string) ($foto['foto'] ?? ''));
    $resolvedUrl = $filename !== '' ? resolve_local_asset_url('images/onderschriften', $filename) : null;
    if ($resolvedUrl !== null) {
        return '<img class="bb-caption-img ' . e($extraClass) . '" src="' . e($resolvedUrl) . '" alt="Onderschriftfoto ' . e($filename) . '" loading="lazy">';
    }

    $datum = format_date_nl($foto['datum'] ?? '', true, true);
    $bron = trim((string) ($foto['bron'] ?? ''));
    $bronTxt = $bron !== '' ? ' · Bron: ' . $bron : '';

    return '<div class="bb-caption-placeholder ' . e($extraClass) . '">'
        . '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">'
        . '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="12" cy="12" r="3.5"/><path d="M8 5l1.5-2h5L16 5"/>'
        . '</svg>'
        . '<div class="bb-ph-name">' . e($filename !== '' ? $filename : 'archief-foto') . '</div>'
        . '<div class="bb-ph-meta">' . e($datum . $bronTxt) . '</div>'
        . '</div>';
}

/**
 * Render één onderschrift (eventueel als prominente krantenkop voor de nieuwste inzending).
 */
function render_onderschrift_item(array $o, bool $isHeadline = false): string
{
    $id = (int) ($o['ID'] ?? 0);
    $datum = format_date_nl($o['datum'] ?? '', true, true);
    $tijd = trim((string) ($o['tijd'] ?? ''));
    $tijdHtml = ($tijd !== '' && $tijd !== '00:00') ? ' · ' . e($tijd) : '';
    $author = e((string) ($o['schrijver'] ?? 'Anoniem'));
    $tekst = e((string) ($o['reactie'] ?? ''));

    $deleteBtn = '';
    if (is_admin() && $id > 0) {
        $deleteBtn = '<button type="button" class="bb-delete-btn js-delete-caption" data-id="' . $id . '" title="Verwijder dit onderschrift (admin)">Verwijder</button>';
    }

    if ($isHeadline) {
        return '<article class="bb-newspaper-headline js-caption-item" data-id="' . $id . '" data-schrijver="' . $author . '" data-datum="' . e($datum) . '" data-tijd="' . e(($tijd !== '' && $tijd !== '00:00') ? $tijd : '') . '" data-tekst="' . $tekst . '">'
            . '<div class="bb-nw-kicker">Laatste krantenkop</div>'
            . '<h3 class="bb-nw-title">' . $tekst . '</h3>'
            . '<div class="bb-nw-byline">Door <strong>' . $author . '</strong> — ' . e($datum) . $tijdHtml . ($deleteBtn !== '' ? ' ' . $deleteBtn : '') . '</div>'
            . '</article>';
    }

    return '<article class="bb-reaction js-caption-item" data-id="' . $id . '">'
        . '<div class="bb-reaction-meta"><span>Door ' . $author . ' - ' . e($datum) . $tijdHtml . '</span>' . $deleteBtn . '</div>'
        . '<div class="bb-reaction-body"><strong>"' . $tekst . '"</strong></div>'
        . '</article>';
}

/**
 * Mini-disclaimer voor historische berichten ouder dan 2027.
 */
function render_archive_disclaimer(?string $datum, bool $force = false): string
{
    $dateStr = trim((string) ($datum ?? ''));
    if ($dateStr === '' && !$force) {
        return '';
    }
    $year = (int) substr($dateStr, 0, 4);
    if (!$force && $year >= 2027) {
        return '';
    }

    $disclaimerUrl = url('faq.php', ['tekst' => 'disclaimer']);
    return '<aside class="bb-archive-disclaimer" aria-label="Archiefdisclaimer">'
        . '<strong>Let op:</strong> dit bericht stamt uit het archief van Ballenbak.net (2001–2007). '
        . 'Het internet was toen een andere tijd en de makers en plaatsers staan lang niet altijd meer achter deze oude teksten, grappen of meningen. '
        . 'Toch blijft het hier staan als historisch erfgoed—al was het maar zodat de toekomstige mensheid iets heeft om over te zuchten. '
        . 'Lees voor de spelregels (en de waarschuwing over kerncentrales) onze '
        . '<a href="' . e($disclaimerUrl) . '">volledige disclaimer</a>.'
        . '</aside>';
}

/**
 * Categorie-/onderwerpafbeelding voor `nieuws.afb` en `recencies.afb` uit assets/images/c/.
 */
function render_category_image(?string $afb): string
{
    $name = trim((string) ($afb ?? ''));
    if ($name === '') {
        return '';
    }
    $resolved = null;
    foreach ([$name, $name . '.jpg', $name . '.gif', $name . '.png'] as $cand) {
        $resolved = resolve_local_asset_url('images/c', $cand);
        if ($resolved !== null) {
            break;
        }
    }
    if ($resolved === null) {
        return '';
    }
    return '<img class="bb-inline-img bb-img-right bb-cat-img" src="' . e($resolved) . '" alt="' . e($name) . '" loading="lazy">';
}

/**
 * Render één reactie (gebruikt door zowel PHP pagina's als AJAX response).
 */
function render_single_reaction(array $r, bool $allowQuote = true): string
{
    $id = (int) ($r['ID'] ?? 0);
    $sourceTable = (($r['bron_tabel'] ?? 'reacties') === 'archief_reacties') ? 'archief_reacties' : 'reacties';
    $score = (int) ($r['ballen'] ?? 1);
    $user = current_user();
    $canModerate = $user !== null
        && ($user['rang'] === 'a' || (int) ($user['ballen'] ?? 0) >= 25);
    $ownModeration = null;
    if ($canModerate && $id > 0) {
        $stmt = db()->prepare(
            'SELECT punten FROM reactie_moderaties WHERE bron = ? AND reactieID = ? AND moderatorID = ? LIMIT 1'
        );
        $stmt->execute([$sourceTable, $id, (int) $user['ID']]);
        $ownRow = $stmt->fetchColumn();
        $ownModeration = $ownRow === false ? null : (int) $ownRow;
    }
    $rawAuthor = trim((string) ($r['schrijver'] ?? 'Anoniem'));
    $userId = isset($r['schrijverID']) && $r['schrijverID'] !== null ? (int) $r['schrijverID'] : 0;
    $authorHtml = $userId > 0
        ? '<a href="' . e(url('gebruikers.php', ['id' => $userId])) . '" class="bb-author-link">' . e($rawAuthor) . '</a>'
        : '<span class="bb-author-guest">' . e($rawAuthor) . '</span>';

    $rangBadge = '';
    if (!empty($r['user_rang']) && $r['user_rang'] === 'a') {
        $rangBadge = ' <span class="bb-badge bb-badge-admin" title="Opperbal">admin</span>';
    } elseif (!empty($r['user_rang']) && $r['user_rang'] === 'u') {
        $rangBadge = ' <span class="bb-badge bb-badge-editor" title="Redacteur">red</span>';
    }

    $datum = format_date_nl($r['datum'] ?? '', false, true);
    $tijd = trim((string) ($r['tijd'] ?? ''));
    $tijdHtml = ($tijd !== '' && $tijd !== '00:00') ? ' · ' . e($tijd) : '';

    $actions = '';
    if ($allowQuote) {
        $quoteText = prepare_quote_text($rawAuthor, (string) ($r['reactie'] ?? ''));
        $actions .= '<button type="button" class="bb-quote-btn" data-quote="' . e($quoteText) . '" title="Citeer deze reactie">Citeer</button>';
    }
    if (is_admin() && $id > 0) {
        $trashSvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . '<path d="M3 6h18"/>'
            . '<path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/>'
            . '<path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>'
            . '<path d="M10 11v6"/>'
            . '<path d="M14 11v6"/>'
            . '</svg>';
        $actions .= '<button type="button" class="bb-delete-btn bb-delete-btn-icon js-delete-reaction" data-id="' . $id . '" data-bron="' . e($sourceTable) . '" title="Verwijder deze reactie (admin)" aria-label="Verwijder deze reactie">' . $trashSvg . '</button>';
    }
    $moderationHtml = '';
    if ($canModerate && $id > 0) {
        $moderationHtml = '<span class="bb-moderation" aria-label="Moderatie"><select class="bb-moderate-select js-moderate-reaction"'
            . ' data-id="' . $id . '" data-bron="' . e($sourceTable) . '" data-prev-points="' . (int) ($ownModeration ?? 0) . '" title="Moderatie">';
        foreach ([-2, -1, 0, 1, 2] as $points) {
            $label = $points > 0 ? '+' . $points : (string) $points;
            $selected = ($ownModeration === $points || ($ownModeration === null && $points === 0)) ? ' selected' : '';
            $moderationHtml .= '<option value="' . $points . '"' . $selected . '>' . $label . '</option>';
        }
        $moderationHtml .= '</select></span>';
    }
    $actions .= $moderationHtml;
    $actionsHtml = $actions !== '' ? '<span class="bb-reaction-actions">' . $actions . '</span>' : '';

    $negative = $score < 0;
    $collapsedToggle = $negative
        ? '<button type="button" class="bb-negative-toggle js-negative-toggle" aria-expanded="false">Reactie tonen</button>'
        : '';
    $meatballUrls = [
        resolve_local_asset_url('images', 'meatball1.png') ?: url('assets/images/meatball1.png'),
        resolve_local_asset_url('images', 'meatball2.png') ?: url('assets/images/meatball2.png'),
    ];
    $visibleBalls = min(max($score, 0), 3);
    $ballHtml = $score > 3 ? '<span class="bb-over-three">&gt;</span>' : '';
    $ballTitle = $score . ' balletje' . ($score === 1 ? '' : 's');
    for ($i = 0; $i < $visibleBalls; $i++) {
        $meatballUrl = $meatballUrls[random_int(0, 1)];
        $ballHtml .= '<img class="bb-meatball" src="' . e($meatballUrl) . '" alt="" aria-hidden="true" title="' . e($ballTitle) . '">';
    }
    $scoreHtml = $score > 0
        ? '<span class="bb-reaction-balls js-reaction-balls" title="' . e($ballTitle) . '">' . $ballHtml . '</span>'
        : '';

    return '<article class="bb-reaction' . ($negative ? ' is-negative-collapsed' : '') . '" id="r-' . $id . '" data-score="' . $score . '" data-bron="' . e($sourceTable) . '">'
        . '<header class="bb-reaction-meta">'
        . '<span>Reactie door ' . $authorHtml . $rangBadge . ' - ' . e($datum) . $tijdHtml
        . ' ' . $scoreHtml . '</span>'
        . $actionsHtml
        . '</header>'
        . $collapsedToggle
        . '<div class="bb-reaction-body"' . ($negative ? ' hidden' : '') . '>' . format_bbcode((string) ($r['reactie'] ?? '')) . '</div>'
        . '</article>';
}

/**
 * Volledige reactiesectie + reactieformulier (houdt rekening met sluiting op basis van datum).
 */
function render_reactions_section(string $onderdeel, int $onderdeelId, array $reactions, ?string $itemDate = null): string
{
    $count = count($reactions);
    $user = current_user();
    $allowGuest = (bool) app_config('app.allow_guest_reactions', false);
    $commentStatus = $itemDate !== null
        ? check_comments_open($itemDate, $reactions, 'reactie', 'reacties')
        : ['open' => true, 'reason' => ''];
    $commentsOpen = $commentStatus['open'];

    $html = '<section class="bb-reactions-wrap" id="reacties">';
    $html .= '<h2 class="bb-reactions-heading">▸ Reageer (<span class="js-reaction-count">' . $count . '</span>)</h2>';
    $html .= '<div class="bb-reactions-list" id="js-reactions-list">';
    if ($count === 0) {
        $html .= '<p class="bb-muted js-empty-reactions">' . ($commentsOpen ? 'Nog geen reacties. Wees de eerste bal die wat roept!' : 'Nog geen reacties geplaatst.') . '</p>';
    } else {
        foreach ($reactions as $r) {
            $html .= render_single_reaction($r, $commentsOpen);
        }
    }
    $html .= '</div>';

    $html .= '<div class="bb-reply-box" id="reageer">';
    if (!$commentsOpen) {
        $html .= '<h3 class="bb-reply-title">Reacties gesloten</h3>';
        $html .= '<div class="bb-alert bb-alert-info" style="margin-bottom:0;">' . e($commentStatus['reason']) . '</div>';
    } else {
        $html .= '<h3 class="bb-reply-title">Zelf een ponatie plaatsen</h3>';

        if ($user !== null || $allowGuest) {
            $html .= '<form method="post" action="' . e(url('api/reactie.php')) . '" class="js-reaction-form bb-form">';
            $html .= csrf_field();
            $html .= '<input type="hidden" name="onderdeel" value="' . e($onderdeel) . '">';
            $html .= '<input type="hidden" name="onderdeelID" value="' . $onderdeelId . '">';

            if ($user !== null) {
                $html .= '<p class="bb-form-note">Ingelogd als <strong>' . e($user['nickname']) . '</strong> · <a href="' . e(url('login.php', ['logout' => 1])) . '">uitloggen</a></p>';
            } else {
                $html .= '<div class="bb-form-row"><label for="r-naam">Naam</label><input id="r-naam" type="text" name="naam" maxlength="50" required placeholder="Jouw nickname"></div>';
            }

            $html .= render_bbcode_toolbar('js-reply-textarea');
            $html .= '<textarea id="js-reply-textarea" name="reactie" rows="5" maxlength="5000" required placeholder="Typ hier je onzinnige reactie... Gebruik gerust [b]vet[/b], [i]cursief[/i], [q]quote[/q] en smilies zoals c(* of b++!"></textarea>';
            $html .= '<div class="bb-form-actions">';
            $html .= '<button type="submit" class="bb-btn bb-btn-primary">Poneer reactie!</button>';
            $html .= '<span class="bb-form-status js-form-status" role="status" aria-live="polite"></span>';
            $html .= '</div>';
            $html .= '</form>';
        } else {
            $html .= '<div class="bb-login-prompt">'
                . '<p>Om te reageren moet je ingelogd zijn als actieve bal.</p>'
                . '<p><a class="bb-btn bb-btn-primary" href="' . e(url('login.php', ['next' => $_SERVER['REQUEST_URI'] ?? '/'])) . '">Inloggen</a> '
                . '<a class="bb-btn" href="' . e(url('activeer.php')) . '">Oud account activeren</a> '
                . '<a class="bb-btn" href="' . e(url('register.php')) . '">Nieuwe bal registreren</a></p>'
                . '</div>';
        }
    }

    $html .= '</div></section>';
    return $html;
}

/**
 * BBCode + klikbare Ballenbak smilies toolbar (gebruikt door jQuery).
 */
function render_bbcode_toolbar(string $targetId): string
{
    $html = '<div class="bb-toolbar" data-target="' . e($targetId) . '">';
    $html .= '<div class="bb-toolbar-tags">';
    foreach ([['b', 'B', 'Vet'], ['i', 'I', 'Cursief'], ['u', 'U', 'Onderstreept'], ['s', 'S', 'Doorgehaald'], ['q', 'Quote', 'Citaat'], ['act', 'Actie', 'Actieregel'], ['url', 'URL', 'Link']] as [$tag, $label, $title]) {
        $html .= '<button type="button" class="bb-tb-btn" data-tag="' . e($tag) . '" title="' . e($title) . '">' . e($label) . '</button>';
    }
    $html .= '</div>';
    $html .= '<div class="bb-toolbar-smilies">';
    foreach (smilie_picker_list() as $code) {
        $html .= '<button type="button" class="bb-sm-btn" data-code="' . e($code) . '" title="' . e($code) . '">' . render_smilie_svg($code) . '</button>';
    }
    $html .= '</div>';
    $html .= '</div>';
    return $html;
}

/**
 * Paginatie-balk.
 */
function render_pagination(array $meta, string $path, array $baseParams = []): string
{
    if ($meta['total_pages'] <= 1) {
        return '';
    }
    $cur = $meta['page'];
    $last = $meta['total_pages'];

    $html = '<nav class="bb-pagination" aria-label="Paginatie">';
    if ($cur > 1) {
        $html .= '<a href="' . e(url($path, array_merge($baseParams, ['p' => $cur - 1]))) . '">« Vorige</a>';
    }

    $start = max(1, $cur - 3);
    $end = min($last, $cur + 3);
    if ($start > 1) {
        $html .= '<a href="' . e(url($path, array_merge($baseParams, ['p' => 1]))) . '">1</a>';
        if ($start > 2) {
            $html .= '<span class="bb-page-dots">…</span>';
        }
    }
    for ($i = $start; $i <= $end; $i++) {
        if ($i === $cur) {
            $html .= '<span class="bb-page-current">' . $i . '</span>';
        } else {
            $html .= '<a href="' . e(url($path, array_merge($baseParams, ['p' => $i]))) . '">' . $i . '</a>';
        }
    }
    if ($end < $last) {
        if ($end < $last - 1) {
            $html .= '<span class="bb-page-dots">…</span>';
        }
        $html .= '<a href="' . e(url($path, array_merge($baseParams, ['p' => $last]))) . '">' . $last . '</a>';
    }

    if ($cur < $last) {
        $html .= '<a href="' . e(url($path, array_merge($baseParams, ['p' => $cur + 1]))) . '">Volgende »</a>';
    }
    $html .= '</nav>';
    return $html;
}

/**
 * Peiling widget (rechter zijbalk, werkt met en zonder jQuery AJAX).
 */
function render_poll_widget(?array $poll): string
{
    if (!$poll || empty($poll['choices'])) {
        return '<p class="bb-muted">Geen actieve peiling.</p>';
    }
    $pollId = (int) $poll['ID'];
    $total = max(1, (int) $poll['totaal_berekend']);
    $voted = !empty($_SESSION['_voted_polls'][$pollId]);
    $barColors = ['#dc2626', '#1e40af', '#0f172a', '#2563eb', '#4f46e5'];

    $html = '<div class="bb-poll-widget" id="js-poll-widget">';
    $html .= '<p class="bb-poll-question">' . e($poll['question']) . '</p>';
    $html .= '<form method="post" action="' . e(url('api/poll.php')) . '" class="js-poll-form">';
    $html .= csrf_field();
    $html .= '<input type="hidden" name="poll_id" value="' . $pollId . '">';

    foreach ($poll['choices'] as $i => $choice) {
        $pct = $poll['totaal_berekend'] > 0 ? round(($choice['votes'] / $total) * 100) : 0;
        $barWidth = max(4, min(68, (int) round($pct * 0.68)));
        $color = $barColors[$i % count($barColors)];

        $html .= '<label class="bb-poll-option">';
        $html .= '<input type="radio" name="choice" value="' . (int) $choice['index'] . '"' . ($voted ? ' disabled' : '') . ($i === 0 ? ' required' : '') . '>';
        $html .= '<span class="bb-poll-bar" style="width:' . $barWidth . 'px;background:' . $color . ';" aria-hidden="true"></span>';
        $html .= '<span class="bb-poll-label"><strong>[' . (int) $choice['votes'] . ']</strong> ' . e($choice['label']) . '</span>';
        $html .= '</label>';
    }

    if (!$voted) {
        $html .= '<div class="bb-poll-submit"><button type="submit" class="bb-btn bb-btn-sm">Stemmen!</button></div>';
    } else {
        $html .= '<p class="bb-poll-voted">Bedankt voor je stem! (' . (int) $poll['totaal_berekend'] . ' totaal)</p>';
    }
    $html .= '<div class="bb-form-status js-poll-status" role="status" aria-live="polite"></div>';
    $html .= '</form></div>';
    return $html;
}
