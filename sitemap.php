<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$publicUrl = rtrim((string) app_config('app.public_url', ''), '/');
if ($publicUrl === '') {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $publicUrl = ($isHttps ? 'https://' : 'http://') . (string) ($_SERVER['HTTP_HOST'] ?? 'ballenbak.net');
}

$urls = [
    $publicUrl . '/',
    $publicUrl . '/archief',
    $publicUrl . '/krachttermen',
    $publicUrl . '/onderschriften',
    $publicUrl . '/mededelingen',
    $publicUrl . '/recensies',
    $publicUrl . '/gebruikers',
    $publicUrl . '/linkies',
    $publicUrl . '/faq',
    $publicUrl . '/zoeken',
];

foreach (['nieuws', 'krachttermen', 'onderschriften', 'mededelingen', 'recensies', 'gebruikers'] as $page) {
    foreach (item_titles($page) as $id => $title) {
        $segment = canonical_item_segment($page, $id);
        if ($segment !== null) {
            $urls[] = $publicUrl . '/' . $page . '/' . rawurlencode($segment);
        }
    }
}

header('Content-Type: application/xml; charset=UTF-8');
echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach (array_unique($urls) as $url) {
    echo "  <url><loc>" . htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc></url>\n";
}
echo "</urlset>\n";
