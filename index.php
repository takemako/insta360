<?php
declare(strict_types=1);
require __DIR__ . '/app/db.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
// When deployed in a subdirectory, strip the script dir.
$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
if ($scriptDir !== '' && str_starts_with($path, $scriptDir)) $path = substr($path, strlen($scriptDir));
$path = '/' . trim($path, '/');
if ($path === '/index.php') $path = '/';

function render(string $view, array $vars, string $title, string $desc, array $meta = []): void {
    if (!empty($meta['breadcrumbs'])) {
        $items = [];
        foreach ($meta['breadcrumbs'] as $i => $bc) {
            $entry = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $bc[0]];
            if (!empty($bc[1])) $entry['item'] = $bc[1];
            $items[] = $entry;
        }
        $meta['json_ld'] = $meta['json_ld'] ?? [];
        $meta['json_ld'][] = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
    }
    extract($vars);
    ob_start(); include __DIR__ . '/app/views/' . $view . '.php'; $content = ob_get_clean();
    include __DIR__ . '/app/views/layout.php';
}

if ($path === '/') {
    $ld = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => config()['site_name'],
        'description' => config()['site_tagline'],
        'url' => url(),
    ];
    render('home', ['products' => all_products()], 'トップ', config()['site_tagline'], [
        'canonical' => url(),
        'json_ld' => [$ld],
    ]);
    exit;
}
if (preg_match('#^/category/([a-z0-9_-]+)$#', $path, $m) && isset(categories()[$m[1]])) {
    $items = array_values(array_filter(all_products(), fn($p) => $p['category'] === $m[1]));
    $sort = $_GET['sort'] ?? 'order';
    if ($sort === 'price_asc')  usort($items, fn($a, $b) => ($a['price_jpy'] ?? PHP_INT_MAX) <=> ($b['price_jpy'] ?? PHP_INT_MAX));
    if ($sort === 'price_desc') usort($items, fn($a, $b) => ($b['price_jpy'] ?? -1) <=> ($a['price_jpy'] ?? -1));
    $ownedOnly = !empty($_GET['owned']);
    if ($ownedOnly) $items = array_values(array_filter($items, fn($p) => in_array($p['status'], ['owned', 'reviewed'], true)));
    $catUrl = url('category/' . $m[1]);
    $catName = categories()[$m[1]];
    render('category', ['cat' => $m[1], 'items' => $items, 'sort' => $sort, 'ownedOnly' => $ownedOnly],
        $catName, config()['site_name'] . 'の' . $catName . '一覧', [
            'canonical' => $catUrl,
            'breadcrumbs' => [
                ['ホーム', url()],
                [$catName, $catUrl],
            ],
        ]);
    exit;
}
if (preg_match('#^/product/([a-z0-9_-]+)$#', $path, $m)) {
    $p = product_by_key($m[1]);
    if ($p) {
        $desc = function_exists('mb_substr') ? mb_substr($p['specs'], 0, 120) : substr($p['specs'], 0, 360);
        $prodUrl = url('product/' . $p['model_key']);
        $ogImage = $p['image_path'] ? url($p['image_path']) : '';
        $catName = categories()[$p['category']] ?? $p['category'];
        $productLd = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $p['name'],
            'description' => $p['specs'],
            'brand' => ['@type' => 'Brand', 'name' => 'Insta360'],
            'url' => $prodUrl,
        ];
        if ($ogImage !== '') $productLd['image'] = $ogImage;
        if ($p['price_jpy'] !== null && $p['price_jpy'] !== '') {
            $productLd['offers'] = [
                '@type' => 'Offer',
                'priceCurrency' => 'JPY',
                'price' => (int)$p['price_jpy'],
                'url' => $p['source_url'] ?: $prodUrl,
            ];
        }
        render('product', ['p' => $p], $p['name'], $desc, [
            'canonical' => $prodUrl,
            'og_type' => 'product',
            'og_image' => $ogImage,
            'json_ld' => [$productLd],
            'breadcrumbs' => [
                ['ホーム', url()],
                [$catName, url('category/' . $p['category'])],
                [$p['name'], $prodUrl],
            ],
        ]);
        exit;
    }
}
if ($path === '/compare') {
    $keys = array_filter(explode(',', (string)($_GET['ids'] ?? '')));
    $items = [];
    foreach (array_slice($keys, 0, 3) as $k) { $p = product_by_key(trim($k)); if ($p) $items[] = $p; }
    render('compare', ['items' => $items], '製品比較', '製品のスペック・価格比較', [
        'canonical' => url('compare'),
        'robots' => 'noindex, follow',
        'breadcrumbs' => [
            ['ホーム', url()],
            ['製品比較', url('compare')],
        ],
    ]);
    exit;
}
$staticPages = [
    '/about'      => ['view' => 'about',      'title' => '運営者情報',                 'desc' => config()['site_name'] . 'の運営者情報・データ掲載方針'],
    '/privacy'    => ['view' => 'privacy',    'title' => 'プライバシーポリシー',       'desc' => config()['site_name'] . 'のプライバシーポリシー・アクセス解析・Cookieについて'],
    '/disclaimer' => ['view' => 'disclaimer', 'title' => '免責事項・著作権・広告表記', 'desc' => config()['site_name'] . 'の免責事項・著作権・商標権・広告表記について'],
];
if (isset($staticPages[$path])) {
    $sp = $staticPages[$path];
    $pageUrl = url(ltrim($path, '/'));
    render($sp['view'], [], $sp['title'], $sp['desc'], [
        'canonical' => $pageUrl,
        'breadcrumbs' => [
            ['ホーム', url()],
            [$sp['title'], $pageUrl],
        ],
    ]);
    exit;
}
if ($path === '/contact') {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
    $csrf = $_SESSION['contact_csrf'] ??= bin2hex(random_bytes(16));
    $form = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
    $error = '';
    $sent = false;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $form['name']    = trim((string)($_POST['name'] ?? ''));
        $form['email']   = trim((string)($_POST['email'] ?? ''));
        $form['subject'] = trim((string)($_POST['subject'] ?? ''));
        $form['message'] = trim((string)($_POST['message'] ?? ''));
        $hp = trim((string)($_POST['website'] ?? ''));
        if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
            $error = 'ページを再読み込みしてからもう一度送信してください。';
        } elseif ($hp !== '') {
            // Honeypot triggered: silently accept without saving
            $sent = true;
        } elseif ($form['name'] === '' || $form['email'] === '' || $form['message'] === '') {
            $error = 'お名前・メールアドレス・お問い合わせ内容は必須です。';
        } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'メールアドレスの形式が正しくありません。';
        } elseif (strlen($form['message']) > 9000) {
            $error = 'お問い合わせ内容が長すぎます。';
        } else {
            ensure_inquiries_table();
            $st = db()->prepare('INSERT INTO inquiries (name, email, subject, message, created_at) VALUES (?, ?, ?, ?, ?)');
            $st->execute([$form['name'], $form['email'], $form['subject'], $form['message'], date('Y-m-d H:i:s')]);
            $_SESSION['contact_csrf'] = bin2hex(random_bytes(16));
            $sent = true;
        }
    }
    $pageUrl = url('contact');
    render('contact', ['csrf' => $csrf, 'form' => $form, 'error' => $error, 'sent' => $sent],
        'お問い合わせ', config()['site_name'] . 'へのお問い合わせフォーム', [
            'canonical' => $pageUrl,
            'breadcrumbs' => [
                ['ホーム', url()],
                ['お問い合わせ', $pageUrl],
            ],
        ]);
    exit;
}
if ($path === '/reviews') {
    $pageUrl = url('reviews');
    render('reviews', ['reviews' => all_reviews()], 'レビュー記事一覧', config()['site_name'] . 'のInsta360実機レビュー・比較検証記事一覧', [
        'canonical' => $pageUrl,
        'breadcrumbs' => [
            ['ホーム', url()],
            ['レビュー記事', $pageUrl],
        ],
    ]);
    exit;
}
if (preg_match('#^/review/([a-z0-9_-]+)$#', $path, $m)) {
    $r = review_by_slug($m[1]);
    if ($r) {
        $revUrl = url('review/' . $r['slug']);
        $prod = !empty($r['product_key']) ? product_by_key($r['product_key']) : null;
        $eye = (string)($r['eyecatch'] ?? '');
        $ogImg = ($eye !== '' && preg_match('#^https?://#i', $eye)) ? $eye : ($eye !== '' ? url($eye) : '');
        if ($ogImg === '' && $prod && !empty($prod['image_path'])) $ogImg = url($prod['image_path']);
        $articleLd = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $r['title'],
            'description' => $r['description'] ?? '',
            'datePublished' => $r['published_at'] ?? '',
            'dateModified' => $r['updated_at'] ?? ($r['published_at'] ?? ''),
            'mainEntityOfPage' => $revUrl,
            'author' => ['@type' => 'Organization', 'name' => config()['operator_name'] ?? config()['site_name']],
            'publisher' => ['@type' => 'Organization', 'name' => config()['site_name']],
        ];
        if ($ogImg !== '') $articleLd['image'] = $ogImg;
        render('review', ['r' => $r, 'product' => $prod], $r['title'], (string)($r['description'] ?? ''), [
            'canonical' => $revUrl,
            'og_type' => 'article',
            'og_image' => $ogImg,
            'json_ld' => [$articleLd],
            'breadcrumbs' => [
                ['ホーム', url()],
                ['レビュー記事', url('reviews')],
                [$r['title'], $revUrl],
            ],
        ]);
        exit;
    }
}
if ($path === '/sitemap') {
    $pageUrl = url('sitemap');
    render('sitemap', ['products' => all_products(), 'reviews' => all_reviews()], 'サイトマップ', config()['site_name'] . 'の全カテゴリ・全製品・サイト情報ページ一覧', [
        'canonical' => $pageUrl,
        'breadcrumbs' => [
            ['ホーム', url()],
            ['サイトマップ', $pageUrl],
        ],
    ]);
    exit;
}
if ($path === '/robots.txt') {
    header('Content-Type: text/plain; charset=UTF-8');
    $adminPath = parse_url(url('admin/'), PHP_URL_PATH) ?: '/admin/';
    echo "User-agent: *\nAllow: /\nDisallow: " . $adminPath . "\nSitemap: " . url('sitemap.xml') . "\n";
    exit;
}
if ($path === '/sitemap.xml') {
    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    echo '<url><loc>' . e(url()) . "</loc></url>\n";
    foreach (categories() as $k => $_) echo '<url><loc>' . e(url('category/' . $k)) . "</loc></url>\n";
    foreach (all_products() as $p) echo '<url><loc>' . e(url('product/' . $p['model_key'])) . '</loc><lastmod>' . e(substr($p['updated_at'], 0, 10)) . "</lastmod></url>\n";
    echo '<url><loc>' . e(url('reviews')) . "</loc></url>\n";
    foreach (all_reviews() as $r) echo '<url><loc>' . e(url('review/' . $r['slug'])) . '</loc><lastmod>' . e(substr((string)($r['updated_at'] ?: $r['published_at']), 0, 10)) . "</lastmod></url>\n";
    foreach (['about', 'privacy', 'disclaimer', 'contact', 'sitemap'] as $slug) echo '<url><loc>' . e(url($slug)) . "</loc></url>\n";
    echo "</urlset>\n";
    exit;
}
http_response_code(404);
render('404', [], 'ページが見つかりません', '', [
    'robots' => 'noindex',
    'breadcrumbs' => [
        ['ホーム', url()],
        ['ページが見つかりません', ''],
    ],
]);
