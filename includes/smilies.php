<?php
declare(strict_types=1);

/**
 * Authentieke retro begin-2000 Ballenbak smilies als scherpe inline SVG's.
 * Alle originele Ballenbak codes (c(*, b(*, d(*, x+, y+, b++, d#, etc.) en standaard
 * emoticons (:), :(, ;), :P) worden ondersteund.
 */

function smilie_definitions(): array
{
    static $defs = null;
    if ($defs !== null) {
        return $defs;
    }

    // Compacte smiley specs: [bgColor, label, mood]
    $defs = [
        // Klassieke * codes
        'c(*'  => ['#ffd93b', 'Blij', 'happy'],
        'nc(*' => ['#ffe873', 'Blij', 'happy'],
        'c*'   => ['#ffd93b', 'Grijns', 'grin'],
        'nc*'  => ['#ffe873', 'Grijns', 'grin'],
        'b(*'  => ['#ffd93b', 'Knipoog', 'wink'],
        'nb(*' => ['#ffe873', 'Knipoog', 'wink'],
        'f(*'  => ['#ffd93b', 'Verbaasd / Vraag', 'question'],
        'nf(*' => ['#ffe873', 'Verbaasd / Vraag', 'question'],
        'w(*'  => ['#ffd93b', 'Cool', 'cool'],
        'nw(*' => ['#ffe873', 'Cool', 'cool'],
        'd(*'  => ['#ff5c5c', 'Boos / Duivel', 'angry'],
        'nd(*' => ['#ff7878', 'Boos / Duivel', 'angry'],
        'y(*'  => ['#ffd93b', 'Vragend / Twijfel', 'hmm'],
        'ny(*' => ['#ffe873', 'Vragend / Twijfel', 'hmm'],
        'z(*'  => ['#c7d2fe', 'Slaperig / Gaap', 'sleep'],
        'nz(*' => ['#dbeafe', 'Slaperig / Gaap', 'sleep'],
        'p(*'  => ['#a3e635', 'Kots / Blegh', 'sick'],
        'np(*' => ['#bef264', 'Kots / Blegh', 'sick'],
        'cr*'  => ['#60a5fa', 'Huilen', 'cry'],
        'v(*'  => ['#ffd93b', 'Tong', 'tongue'],
        'nv(*' => ['#ffe873', 'Tong', 'tongue'],
        's(*'  => ['#ffd93b', 'Verdrietig', 'sad'],
        'ns(*' => ['#ffe873', 'Verdrietig', 'sad'],
        'r(*'  => ['#f87171', 'Schaam / Rood', 'blush'],
        'nr(*' => ['#fca5a5', 'Schaam / Rood', 'blush'],
        'l(*'  => ['#fb7185', 'Lachen / Schateren', 'lol'],
        'nl(*' => ['#fda4af', 'Lachen / Schateren', 'lol'],
        'h(*'  => ['#fde047', 'Hoopvol / Engel', 'angel'],
        'nh(*' => ['#fef08a', 'Hoopvol / Engel', 'angel'],
        'n*'   => ['#ffd93b', 'Neutraal', 'neutral'],
        'i(*'  => ['#ffd93b', 'Idee', 'wink'],

        // + en ++ codes
        'x+'   => ['#facc15', 'Heilig / Onschuldig', 'angel'],
        'y+'   => ['#facc15', 'Twijfelend', 'hmm'],
        's+'   => ['#facc15', 'Sneaky', 'wink'],
        'b++'  => ['#d97706', 'Bier!', 'beer'],
        'nb++' => ['#f59e0b', 'Bier!', 'beer'],
        'p++'  => ['#fbbf24', 'Proost / Party', 'grin'],
        'np++' => ['#fcd34d', 'Proost / Party', 'grin'],
        'w++'  => ['#f472b6', 'Wink / Flirt', 'blush'],
        'nw++' => ['#f9a8d4', 'Wink / Flirt', 'blush'],
        'k++'  => ['#ef4444', 'Kus', 'blush'],
        'nk++' => ['#f87171', 'Kus', 'blush'],
        'f++'  => ['#60a5fa', 'Feest / Juichen', 'lol'],
        'nf++' => ['#93c5fd', 'Feest / Juichen', 'lol'],
        'h++'  => ['#fde047', 'Hoera', 'happy'],
        'l++'  => ['#fb923c', 'Lief', 'happy'],

        // "Nieuwe 'geleende' smilies" uit 2002 (frontpage ID 48)
        'd#'   => ['#ef4444', 'Duim omlaag / Duivel', 'angry'],
        'k#'   => ['#f9a8d4', 'Kus', 'blush'],
        'n#'   => ['#94a3b8', 'Nee / Schud', 'neutral'],
        't#'   => ['#ffd93b', 'Tong uitsteken', 'tongue'],
        'o#'   => ['#60a5fa', 'Oh!', 'question'],
        'y#'   => ['#4ade80', 'Yes / Duim omhoog', 'happy'],

        // TekstueleBallenbak smilies
        '(c)'  => ['#ffd93b', 'Cirkel-smile / Knipoog', 'wink'],

        // Klassieke ASCII emoticons
        ':)'   => ['#ffd93b', 'Blij', 'happy'],
        ':-)'  => ['#ffd93b', 'Blij', 'happy'],
        ':('   => ['#ffd93b', 'Verdrietig', 'sad'],
        ':-('  => ['#ffd93b', 'Verdrietig', 'sad'],
        ';)'   => ['#ffd93b', 'Knipoog', 'wink'],
        ';-)'  => ['#ffd93b', 'Knipoog', 'wink'],
        ':P'   => ['#ffd93b', 'Tong', 'tongue'],
        ':p'   => ['#ffd93b', 'Tong', 'tongue'],
        ':D'   => ['#ffd93b', 'Grote grijns', 'grin'],
        ':-D'  => ['#ffd93b', 'Grote grijns', 'grin'],
    ];

    return $defs;
}

/**
 * Koppeling van Ballenbak smilie codes naar de authentieke originele GIF's in assets/images/.
 */
function smilie_gif_map(): array
{
    return [
        'c(*'  => 'smile.gif',
        'nc(*' => 'smile.gif',
        'c*'   => 'biggrin.gif',
        'nc*'  => 'biggrin.gif',
        'b(*'  => 'wink.gif',
        'nb(*' => 'wink.gif',
        'f(*'  => 'confused.gif',
        'nf(*' => 'confused.gif',
        'w(*'  => 'coool.gif',
        'nw(*' => 'coool.gif',
        'd(*'  => 'devil.gif',
        'nd(*' => 'devil.gif',
        'y(*'  => 'nosmile.gif',
        'ny(*' => 'nosmile.gif',
        'z(*'  => 'sleepey.gif',
        'nz(*' => 'sleepey.gif',
        'p(*'  => 'pukey.gif',
        'np(*' => 'pukey.gif',
        'cr*'  => 'cry.gif',
        'v(*'  => 'puh.gif',
        'nv(*' => 'puh.gif',
        's(*'  => 'frown.gif',
        'ns(*' => 'frown.gif',
        'r(*'  => 'redface.gif',
        'nr(*' => 'redface.gif',
        'l(*'  => 'loveit.gif',
        'nl(*' => 'loveit.gif',
        'h(*'  => 'shiny.gif',
        'nh(*' => 'shiny.gif',
        'n*'   => 'nosmile.gif',
        'i(*'  => 'shiny.gif',
        'x+'   => 'hypocrite.gif',
        'y+'   => 'yawnee.gif',
        's+'   => 'shadey.gif',
        'b++'  => 'bier.gif',
        'nb++' => 'bier.gif',
        'p++'  => 'puh2.gif',
        'np++' => 'puh2.gif',
        'w++'  => 'worship.gif',
        'nw++' => 'worship.gif',
        'k++'  => 'loveys.gif',
        'nk++' => 'loveys.gif',
        'f++'  => 'frusty.gif',
        'nf++' => 'frusty.gif',
        'h++'  => 'helmet.gif',
        'l++'  => 'love.gif',
        'd#'   => 'devil.gif',
        'k#'   => 'love.gif',
        'n#'   => 'nooo.gif',
        't#'   => 'puh.gif',
        'o#'   => 'confused.gif',
        'y#'   => 'yes.gif',
        '(c)'  => 'clown.gif',
        ':)'   => 'smile.gif',
        ':-)'  => 'smile.gif',
        ':('   => 'frown.gif',
        ':-('  => 'frown.gif',
        ';)'   => 'wink.gif',
        ';-)'  => 'wink.gif',
        ':P'   => 'puh.gif',
        ':p'   => 'puh.gif',
        ':D'   => 'biggrin.gif',
        ':-D'  => 'biggrin.gif',
    ];
}

/**
 * Render de originele Ballenbak GIF-smilie (met inline SVG fallback als het bestand mist).
 */
function render_smilie_svg(string $code): string
{
    $defs = smilie_definitions();
    $spec = $defs[$code] ?? ['#ffd93b', $code, 'happy'];
    [$bg, $label, $mood] = $spec;

    $gifMap = smilie_gif_map();
    if (isset($gifMap[$code])) {
        $gifUrl = resolve_local_asset_url('images', $gifMap[$code]);
        if ($gifUrl !== null) {
            return sprintf(
                '<img class="bb-smilie bb-smilie-gif" src="%s" alt="%s" title="%s" loading="lazy">',
                e($gifUrl),
                e($code),
                e($label . ' — ' . $code)
            );
        }
    }

    $eyes = '<circle cx="5.7" cy="6.2" r="1.05" fill="#1e293b"/><circle cx="10.3" cy="6.2" r="1.05" fill="#1e293b"/>';
    $extra = '';
    $mouth = '<path d="M5 9.8 Q8 12.6 11 9.8" fill="none" stroke="#1e293b" stroke-width="1.25" stroke-linecap="round"/>';

    switch ($mood) {
        case 'wink':
            $eyes = '<circle cx="5.6" cy="6.2" r="1.05" fill="#1e293b"/><path d="M9 6.3 Q10.3 5.0 11.6 6.3" fill="none" stroke="#1e293b" stroke-width="1.2" stroke-linecap="round"/>';
            break;
        case 'grin':
            $mouth = '<path d="M4.6 9.3 Q8 13.5 11.4 9.3 Z" fill="#fff" stroke="#1e293b" stroke-width="1.0" stroke-linejoin="round"/>';
            break;
        case 'lol':
            $eyes = '<path d="M4.5 6.4 L6.5 5.4 M11.5 6.4 L9.5 5.4" stroke="#1e293b" stroke-width="1.2" stroke-linecap="round"/>';
            $mouth = '<path d="M4.5 9.0 Q8 13.8 11.5 9.0 Z" fill="#fff" stroke="#1e293b" stroke-width="1.0"/>';
            break;
        case 'sad':
            $mouth = '<path d="M5 11.5 Q8 8.8 11 11.5" fill="none" stroke="#1e293b" stroke-width="1.25" stroke-linecap="round"/>';
            break;
        case 'cry':
            $mouth = '<path d="M5 11.4 Q8 9.0 11 11.4" fill="none" stroke="#1e293b" stroke-width="1.25" stroke-linecap="round"/>';
            $extra = '<path d="M5.5 7.8 C5 9.2 6.4 9.4 5.9 7.8 Z" fill="#2563eb"/><path d="M10.5 7.8 C10 9.2 11.4 9.4 10.9 7.8 Z" fill="#2563eb"/>';
            break;
        case 'angry':
            $eyes = '<path d="M4.5 5.2 L6.8 6.4 M11.5 5.2 L9.2 6.4" stroke="#1e293b" stroke-width="1.2" stroke-linecap="round"/><circle cx="5.8" cy="6.8" r="0.9" fill="#1e293b"/><circle cx="10.2" cy="6.8" r="0.9" fill="#1e293b"/>';
            $mouth = '<path d="M5 11.4 Q8 9.2 11 11.4" fill="none" stroke="#1e293b" stroke-width="1.2" stroke-linecap="round"/>';
            break;
        case 'cool':
            $eyes = '<rect x="3.2" y="4.8" width="4.4" height="2.7" rx="0.8" fill="#0f172a"/><rect x="8.4" y="4.8" width="4.4" height="2.7" rx="0.8" fill="#0f172a"/><line x1="7.4" y1="5.8" x2="8.6" y2="5.8" stroke="#0f172a" stroke-width="1.2"/>';
            break;
        case 'tongue':
            $mouth = '<path d="M5 9.5 Q8 12.2 11 9.5" fill="none" stroke="#1e293b" stroke-width="1.15" stroke-linecap="round"/><path d="M6.8 10.6 C6.8 13 9.2 13 9.2 10.6 Z" fill="#ef4444" stroke="#1e293b" stroke-width="0.7"/>';
            break;
        case 'question':
            $mouth = '<circle cx="8" cy="10.8" r="1.4" fill="#1e293b"/>';
            $extra = '<text x="11.2" y="4.5" font-size="5.5" font-weight="bold" fill="#1e293b">?</text>';
            break;
        case 'hmm':
            $mouth = '<line x1="5.3" y1="10.6" x2="10.7" y2="9.7" stroke="#1e293b" stroke-width="1.25" stroke-linecap="round"/>';
            break;
        case 'neutral':
            $mouth = '<line x1="5.2" y1="10.4" x2="10.8" y2="10.4" stroke="#1e293b" stroke-width="1.25" stroke-linecap="round"/>';
            break;
        case 'sleep':
            $eyes = '<path d="M4.4 6.5 L6.8 6.5 M9.2 6.5 L11.6 6.5" stroke="#1e293b" stroke-width="1.2" stroke-linecap="round"/>';
            $mouth = '<circle cx="8" cy="10.7" r="1.2" fill="none" stroke="#1e293b" stroke-width="1.1"/>';
            $extra = '<text x="10.5" y="4.6" font-size="4.8" font-weight="bold" fill="#334155">z</text>';
            break;
        case 'sick':
            $mouth = '<path d="M5 10.8 Q6.5 9.6 8 10.8 T11 10.8" fill="none" stroke="#1e293b" stroke-width="1.15" stroke-linecap="round"/>';
            break;
        case 'blush':
            $extra = '<circle cx="4.3" cy="8.7" r="1.1" fill="#f43f5e" opacity="0.55"/><circle cx="11.7" cy="8.7" r="1.1" fill="#f43f5e" opacity="0.55"/>';
            break;
        case 'angel':
            $extra = '<ellipse cx="8" cy="2.1" rx="4.2" ry="1.1" fill="none" stroke="#0284c7" stroke-width="1.1"/>';
            break;
        case 'beer':
            return sprintf(
                '<svg class="bb-smilie" width="16" height="16" viewBox="0 0 16 16" role="img" aria-label="%s" title="%s"><rect x="3" y="4" width="8" height="10" rx="1.5" fill="#f59e0b" stroke="#78350f" stroke-width="1.1"/><path d="M11 6 H13 A1 1 0 0 1 13 11 H11" fill="none" stroke="#78350f" stroke-width="1.2"/><path d="M2.8 4.4 C2.8 2.2 11.2 2.2 11.2 4.4 Z" fill="#fffbeb" stroke="#78350f" stroke-width="0.9"/><line x1="5.5" y1="6.5" x2="5.5" y2="12" stroke="#fef3c7" stroke-width="0.9"/><line x1="8.2" y1="6.5" x2="8.2" y2="12" stroke="#fef3c7" stroke-width="0.9"/></svg>',
                e($label . ' (' . $code . ')'),
                e($label . ' — ' . $code)
            );
    }

    return sprintf(
        '<svg class="bb-smilie" width="16" height="16" viewBox="0 0 16 16" role="img" aria-label="%s" title="%s"><circle cx="8" cy="8" r="6.8" fill="%s" stroke="#334155" stroke-width="1.1"/>%s%s%s</svg>',
        e($label . ' (' . $code . ')'),
        e($label . ' — ' . $code),
        $bg,
        $extra,
        $eyes,
        $mouth
    );
}

/**
 * Vervang alle Ballenbak smilie codes in een veilige HTML string (buiten HTML tags!).
 */
function replace_smilies(string $html): string
{
    static $pattern = null;
    if ($pattern === null) {
        $codes = array_keys(smilie_definitions());
        // Langste codes eerst matchen (bv. nc(* voor c(*)
        usort($codes, static fn(string $a, string $b): int => strlen($b) <=> strlen($a));
        $escaped = array_map(static fn(string $c): string => preg_quote($c, '/'), $codes);
        // Vermijd matchen binnen URLs, HTML tags of woorden
        $pattern = '/(?<![a-zA-Z0-9\/=&;])(' . implode('|', $escaped) . ')(?![a-zA-Z0-9])/';
    }

    // Split op HTML tags zodat we nooit in attributen (zoals href/title) vervangen
    $parts = preg_split('/(<[^>]+>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($parts)) {
        return $html;
    }

    foreach ($parts as $idx => $part) {
        if ($idx % 2 === 1 || $part === '') {
            continue;
        }
        $parts[$idx] = preg_replace_callback(
            $pattern,
            static fn(array $m): string => render_smilie_svg($m[1]),
            $part
        ) ?? $part;
    }

    return implode('', $parts);
}

/**
 * Compacte lijst met veelgebruikte klikbare smilies voor de reactie-toolbar.
 */
function smilie_picker_list(): array
{
    return ['c(*', 'c*', 'b(*', 'd(*', 'f(*', 'y(*', 'w(*', 'v(*', 's(*', 'cr*', 'p(*', 'r(*', 'l(*', 'z(*', 'h(*', 'x+', 'y+', 'b++', 'k++', 'y#', 'd#'];
}

/**
 * Klein onderwerp-icoontje voor een nieuwsitem (O(1) lookup als `$icoon` uit de DB komt).
 * Valt terug op directe topic-classificatie wanneer `$icoon` nog niet gevuld is.
 */
function news_item_icon(
    int $id,
    int $reacties = 0,
    ?string $icoon = null,
    string $kop = '',
    string $nieuws = '',
    ?string $afb = null
): string {
    $key = trim((string) ($icoon ?? ''));
    if ($key !== '' && isset(topic_icon_definitions()[$key])) {
        return render_topic_icon($key);
    }
    if ($kop !== '' || $nieuws !== '') {
        return render_topic_icon(classify_news_topic($kop, $nieuws, $afb));
    }
    return render_topic_icon('algemeen');
}
