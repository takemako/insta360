<?php
declare(strict_types=1);
require __DIR__ . '/app/db.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
// When deployed in a subdirectory, strip the script dir.
$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
if ($scriptDir !== '' && str_starts_with($path, $scriptDir)) $path = substr($path, strlen($scriptDir));
$path = '/' . trim($path, '/');
if ($path === '/index.php') $path = '/';

function render(string $view, array $vars, string $title, string $desc): void {
    extract($vars);
    ob_start(); include __DIR__ . '/app/views/' . $view . '.php'; $content = ob_get_clean();
    include __DIR__ . '/app/views/layout.php';
}

if ($path === '/') {
    render('home', ['products' => all_products()], 'トップ', config()['site_tagline']);
    exit;
}
if (preg_match('#^/category/([a-z0-9_-]+)$#', $path, $m) && isset(categories()[$m[1]])) {
    $items = array_values(array_filter(all_products(), fn($p) => $p['category'] === $m[1]));
    $sort = $_GET['sort'] ?? 'order';
    if ($sort === 'price_asc')  usort($items, fn($a, $b) => ($a['price_jpy'] ?? PHP_INT_MAX) <=> ($b['price_jpy'] ?? PHP_INT_MAX));
    if ($sort === 'price_desc') usort($items, fn($a, $b) => ($b['price_jpy'] ?? -1) <=> ($a['price_jpy'] ?? -1));
    $ownedOnly = !empty($_GET['owned']);
    if ($ownedOnly) $items = array_values(array_filter($items, fn($p) => in_array($p['status'], ['owned', 'reviewed'], true)));
    render('category', ['cat' => $m[1], 'items' => $items, 'sort' => $sort, 'ownedOnly' => $ownedOnly],
        categories()[$m[1]], config()['site_name'] . 'の' . categories()[$m[1]] . '一覧');
    exit;
}
if (preg_match('#^/product/([a-z0-9_-]+)$#', $path, $m)) {
    $p = product_by_key($m[1]);
    if ($p) { render('product', ['p' => $p], $p['name'], (function_exists('mb_substr') ? mb_substr($p['specs'], 0, 120) : substr($p['specs'], 0, 360))); exit; }
}
if ($path === '/compare') {
    $keys = array_filter(explode(',', (string)($_GET['ids'] ?? '')));
    $items = [];
    foreach (array_slice($keys, 0, 3) as $k) { $p = product_by_key(trim($k)); if ($p) $items[] = $p; }
    render('compare', ['items' => $items], '製品比較', '製品のスペック・価格比較');
    exit;
}
if ($path === '/sitemap.xml') {
    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    echo '<url><loc>' . e(url()) . "</loc></url>\n";
    foreach (categories() as $k => $_) echo '<url><loc>' . e(url('category/' . $k)) . "</loc></url>\n";
    foreach (all_products() as $p) echo '<url><loc>' . e(url('product/' . $p['model_key'])) . '</loc><lastmod>' . e(substr($p['updated_at'], 0, 10)) . "</lastmod></url>\n";
    echo "</urlset>\n";
    exit;
}
http_response_code(404);
render('404', [], 'ページが見つかりません', '');
