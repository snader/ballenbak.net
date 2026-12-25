<?php
declare(strict_types=1);

/**
 * Clean URL router voor Ballenbak.net (zonder .php in de URL).
 *
 * Werkt zowel onder DDEV nginx-fpm (`try_files $uri $uri/ /index.php?$query_string`)
 * als onder Apache via het meegeleverde `.htaccess`-bestand.
 */

/**
 * Alle bekende publieke pagina's.
 *
 * @return array<string, string> slug => php-bestand (relatief aan projectroot)
 */
function clean_route_pages(): array
{
    return [
        'nieuws' => 'nieuws.php',
        'archief' => 'archief.php',
        'krachttermen' => 'krachttermen.php',
        'onderschriften' => 'onderschriften.php',
        'mededelingen' => 'mededelingen.php',
        'recensies' => 'recensies.php',
        'gebruikers' => 'gebruikers.php',
        'linkies' => 'linkies.php',
        'faq' => 'faq.php',
        'zoeken' => 'zoeken.php',
        'login' => 'login.php',
        'register' => 'register.php',
        'activeer' => 'activeer.php',
        'profiel' => 'profiel.php',
    ];
}

/**
 * Whitelist van API-endpoints die ook zonder `.php` bereikbaar zijn.
 *
 * @return array<string, string>
 */
function clean_route_api(): array
{
    return [
        'headlines' => 'api/headlines.php',
        'poll' => 'api/poll.php',
        'meellijst' => 'api/meellijst.php',
        'reactie' => 'api/reactie.php',
        'reactie_modereren' => 'api/reactie_modereren.php',
        'reactie_verwijder' => 'api/reactie_verwijder.php',
        'onderschrift' => 'api/onderschrift.php',
        'onderschrift_verwijder' => 'api/onderschrift_verwijder.php',
    ];
}

/**
 * Haal het relatieve aanvraagpad op (zonder query string en zonder `app.base_url`-prefix).
 */
function current_request_path(): string
{
    $rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $path = (string) (parse_url($rawUri, PHP_URL_PATH) ?: '/');
    $base = rtrim((string) app_config('app.base_url', ''), '/');
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
        if ($path === '') {
            $path = '/';
        }
    }
    return '/' . ltrim($path, '/');
}

/**
 * Resolve een clean URL naar het bijbehorende PHP-bestand + extra GET-parameters.
 * Retourneert:
 * - null wanneer de homepage ('/' of '/index.php') gerenderd moet worden.
 * - ['file' => string, 'params' => array<string, string>] bij een geldige route.
 * - ['not_found' => true] bij een onbekende URL.
 *
 * @return array{file?: string, params?: array<string, string>, not_found?: bool}|null
 */
function resolve_clean_route(?string $requestPath = null): ?array
{
    $path = $requestPath ?? current_request_path();
    $trimmed = trim($path, '/');

    if ($trimmed === '' || $trimmed === 'index.php') {
        return null;
    }

    if ($trimmed === 'sitemap.xml') {
        return [
            'file' => dirname(__DIR__) . '/sitemap.php',
            'params' => [],
        ];
    }

    $root = dirname(__DIR__);
    $segments = explode('/', $trimmed);
    $first = strtolower($segments[0]);
    $count = count($segments);

    // API-routes: /api/<endpoint>
    if ($first === 'api' && $count === 2) {
        $api = clean_route_api();
        $endpoint = strtolower($segments[1]);
        if (isset($api[$endpoint])) {
            return [
                'file' => $root . '/' . $api[$endpoint],
                'params' => [],
            ];
        }
        return ['not_found' => true];
    }

    $pages = clean_route_pages();
    if (!isset($pages[$first])) {
        return ['not_found' => true];
    }

    // /<pagina>
    if ($count === 1) {
        return [
            'file' => $root . '/' . $pages[$first],
            'params' => [],
        ];
    }

    // /<pagina>/<param>
    if ($count === 2) {
        $param = $segments[1];
        $idPages = ['nieuws', 'krachttermen', 'onderschriften', 'mededelingen', 'recensies', 'gebruikers'];
        if (in_array($first, $idPages, true)) {
            $id = ctype_digit($param) && (int) $param > 0
                ? (int) $param
                : resolve_item_id_by_segment($first, $param);
            if ($id === null || $id <= 0) {
                return ['not_found' => true];
            }

            $canonical = canonical_item_segment($first, $id);
            if ($canonical === null) {
                return ['not_found' => true];
            }
            if ($param !== $canonical) {
                $base = rtrim((string) app_config('app.base_url', ''), '/');
                $target = ($base === '' ? '' : $base) . '/' . $first . '/' . rawurlencode($canonical);
                if (!empty($_SERVER['QUERY_STRING'])) {
                    $target .= '?' . $_SERVER['QUERY_STRING'];
                }
                header('Location: ' . $target, true, 301);
                exit;
            }
            return [
                'file' => $root . '/' . $pages[$first],
                'params' => ['id' => (string) $id],
            ];
        }
        if ($first === 'faq' && preg_match('/^[a-z0-9_]+$/i', $param)) {
            return [
                'file' => $root . '/' . $pages[$first],
                'params' => ['tekst' => strtolower($param)],
            ];
        }
    }

    return ['not_found' => true];
}

/**
 * Stuur directe GET/HEAD-verzoeken naar oude `.php`-pagina's (zoals `/krachttermen.php?id=209`)
 * permanent (301) door naar de schone titel-URL (`/krachttermen/<titel>`).
 * Laat POST-verzoeken, API-endpoints en historische `?onfo=`/`?o=`/`?bal=` URL's ongemoeid
 * zodat die in één enkele hop worden afgehandeld.
 */
function maybe_redirect_legacy_php(): void
{
    if (PHP_SAPI === 'cli' || defined('BB_ROUTED')) {
        return;
    }

    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if ($method !== 'GET' && $method !== 'HEAD') {
        return;
    }

    $path = current_request_path();
    $trimmed = trim($path, '/');

    // Alleen directe top-level .php pagina's doorsturen (geen /api/*.php, geen assets)
    if (!str_ends_with(strtolower($trimmed), '.php') || str_contains($trimmed, '/')) {
        return;
    }

    // Laat historische Ballenbak query-routes (?onfo=, ?o=, ?bal=) direct door index.php in 1 hop omleiden
    if (strtolower($trimmed) === 'index.php' && resolve_legacy_query_route($_GET) !== null) {
        return;
    }

    $allowed = array_values(clean_route_pages());
    $allowed[] = 'index.php';
    if (!in_array(strtolower($trimmed), $allowed, true)) {
        return;
    }

    $target = url(strtolower($trimmed), $_GET);
    $currentFull = $path . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
    if ($target === $currentFull) {
        return;
    }

    header('Location: ' . $target, true, 301);
    exit;
}
