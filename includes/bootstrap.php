<?php
declare(strict_types=1);

/**
 * Bootstrap voor alle Ballenbak.net pagina's en API endpoints.
 */

$GLOBALS['__bb_config'] = require dirname(__DIR__) . '/config/config.php';

function app_config(?string $key = null, mixed $default = null): mixed
{
    $cfg = $GLOBALS['__bb_config'] ?? [];
    if ($key === null) {
        return $cfg;
    }
    $parts = explode('.', $key);
    $cur = $cfg;
    foreach ($parts as $part) {
        if (!is_array($cur) || !array_key_exists($part, $cur)) {
            return $default;
        }
        $cur = $cur[$part];
    }
    return $cur;
}

date_default_timezone_set((string) app_config('app.timezone', 'Europe/Amsterdam'));

$debug = (bool) app_config('app.debug', false);
ini_set('display_errors', $debug ? '1' : '0');
error_reporting($debug ? E_ALL : E_ALL & ~E_DEPRECATED & ~E_NOTICE);

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $isHttps,
    ]);
    session_name('ballenbak_sess');
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/router.php';
require_once __DIR__ . '/smilies.php';
require_once __DIR__ . '/topic_icons.php';
require_once __DIR__ . '/bbcode.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/repository.php';
require_once __DIR__ . '/views.php';
require_once __DIR__ . '/layout.php';

maybe_redirect_legacy_php();
