<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$options = (array) app_config('app.headlines_options', [10, 20, 30, 50]);
$limit = (int) ($_GET['items'] ?? app_config('app.headlines_default', 10));
if (!in_array($limit, $options, true)) {
    $limit = (int) app_config('app.headlines_default', 10);
}
$_SESSION['_headlines_limit'] = $limit;

$items = get_latest_news($limit);
$html = render_headlines_grouped($items);

json_response([
    'ok' => true,
    'limit' => $limit,
    'html' => $html,
]);
