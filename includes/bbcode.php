<?php
declare(strict_types=1);

/**
 * Veilige BBCode + Smiley parser voor historische Ballenbak.net teksten.
 *
 * Ondersteunde tags (gebaseerd op daadwerkelijk gebruik in ballenbak.sql):
 * [q]...[/q], [quote]...[/quote], [qoute]...[/qoute]
 * [b], [i], [u], [s]
 * [url]...[/url], [url=...]...[/url]
 * [mailto]...[/mailto]
 * [img]...[/img], [imgl]...[/imgl], [imgr]...[/imgr]
 * [act]...[/act], [action]...[/action]
 * [li]...[/li]
 */
function format_bbcode(?string $raw, bool $enableSmilies = true): string
{
    $text = (string) ($raw ?? '');
    if ($text === '') {
        return '';
    }

    // Normaliseer regeleindes
    $text = str_replace(["\r\n", "\r"], "\n", $text);

    // Bescherm alles eerst tegen XSS
    $html = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    // [url=...]...[/url]
    $html = preg_replace_callback(
        '/\[url=([^\]]+)\](.*?)\[\/url\]/is',
        static function (array $m): string {
            $href = safe_url(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
            $label = $m[2];
            if ($href === null) {
                return $label;
            }
            $isLocal = str_starts_with($href, '/');
            $attrs = $isLocal ? '' : ' target="_blank" rel="noopener noreferrer nofollow"';
            return '<a href="' . e($href) . '"' . $attrs . '>' . $label . '</a>';
        },
        $html
    ) ?? $html;

    // [url]...[/url]
    $html = preg_replace_callback(
        '/\[url\](.*?)\[\/url\]/is',
        static function (array $m): string {
            $rawUrl = trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
            $href = safe_url($rawUrl);
            if ($href === null) {
                return $m[1];
            }
            $isLocal = str_starts_with($href, '/');
            $attrs = $isLocal ? '' : ' target="_blank" rel="noopener noreferrer nofollow"';
            return '<a href="' . e($href) . '"' . $attrs . '>' . $m[1] . '</a>';
        },
        $html
    ) ?? $html;

    // [mailto]...[/mailto]
    $html = preg_replace_callback(
        '/\[mailto\](.*?)\[\/mailto\]/is',
        static function (array $m): string {
            $email = trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return $m[1];
            }
            return '<a href="mailto:' . e($email) . '">' . e($email) . '</a>';
        },
        $html
    ) ?? $html;

    // [img], [imgl], [imgr] — herstel originele fotos/, images/ en oude ballenbak.net URL's
    $html = preg_replace_callback(
        '/\[(imgl|imgr|img)\](.*?)\[\/(?:imgl|imgr|img)\]/is',
        static function (array $m): string {
            $tag = strtolower($m[1]);
            $srcRaw = trim(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'));
            $floatClass = match ($tag) {
                'imgl' => ' bb-img-left',
                'imgr' => ' bb-img-right',
                default => '',
            };
            $normalized = str_replace('\\', '/', $srcRaw);

            // Check lokale paden én historische ballenbak.net / ballenbak.f2s.com URL's
            $localUrl = null;
            if (preg_match('#^(?:https?://(?:www\.)?ballenbak\.(?:net|f2s\.com)/?)?(fotos|images|onderschriftfotos)/(.+)$#i', $normalized, $lm)) {
                $dir = strtolower($lm[1]);
                $base = basename($lm[2]);
                if ($dir === 'onderschriftfotos') {
                    $localUrl = resolve_local_asset_url('images/onderschriften', $base);
                } elseif ($dir === 'fotos') {
                    $localUrl = resolve_local_asset_url('fotos', $base)
                        ?? resolve_local_asset_url('images/c', $base);
                } else {
                    // images/ (incl. oude images/smilies/foo.gif die nu in assets/images/foo.gif staat)
                    $sub = trim(dirname($lm[2]), './');
                    if ($sub !== '') {
                        $localUrl = resolve_local_asset_url('images/' . $sub, $base);
                    }
                    $localUrl ??= resolve_local_asset_url('images', $base);
                    $localUrl ??= resolve_local_asset_url('images/c', $base);
                }

                if ($localUrl !== null) {
                    return '<img class="bb-inline-img' . $floatClass . '" src="' . e($localUrl) . '" alt="' . e($base) . '" loading="lazy">';
                }

                // Oude lokale/ballenbak referentie maar bestand niet in bronarchief
                if (!preg_match('#^https?://#i', $normalized) || preg_match('#ballenbak\.(?:net|f2s\.com)#i', $normalized)) {
                    return '<span class="bb-missing-img' . $floatClass . '" title="Archiefafbeelding niet aanwezig: ' . e($srcRaw) . '">[afbeelding: ' . e($base) . ']</span>';
                }
            }

            // Overige relatieve paden (zonder protocol)
            if (!preg_match('#^https?://#i', $normalized)) {
                $base = basename($normalized);
                $localUrl = resolve_local_asset_url('fotos', $base)
                    ?? resolve_local_asset_url('images', $base)
                    ?? resolve_local_asset_url('images/c', $base)
                    ?? resolve_local_asset_url('images/onderschriften', $base);
                if ($localUrl !== null) {
                    return '<img class="bb-inline-img' . $floatClass . '" src="' . e($localUrl) . '" alt="' . e($base) . '" loading="lazy">';
                }
                return '<span class="bb-missing-img' . $floatClass . '" title="Archiefafbeelding niet aanwezig: ' . e($srcRaw) . '">[afbeelding: ' . e($base) . ']</span>';
            }

            // Externe oude HTTP links uit 2001-2006 zijn vaak dood; toon ze met graceful fallback via JS onerror
            return '<img class="bb-inline-img' . $floatClass . '" src="' . e($srcRaw) . '" alt="Archiefafbeelding" loading="lazy" referrerpolicy="no-referrer" data-fallback="' . e(basename(parse_url($srcRaw, PHP_URL_PATH) ?: $srcRaw)) . '">';
        },
        $html
    ) ?? $html;

    // Eenvoudige inline formatting (meerdere passes voor geneste tags)
    $simplePatterns = [
        '/\[b\](.*?)\[\/b\]/is' => '<strong>$1</strong>',
        '/\[i\](.*?)\[\/i\]/is' => '<em>$1</em>',
        '/\[u\](.*?)\[\/u\]/is' => '<span class="bb-underline">$1</span>',
        '/\[s\](.*?)\[\/s\]/is' => '<del>$1</del>',
        '/\[li\](.*?)\[\/li\]/is' => '<span class="bb-li">• $1</span>',
        '/\[(?:act|action)\](.*?)\[\/(?:act|action)\]/is' => '<span class="bb-action">* $1</span>',
    ];
    foreach ($simplePatterns as $pattern => $replacement) {
        $html = preg_replace($pattern, $replacement, $html) ?? $html;
    }

    // Quote blokken ([q], [quote], [qoute]) — meerdere passes zodat geneste quotes ook mooi werken
    for ($pass = 0; $pass < 3; $pass++) {
        $next = preg_replace(
            '/\[(?:q|quote|qoute)\](.*?)\[\/(?:q|quote|qoute)\]/is',
            '<blockquote class="bb-quote">$1</blockquote>',
            $html
        );
        if ($next === null || $next === $html) {
            break;
        }
        $html = $next;
    }

    // Losse ongesloten BBCode restjes uit oude berichten netjes opruimen voor weergave
    $html = preg_replace('/\[\/?(?:q|quote|qoute|b|i|u|s|act|action)\]/i', '', $html) ?? $html;

    // Autolink losse http(s) URL's die niet al in een href/src staan
    $html = preg_replace_callback(
        '/(?<!href="|src="|">)(https?:\/\/[^\s<"\)]+)/i',
        static function (array $m): string {
            $rawUrl = $m[1];
            $trailing = '';
            while (preg_match('/[.,;:!?]$/', $rawUrl)) {
                $trailing = substr($rawUrl, -1) . $trailing;
                $rawUrl = substr($rawUrl, 0, -1);
            }
            $href = safe_url(html_entity_decode($rawUrl, ENT_QUOTES, 'UTF-8'));
            if ($href === null) {
                return $m[1];
            }
            $isLocal = str_starts_with($href, '/');
            $attrs = $isLocal ? '' : ' target="_blank" rel="noopener noreferrer nofollow"';
            $display = mb_strlen($rawUrl, 'UTF-8') > 60 ? mb_substr($rawUrl, 0, 57, 'UTF-8') . '…' : $rawUrl;
            return '<a href="' . e($href) . '"' . $attrs . '>' . e($display) . '</a>' . $trailing;
        },
        $html
    ) ?? $html;

    // Smilies vervangen (buiten HTML tags)
    if ($enableSmilies) {
        $html = replace_smilies($html);
    }

    // Verwijder overbodige newlines direct rond blockquotes
    $html = preg_replace('/\n*(<blockquote class="bb-quote">)\n*/i', '$1', $html) ?? $html;
    $html = preg_replace('/\n*(<\/blockquote>)\n*/i', '$1' . "\n", $html) ?? $html;

    // Converteer newlines naar <br>
    $html = nl2br($html, false);

    return trim($html);
}

/**
 * Strip BBCode & geef nette quote-tekst voor de "Citeer" knop in reacties.
 */
function prepare_quote_text(string $author, string $raw): string
{
    $clean = preg_replace('/\[(?:q|quote|qoute)\].*?\[\/(?:q|quote|qoute)\]/is', '', $raw) ?? $raw;
    $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
    if (mb_strlen($clean, 'UTF-8') > 300) {
        $clean = mb_substr($clean, 0, 297, 'UTF-8') . '...';
    }
    return '[q]' . $clean . "[/q]\n";
}
