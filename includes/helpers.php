<?php
declare(strict_types=1);

/**
 * HTML escaping shorthand.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Maak een korte, URL-veilige slug van een itemtitel.
 */
function title_slug(string $title): string
{
    $title = trim($title);
    if ($title === '') {
        return 'item';
    }

    if (function_exists('iconv')) {
        $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title);
        if (is_string($transliterated)) {
            $title = $transliterated;
        }
    }
    $title = strtolower($title);
    $title = preg_replace('/[^a-z0-9]+/', '-', $title) ?? '';
    $title = trim($title, '-');
    return $title !== '' ? substr($title, 0, 120) : 'item';
}

/**
 * IDs en titels voor alle routes met detailpagina's.
 *
 * @return array<int, string>
 */
function item_titles(string $page): array
{
    static $cache = [];
    if (array_key_exists($page, $cache)) {
        return $cache[$page];
    }

    $rows = [];
    try {
        $pdo = db();
        switch ($page) {
            case 'nieuws':
                $rows = array_merge(
                    $pdo->query("SELECT ID, kop AS title FROM archief_nieuws")->fetchAll(),
                    $pdo->query("SELECT ID, kop AS title FROM nieuws")->fetchAll()
                );
                break;
            case 'krachttermen':
                $rows = $pdo->query("SELECT ID, krachtterm AS title FROM krachttermen")->fetchAll();
                break;
            case 'onderschriften':
                $rows = $pdo->query("SELECT ID, foto AS title FROM onderschriftfoto")->fetchAll();
                break;
            case 'mededelingen':
                $rows = $pdo->query("SELECT ID, kop AS title FROM frontpage")->fetchAll();
                break;
            case 'recensies':
                $rows = $pdo->query("SELECT ID, kop AS title FROM recencies")->fetchAll();
                break;
            case 'gebruikers':
                $rows = $pdo->query("SELECT ID, nickname AS title FROM gebruikers")->fetchAll();
                break;
        }
    } catch (Throwable $e) {
        return [];
    }

    $titles = [];
    foreach ($rows as $row) {
        $title = (string) ($row['title'] ?? '');
        if ($page === 'onderschriften') {
            $title = pathinfo($title, PATHINFO_FILENAME);
        }
        $titles[(int) $row['ID']] = $title;
    }
    $cache[$page] = $titles;
    return $titles;
}

function canonical_item_segment(string $page, int $id): ?string
{
    static $cache = [];
    if (!array_key_exists($page, $cache)) {
        $titles = item_titles($page);
        $slugCounts = [];
        $slugs = [];
        foreach ($titles as $itemId => $title) {
            $slug = title_slug($title);
            $slugs[$itemId] = $slug;
            $slugCounts[$slug] = ($slugCounts[$slug] ?? 0) + 1;
        }

        $segments = [];
        foreach ($slugs as $itemId => $slug) {
            $segments[$itemId] = ($slugCounts[$slug] ?? 0) > 1
                ? $slug . '-' . $itemId
                : $slug;
        }
        $cache[$page] = $segments;
    }
    return $cache[$page][$id] ?? null;
}

function resolve_item_id_by_segment(string $page, string $segment): ?int
{
    foreach (item_titles($page) as $id => $title) {
        if (canonical_item_segment($page, $id) === $segment) {
            return $id;
        }
    }
    return null;
}

/**
 * URL builder relatief aan app base_url.
 * Vertaalt interne `.php`-paden automatisch naar schone URL's zonder `.php`:
 * - index.php → /
 * - krachttermen.php?id=209 → /krachttermen/<titel>
 * - faq.php?tekst=disclaimer → /faq/disclaimer
 * - archief.php?jaar=2003 → /archief?jaar=2003
 * - api/headlines.php → /api/headlines
 */
function url(string $path = '', array $params = []): string
{
    $base = rtrim((string) app_config('app.base_url', ''), '/');
    $path = ltrim($path, '/');

    $idPages = [
        'nieuws.php' => 'nieuws',
        'krachttermen.php' => 'krachttermen',
        'onderschriften.php' => 'onderschriften',
        'mededelingen.php' => 'mededelingen',
        'recensies.php' => 'recensies',
        'gebruikers.php' => 'gebruikers',
    ];
    $plainPages = [
        'archief.php' => 'archief',
        'linkies.php' => 'linkies',
        'zoeken.php' => 'zoeken',
        'login.php' => 'login',
        'register.php' => 'register',
        'activeer.php' => 'activeer',
        'profiel.php' => 'profiel',
    ];

    $lower = strtolower($path);
    if ($lower === '' || $lower === 'index.php') {
        $path = '';
    } elseif (isset($idPages[$lower])) {
        $slug = $idPages[$lower];
        $rawId = $params['id'] ?? $params['bericht'] ?? null;
        if ($rawId !== null && ctype_digit((string) $rawId) && (int) $rawId > 0) {
            $id = (int) $rawId;
            $itemSegment = canonical_item_segment($slug, $id) ?? (string) $id;
            $path = $slug . '/' . $itemSegment;
            unset($params['id'], $params['bericht']);
        } else {
            $path = $slug;
        }
    } elseif ($lower === 'faq.php') {
        $rawTekst = isset($params['tekst']) ? strtolower(trim((string) $params['tekst'])) : '';
        if ($rawTekst !== '' && preg_match('/^[a-z0-9_]+$/', $rawTekst)) {
            $path = 'faq/' . $rawTekst;
            unset($params['tekst']);
        } else {
            $path = 'faq';
        }
    } elseif (isset($plainPages[$lower])) {
        $path = $plainPages[$lower];
    } elseif (str_starts_with($lower, 'api/') && str_ends_with($lower, '.php')) {
        $path = substr($path, 0, -4);
    }

    $full = $path === ''
        ? ($base === '' ? '/' : $base . '/')
        : ($base . '/' . $path);

    if (!empty($params)) {
        $full .= '?' . http_build_query($params);
    }
    return $full;
}

/**
 * Case-insensitive opzoeken van een lokaal asset-bestand onder assets/.
 * Retourneert een correct URL-gecodeerd relatief webpad (of null als het bestand ontbreekt).
 */
function resolve_local_asset_url(string $subdir, string $filename): ?string
{
    static $dirCache = [];

    $subdir = trim(str_replace('\\', '/', $subdir), '/');
    $filename = basename(str_replace('\\', '/', $filename));
    if ($filename === '' || $filename === '.' || $filename === '..') {
        return null;
    }

    $root = dirname(__DIR__) . '/assets/' . ($subdir !== '' ? $subdir . '/' : '');
    if (!is_dir($root)) {
        return null;
    }

    if (!isset($dirCache[$subdir])) {
        $map = [];
        $items = @scandir($root);
        if (is_array($items)) {
            foreach ($items as $entry) {
                if ($entry === '.' || $entry === '..' || !is_file($root . $entry)) {
                    continue;
                }
                $map[strtolower($entry)] = $entry;
            }
        }
        $dirCache[$subdir] = $map;
    }

    $matched = $dirCache[$subdir][strtolower($filename)] ?? null;
    if ($matched === null) {
        return null;
    }

    $segments = array_filter(explode('/', $subdir), static fn(string $s): bool => $s !== '');
    $segments[] = $matched;
    $encoded = implode('/', array_map('rawurlencode', $segments));
    return url('assets/' . $encoded);
}

/**
 * Veilige redirect.
 */
function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

/**
 * Huidige client IP-adres.
 */
function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return substr((string) $ip, 0, 45);
}

/**
 * Nederlandse maandnamen.
 */
function nl_months(): array
{
    return [
        1 => 'januari', 2 => 'februari', 3 => 'maart', 4 => 'april',
        5 => 'mei', 6 => 'juni', 7 => 'juli', 8 => 'augustus',
        9 => 'september', 10 => 'oktober', 11 => 'november', 12 => 'december',
    ];
}

function nl_months_short(): array
{
    return [
        1 => 'jan', 2 => 'feb', 3 => 'mrt', 4 => 'apr',
        5 => 'mei', 6 => 'jun', 7 => 'jul', 8 => 'aug',
        9 => 'sep', 10 => 'okt', 11 => 'nov', 12 => 'dec',
    ];
}

/**
 * Formatteer YYYY-MM-DD als bijv. "12 februari 2003".
 */
function format_date_nl(?string $date, bool $shortMonth = false, bool $includeYear = true): string
{
    if (!$date || str_starts_with($date, '0000-')) {
        return 'onbekende datum';
    }
    $parts = explode('-', substr($date, 0, 10));
    if (count($parts) !== 3) {
        return e($date);
    }
    [$y, $m, $d] = [(int) $parts[0], (int) $parts[1], (int) $parts[2]];
    $months = $shortMonth ? nl_months_short() : nl_months();
    $monthName = $months[$m] ?? (string) $m;

    return $includeYear
        ? sprintf('%d %s %d', $d, $monthName, $y)
        : sprintf('%d %s', $d, $monthName);
}

/**
 * Formatteer YYYY-MM-DD als "18-06" (voor de linker sidebar, zoals in de screenshots).
 */
function format_date_dm(?string $date): string
{
    if (!$date || str_starts_with($date, '0000-')) {
        return '--/--';
    }
    $parts = explode('-', substr($date, 0, 10));
    if (count($parts) !== 3) {
        return '--/--';
    }
    return sprintf('%02d-%02d', (int) $parts[2], (int) $parts[1]);
}

/**
 * Korte relatieve datum voor scheidingen in lijsten.
 */
function relative_date_label(?string $date): string
{
    if (!$date) {
        return '';
    }

    $dateOnly = substr($date, 0, 10);
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $dateOnly);
    $errors = DateTimeImmutable::getLastErrors();
    if ($parsed === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
        return '';
    }

    $today = new DateTimeImmutable('today');
    $diff = (int) round(($today->getTimestamp() - $parsed->getTimestamp()) / 86400);
    if ($diff === 0) {
        return 'vandaag';
    }
    if ($diff === 1) {
        return 'gisteren';
    }
    if ($diff === 2) {
        return 'eergisteren';
    }
    if ($diff >= 3 && $diff <= 7) {
        return $diff . ' dagen geleden';
    }

    return $parsed->format('d-m-Y');
}

/**
 * Kort tekst af op een leesbaar aantal tekens (zonder BBCode).
 */
function snippet(?string $text, int $maxLen = 32): string
{
    $text = (string) ($text ?? '');
    // Strip BBCode tags voor previews in de sidebar
    $text = preg_replace('/\[\/?(?:b|i|u|s|q|quote|qoute|url|img|imgl|imgr|act|action|li|mailto)(?:=[^\]]*)?\]/i', ' ', $text) ?? $text;
    $text = str_replace(["\r\n", "\r", "\n", "\t"], ' ', $text);
    $text = preg_replace('/\s+/', ' ', $text) ?? $text;
    $text = trim($text);

    if (mb_strlen($text, 'UTF-8') <= $maxLen) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $maxLen - 3, 'UTF-8')) . '...';
}

/**
 * Herschrijf alle 3 historische Ballenbak.net URL-generaties naar eigen moderne routes.
 * - Gen 1 (2001-2003): ?onfo=...&bericht=... / ?info=... / ?zoeknaar=...
 * - Gen 2 (2003-2006): ?o=np|ap|kp|kl|fp|cp|tp|contact&b=...
 * - Gen 3 (2006-2007): ?bal=kt&rg=...
 */
function rewrite_legacy_ballenbak_url(string $raw): ?string
{
    $raw = html_entity_decode(trim($raw), ENT_QUOTES, 'UTF-8');
    if (!preg_match('#^https?://(?:www\.)?ballenbak\.(?:net|f2s\.com)(?::\d+)?(?:/([^?\s<>"]*)(?:\?([^\s<>"]*))?)?$#i', $raw, $m)) {
        return null;
    }

    $path = strtolower(trim((string) ($m[1] ?? ''), '/'));
    $queryRaw = (string) ($m[2] ?? '');

    // Directe media/archiefpaden worden door bbcode.php afgehandeld
    if ($path !== '' && $path !== 'index.php') {
        if (str_starts_with($path, 'fotos/') || str_starts_with($path, 'images/') || str_starts_with($path, 'onderschriftfotos/')) {
            return null;
        }
        if ($path === 'ballenbak.xml') {
            return url('archief.php');
        }
        return url('index.php');
    }

    if ($queryRaw === '') {
        return url('index.php');
    }

    // Herstel historische typo's zoals "&;bericht=2014"
    $queryRaw = str_replace('&;', '&', $queryRaw);
    parse_str($queryRaw, $q);
    return resolve_legacy_query_route($q) ?? url('index.php');
}

/**
 * Vertaal legacy query parameters (?onfo=..., ?o=..., ?bal=...) naar een moderne interne URL.
 */
function resolve_legacy_query_route(array $q): ?string
{
    $onfo = strtolower(trim((string) ($q['onfo'] ?? $q['info'] ?? '')));
    $o = strtolower(trim((string) ($q['o'] ?? '')));
    $bal = strtolower(trim((string) ($q['bal'] ?? '')));

    // Gen 3 (2006-2007): ?bal=kt&rg=28
    if ($bal !== '') {
        $rg = (int) ($q['rg'] ?? $q['id'] ?? $q['b'] ?? 0);
        if ($bal === 'kt') {
            return $rg > 0 ? url('krachttermen.php', ['id' => $rg]) : url('krachttermen.php');
        }
        if ($bal === 'n' || $bal === 'nieuws') {
            return $rg > 0 ? url('nieuws.php', ['id' => $rg]) : url('archief.php');
        }
        return url('index.php');
    }

    // Gen 2 (2003-2006): ?o=np&b=4482
    if ($o !== '') {
        $b = (int) ($q['b'] ?? $q['id'] ?? 0);
        return match ($o) {
            'np', 'ap' => $b > 0 ? url('nieuws.php', ['id' => $b]) : url('archief.php'),
            'kp' => $b > 0 ? url('krachttermen.php', ['id' => $b]) : url('krachttermen.php'),
            'kl' => url('krachttermen.php'),
            'fp' => $b > 0 ? url('mededelingen.php', ['id' => $b]) : url('mededelingen.php'),
            'cp' => url('mededelingen.php'), // oude columns-tabel ontbreekt in dump
            'tp' => url('linkies.php'),      // oude tips-tabel ontbreekt in dump
            'op' => $b > 0 ? url('onderschriften.php', ['id' => $b]) : url('onderschriften.php'),
            'contact' => url('faq.php', ['tekst' => 'hulp']),
            default => null,
        };
    }

    // Gen 1 (2001-2003): ?onfo=nieuwspart&bericht=3309
    if ($onfo !== '') {
        $bericht = (int) ($q['bericht'] ?? $q['klikID'] ?? $q['klikid'] ?? $q['id'] ?? 0);
        $zoeknaar = trim((string) ($q['zoeknaar'] ?? ''));
        return match ($onfo) {
            'nieuwspart', 'archiefpart' => $bericht > 0 ? url('nieuws.php', ['id' => $bericht]) : url('archief.php'),
            'krachttermenpart' => $bericht > 0 ? url('krachttermen.php', ['id' => $bericht]) : url('krachttermen.php'),
            'krachttermen' => url('krachttermen.php'),
            'onderschrift', 'onderschriftpart' => $bericht > 0 ? url('onderschriften.php', ['id' => $bericht]) : url('onderschriften.php'),
            'columnpart', 'columns' => url('mededelingen.php'), // oude columns-tabel ontbreekt in dump
            'tipspart', 'tips' => url('linkies.php'),           // oude tips-tabel ontbreekt in dump
            'archief' => url('archief.php'),
            'zoeken' => $zoeknaar !== '' ? url('zoeken.php', ['q' => $zoeknaar]) : url('zoeken.php'),
            default => null,
        };
    }

    return null;
}

/**
 * Valideer of een externe URL veilig is (alleen http/https/mailto).
 */
function safe_url(?string $raw): ?string
{
    $raw = trim((string) ($raw ?? ''));
    if ($raw === '') {
        return null;
    }
    if (!preg_match('#^(?:https?://|mailto:|/)#i', $raw)) {
        if (str_contains($raw, '.') && !str_contains($raw, ' ') && !str_contains($raw, ':')) {
            $raw = 'http://' . $raw;
        } else {
            return null;
        }
    }
    // Herschrijf oude ballenbak.net / ballenbak.f2s.com interne links naar eigen routes
    $rewritten = rewrite_legacy_ballenbak_url($raw);
    if ($rewritten !== null) {
        return $rewritten;
    }
    return $raw;
}

/**
 * CSRF helpers.
 */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    $token = $token ?? ($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($token) || $token === '' || empty($_SESSION['_csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['_csrf_token'], $token);
}

/**
 * Flash berichten (eenmalige meldingen na redirect).
 */
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($flashes) ? $flashes : [];
}

/**
 * JSON response helper voor AJAX endpoints.
 */
function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Check of request een AJAX request is.
 */
function is_ajax(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

/**
 * Statuslabels voor `frontpage.status`.
 */
function frontpage_status_label(int $status): string
{
    return match ($status) {
        0 => 'Mededeling',
        1 => 'Update / Status',
        2 => 'Column / Actie',
        3 => 'Archiefbericht',
        default => 'Bericht',
    };
}

/**
 * Rang-label voor `gebruikers.rang`.
 */
function user_rang_label(?string $rang): string
{
    return match ($rang) {
        'a' => 'Opperbal (Admin)',
        'u' => 'Redacteur',
        default => 'Bal',
    };
}

/**
 * Groepen en opties voor `gebruikers.eetvoorkeur`.
 *
 * @return array<string, array<string, string>>
 */
function eetvoorkeur_options(): array
{
    return [
        'De serieuze keuzes' => [
            'alleseter' => 'Omnivoor (Alleseter)',
            'flexitarier' => 'Flexitariër (Soms vlees, soms deugend)',
            'pescotarier' => 'Pescotariër (Alles dat zwemt is vogelvrij)',
            'vegetarier' => 'Vegetariër (Geen vlees, wel kaas)',
            'veganist' => 'Veganist (Geen dierlijke producten, wel een mening)',
            'glutenvrij' => 'Glutenvrij',
            'lactosevrij' => 'Lactose-intolerant (Eet stiekem toch kaas)',
        ],
        'De iets eerlijkere keuzes' => [
            'carnivoor' => 'Carnivoor (Groente is voor mijn eten)',
            'koolhydraat' => 'Koolhydraat-enthousiast (Leeft op pasta en brood)',
            'airfryer' => 'Airfryer-fanaat (Als het erin past, is het avondeten)',
            'frietarier' => 'Frietariër',
            'restjes' => 'Koelkast-archeoloog (Wat ligt er nog?)',
            'vloeibaar' => 'Vloeibaar dieet (Bier telt als brood)',
            'moeilijke-eter' => 'Moeilijke eter (Alleen dingen zonder elkaar te raken)',
            'budget' => 'Student (Noodles met gebakken lucht)',
            'foto' => 'Instagrammer (Eet het pas als het koud is)',
        ],
    ];
}

/**
 * Label voor een opgeslagen `gebruikers.eetvoorkeur`-sleutel.
 */
function eetvoorkeur_label(?string $value): string
{
    $key = trim((string) ($value ?? ''));
    if ($key === '') {
        return '';
    }
    foreach (eetvoorkeur_options() as $items) {
        if (isset($items[$key])) {
            return $items[$key];
        }
    }
    return '';
}

/**
 * Bepaalt of een eetvoorkeur niet-vleesetend is (Falaffelballetjes i.p.v. Gehaktballetjes).
 */
function eetvoorkeur_is_meatless(?string $value): bool
{
    return in_array(trim((string) ($value ?? '')), ['pescotarier', 'vegetarier', 'veganist'], true);
}

/**
 * Enkel- of meervoudsvorm voor het balletjes-label passend bij iemands eetvoorkeur.
 */
function ballen_noun(?string $eetvoorkeur, bool $plural = true): string
{
    $base = eetvoorkeur_is_meatless($eetvoorkeur) ? 'falaffelballetje' : 'gehaktballetje';
    return $plural ? $base . 's' : $base;
}

/**
 * Veilig IP-block check.
 */
function is_ip_blocked(string $ip): bool
{
    try {
        $stmt = db()->prepare('SELECT 1 FROM ipblock WHERE IP = ? LIMIT 1');
        $stmt->execute([$ip]);
        return (bool) $stmt->fetchColumn();
    } catch (Throwable) {
        return false;
    }
}

/**
 * Eenvoudige deterministische paginatiegegevens.
 */
function pagination_meta(int $total, int $perPage, int $currentPage): array
{
    $totalPages = max(1, (int) ceil($total / max(1, $perPage)));
    $currentPage = max(1, min($currentPage, $totalPages));
    return [
        'total' => $total,
        'per_page' => $perPage,
        'page' => $currentPage,
        'total_pages' => $totalPages,
        'offset' => ($currentPage - 1) * $perPage,
    ];
}

/**
 * Bepaal of er nog gereageerd mag worden op een item (nieuws, krachtterm, mededeling,
 * recensie of onderschriftfoto).
 *
 * Regels:
 * - Ingelogde admins (`rang === 'a'`): altijd open.
 * - Alles ouder dan 2026 (`datum < 2026-01-01` of ongeldig): altijd gesloten.
 * - Vanaf 2026 en niet ouder dan 2 maanden: altijd open.
 * - Vanaf 2026 en ouder dan 2 maanden: alleen open als er minder dan 5 reacties zijn
 *   EN (er nog 0 reacties zijn OF de laatste/nieuwste reactie ouder is dan 14 dagen).
 *
 * @param array<int, array<string, mixed>> $reactions
 * @return array{open: bool, reason: string}
 */
function check_comments_open(
    ?string $itemDate,
    array $reactions = [],
    string $nounSingular = 'reactie',
    string $nounPlural = 'reacties'
): array {
    if (function_exists('is_admin') && is_admin()) {
        return ['open' => true, 'reason' => ''];
    }

    $dateStr = substr(trim((string) ($itemDate ?? '')), 0, 10);
    if ($dateStr === '' || str_starts_with($dateStr, '0000-') || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
        return [
            'open' => false,
            'reason' => "Het plaatsen van {$nounPlural} is gesloten: dit bericht heeft geen geldige datum vanaf 2026.",
        ];
    }

    if ($dateStr < '2026-01-01') {
        return [
            'open' => false,
            'reason' => "Het plaatsen van {$nounPlural} is gesloten: op berichten ouder dan 2026 kan niet meer worden gereageerd.",
        ];
    }

    $tz = new DateTimeZone((string) app_config('app.timezone', 'Europe/Amsterdam'));
    $today = new DateTimeImmutable('today', $tz);
    $cutoff2Months = $today->modify('-2 months')->format('Y-m-d');

    if ($dateStr >= $cutoff2Months) {
        return ['open' => true, 'reason' => ''];
    }

    $count = count($reactions);
    if ($count >= 5) {
        return [
            'open' => false,
            'reason' => "Het plaatsen van {$nounPlural} is gesloten: dit bericht is ouder dan 2 maanden en heeft al 5 of meer {$nounPlural}.",
        ];
    }

    if ($count === 0) {
        return ['open' => true, 'reason' => ''];
    }

    $latestTs = null;
    foreach ($reactions as $r) {
        $rDate = substr(trim((string) ($r['datum'] ?? '')), 0, 10);
        if ($rDate === '' || str_starts_with($rDate, '0000-') || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $rDate)) {
            continue;
        }
        $rTime = trim((string) ($r['tijd'] ?? ''));
        if (!preg_match('/^\d{2}:\d{2}(?::\d{2})?$/', $rTime)) {
            $rTime = '00:00:00';
        } elseif (strlen($rTime) === 5) {
            $rTime .= ':00';
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', "{$rDate} {$rTime}", $tz);
        if ($dt === false) {
            continue;
        }
        $ts = $dt->getTimestamp();
        if ($latestTs === null || $ts > $latestTs) {
            $latestTs = $ts;
        }
    }

    if ($latestTs === null) {
        return ['open' => true, 'reason' => ''];
    }

    $cutoff14DaysTs = (new DateTimeImmutable('now', $tz))->modify('-14 days')->getTimestamp();
    if ($latestTs >= $cutoff14DaysTs) {
        return [
            'open' => false,
            'reason' => "Het plaatsen van {$nounPlural} is gesloten: dit bericht is ouder dan 2 maanden en de laatste {$nounSingular} is minder dan 14 dagen oud.",
        ];
    }

    return ['open' => true, 'reason' => ''];
}
