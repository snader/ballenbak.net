<?php
declare(strict_types=1);

/**
 * Kopieer dit bestand naar config.local.php om instellingen voor productie te overschrijven.
 */
return [
    'app' => [
        'debug' => false,
        'allow_guest_reactions' => false,
    ],
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'ballenbak',
        'user' => 'ballenbak_user',
        'pass' => 'VERANDER_DIT_WACHTWOORD',
    ],
];
