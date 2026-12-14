<?php
declare(strict_types=1);

function config(): array {
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/../config.php';
        $cfg = file_exists($file) ? require $file : require __DIR__ . '/../config.sample.php';
    }
    return $cfg;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . config()['db_path'], null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA journal_mode=WAL');
    }
    return $pdo;
}

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function categories(): array {
    return [
        'c360'      => '360度カメラ',
        'action'    => 'アクションカメラ',
        'pocket'    => '小型カメラ',
        'gimbalcam' => 'ジンバルカメラ',
        'gimbal'    => 'ジンバル',
        'webcam'    => 'Webカメラ',
        'audio'     => 'オーディオ',
        'other'     => 'その他',
    ];
}

function status_label(string $s): string {
    return ['owned' => '所有', 'reviewed' => 'レビュー済み', 'considering' => '検討中', 'none' => ''][$s] ?? '';
}

function price_fmt(?int $yen): string {
    return $yen === null ? '価格未設定' : '¥' . number_format($yen);
}

function affiliate_links_map(): array {
    static $map = null;
    if ($map === null) {
        $file = __DIR__ . '/../data/affiliate_links.json';
        $decoded = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        $map = is_array($decoded) ? $decoded : [];
    }
    return $map;
}

function merge_affiliate_links(array $p): array {
    $ov = affiliate_links_map()[$p['model_key'] ?? ''] ?? null;
    if (is_array($ov)) {
        foreach (['link_official', 'link_amazon', 'link_rakuten', 'link_a8', 'links_checked_at'] as $k) {
            if (array_key_exists($k, $ov) && is_string($ov[$k])) {
                $p[$k] = $ov[$k];
            }
        }
    }
    return $p;
}

function sync_affiliate_links_json(string $modelKey, string $official, string $amazon, string $rakuten, string $a8, string $checkedAt): void {
    $file = __DIR__ . '/../data/affiliate_links.json';
    $map = is_file($file) ? json_decode((string)file_get_contents($file), true) : [];
    if (!is_array($map)) $map = [];
    $map[$modelKey] = [
        'link_official'    => $official,
        'link_amazon'      => $amazon,
        'link_rakuten'     => $rakuten,
        'link_a8'          => $a8,
        'links_checked_at' => $checkedAt,
    ];
    @file_put_contents($file, json_encode($map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX);
}

function all_products(): array {
    $rows = db()->query('SELECT * FROM products ORDER BY sort_order, id')->fetchAll();
    return array_map('merge_affiliate_links', $rows);
}

function product_by_key(string $key): ?array {
    $st = db()->prepare('SELECT * FROM products WHERE model_key = ?');
    $st->execute([$key]);
    $row = $st->fetch();
    return $row === false ? null : merge_affiliate_links($row);
}

function base_url(): string {
    $b = config()['base_url'];
    if ($b !== '') return rtrim($b, '/');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^[A-Za-z0-9.-]+(?::\d+)?$/', $host)) $host = 'localhost';
    // Support subdirectory deployment: derive the site root from the script path.
    $dir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
    if (str_ends_with($dir, '/admin')) $dir = substr($dir, 0, -6);
    return $https . '://' . $host . $dir;
}

function url(string $path = ''): string { return base_url() . '/' . ltrim($path, '/'); }

function news_data(): array {
    static $data = null;
    if ($data === null) {
        $file = __DIR__ . '/../data/news.json';
        $decoded = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        $data = is_array($decoded) ? $decoded : ['news' => [], 'links' => []];
    }
    return $data;
}

function ensure_inquiries_table(): void {
    db()->exec('CREATE TABLE IF NOT EXISTS inquiries (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL,
        subject TEXT NOT NULL DEFAULT "",
        message TEXT NOT NULL,
        created_at TEXT NOT NULL
    )');
}

function all_reviews(): array {
    static $list = null;
    if ($list === null) {
        $file = __DIR__ . '/../data/reviews.json';
        $decoded = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        $list = (is_array($decoded) && isset($decoded['reviews']) && is_array($decoded['reviews']))
            ? $decoded['reviews']
            : [];
    }
    return $list;
}

function review_by_slug(string $slug): ?array {
    foreach (all_reviews() as $r) {
        if (($r['slug'] ?? '') === $slug) return $r;
    }
    return null;
}

function reviews_for_product(string $modelKey): array {
    return array_values(array_filter(all_reviews(), fn($r) => ($r['product_key'] ?? '') === $modelKey));
}
