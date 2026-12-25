<?php
declare(strict_types=1);

/**
 * Ballenbak.net configuratie.
 * Standaard afgestemd op DDEV (MariaDB 11.8, host 'db', user/pass/db 'db').
 * Voor productie kun je config/config.local.php aanmaken of environment variables zetten.
 */

$defaults = [
    'app' => [
        'name' => 'ballenbak.net',
        'tagline' => 'onzin met een verlengsnoer',
        'public_url' => (getenv('IS_DDEV_PROJECT') === 'true' ? '' : 'https://ballenbak.net'),
        'base_url' => '', // leeg = automatisch relatief vanaf docroot
        'timezone' => 'Europe/Amsterdam',
        'debug' => (getenv('IS_DDEV_PROJECT') === 'true'),
        'allow_guest_reactions' => false, // standaard alleen ingelogde actieve ballen (zoals in het 2003-plan)
        'headlines_default' => 10,
        'headlines_options' => [10, 20, 30, 50],
        'sidebar_news_count' => 10,
        'sidebar_reactions_count' => 20,
        'sidebar_krachttermen_count' => 10,
        'sidebar_mededelingen_count' => 10,
        'archive_per_page' => 30,
        'sponsor_name' => 'Voorn Multimedia',
        'sponsor_subtitle' => 'Sponsor van Ballenbak.net',
    ],
    'db' => [
        'host' => getenv('DB_HOST') ?: (getenv('IS_DDEV_PROJECT') === 'true' ? 'db' : '127.0.0.1'),
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'name' => getenv('DB_NAME') ?: (getenv('IS_DDEV_PROJECT') === 'true' ? 'db' : 'ballenbak'),
        'user' => getenv('DB_USER') ?: (getenv('IS_DDEV_PROJECT') === 'true' ? 'db' : 'root'),
        'pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : (getenv('IS_DDEV_PROJECT') === 'true' ? 'db' : ''),
        'charset' => 'utf8mb4',
    ],
];

$localConfigFile = __DIR__ . '/config.local.php';
if (is_file($localConfigFile)) {
    $local = require $localConfigFile;
    if (is_array($local)) {
        $defaults = array_replace_recursive($defaults, $local);
    }
}

return $defaults;
