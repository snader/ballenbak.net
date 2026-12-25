<?php
declare(strict_types=1);

/**
 * CLI-script om alle nieuwsberichten in `nieuws` en `archief_nieuws` te classificeren
 * en het gekozen onderwerp-icoon (max. 30 vaste keys) op te slaan in de kolom `icoon`.
 *
 * Gebruik:
 *   php scripts/classify_icons.php                # classificeer en sla op in DB
 *   php scripts/classify_icons.php --dry-run      # alleen statistieken tonen, niets wijzigen
 *   php scripts/classify_icons.php --only-empty   # alleen berichten zonder icoon bijwerken
 *   php scripts/classify_icons.php --debug=3824   # toon scores per categorie voor één ID
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Dit script kan alleen via de command line worden uitgevoerd.\n");
}

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$args = array_slice($argv, 1);
$dryRun = in_array('--dry-run', $args, true);
$onlyEmpty = in_array('--only-empty', $args, true);
$debugId = null;

foreach ($args as $arg) {
    if (str_starts_with($arg, '--debug=')) {
        $debugId = (int) substr($arg, 8);
    }
}

$pdo = db();

if ($debugId !== null && $debugId > 0) {
    $article = get_news_by_id($debugId);
    if (!$article) {
        fwrite(STDERR, "Bericht ID {$debugId} niet gevonden.\n");
        exit(1);
    }
    $res = classify_news_topic_details(
        (string) ($article['kop'] ?? ''),
        (string) ($article['nieuws'] ?? ''),
        isset($article['afb']) ? (string) $article['afb'] : null
    );
    echo "ID: {$debugId} ({$article['bron_tabel']})\n";
    echo "Kop: {$article['kop']}\n";
    echo "Gekozen icoon: {$res['icoon']} (score: {$res['score']})\n";
    echo "Alle scores:\n";
    foreach ($res['scores'] as $k => $v) {
        echo sprintf("  %-13s %.2f\n", $k, $v);
    }
    exit(0);
}

if (!$dryRun && !news_icoon_column_exists()) {
    echo "Kolom 'icoon' ontbreekt nog in nieuws / archief_nieuws — toevoegen...\n";
    $pdo->exec('ALTER TABLE `nieuws` ADD COLUMN IF NOT EXISTS `icoon` VARCHAR(24) NULL DEFAULT NULL');
    $pdo->exec('ALTER TABLE `archief_nieuws` ADD COLUMN IF NOT EXISTS `icoon` VARCHAR(24) NULL DEFAULT NULL');
}

$tables = [
    'nieuws' => true,
    'archief_nieuws' => false,
];

$counts = [];
$updated = 0;
$processed = 0;

foreach ($tables as $table => $hasAfb) {
    $afbCol = $hasAfb ? 'afb' : 'NULL AS afb';
    $where = ($onlyEmpty && news_icoon_column_exists()) ? "WHERE icoon IS NULL OR icoon = ''" : '';
    $stmt = $pdo->query("SELECT ID, kop, nieuws, {$afbCol} FROM `{$table}` {$where} ORDER BY ID ASC");
    $upd = $dryRun ? null : $pdo->prepare("UPDATE `{$table}` SET icoon = ? WHERE ID = ?");

    if (!$dryRun) {
        $pdo->beginTransaction();
    }

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $id = (int) $row['ID'];
        $icoon = classify_news_topic(
            (string) ($row['kop'] ?? ''),
            (string) ($row['nieuws'] ?? ''),
            isset($row['afb']) ? (string) $row['afb'] : null
        );
        $counts[$icoon] = ($counts[$icoon] ?? 0) + 1;
        $processed++;

        if (!$dryRun && $upd !== null) {
            $upd->execute([$icoon, $id]);
            $updated++;
        }
    }

    if (!$dryRun) {
        $pdo->commit();
    }
}

arsort($counts);
echo sprintf(
    "Klaar! Verwerkt: %d berichten (%s)%s.\n",
    $processed,
    $dryRun ? 'dry-run, geen wijzigingen opgeslagen' : "{$updated} bijgewerkt",
    $onlyEmpty ? ' [alleen lege]' : ''
);
echo 'Gebruikte icoontjes: ' . count($counts) . " / " . count(topic_icon_definitions()) . "\n\n";

$defs = topic_icon_definitions();
foreach ($counts as $key => $cnt) {
    $pct = $processed > 0 ? ($cnt / $processed) * 100 : 0.0;
    $label = $defs[$key][0] ?? $key;
    echo sprintf("  %-13s %4d (%4.1f%%)  %s\n", $key, $cnt, $pct, $label);
}
