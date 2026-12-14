<?php
declare(strict_types=1);
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
]);
session_start();
require __DIR__ . '/../app/db.php';

function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function need_login(): void {
    if (empty($_SESSION['admin'])) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
            $hash = (string)(config()['admin_password_hash'] ?? '');
            if ($hash !== '' && password_verify((string)$_POST['password'], $hash)) {
                session_regenerate_id(true);
                $_SESSION['admin'] = true;
                $_SESSION['csrf'] = bin2hex(random_bytes(16));
                header('Location: ./'); exit;
            }
            sleep(1); // slow down password guessing
            $err = 'パスワードが違います';
        }
        $err = $err ?? '';
        echo '<!DOCTYPE html><html lang="ja"><head><meta charset="UTF-8"><title>管理ログイン</title></head><body>'
           . '<h1>管理ログイン</h1>' . ($err ? '<p style="color:red">' . e($err) . '</p>' : '')
           . '<form method="post"><input type="password" name="password" required>'
           . '<button>ログイン</button></form></body></html>';
        exit;
    }
}
need_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('CSRF'); }
if (($_GET['a'] ?? '') === 'logout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION = [];
    session_destroy();
    header('Location: ./'); exit;
}

$pdo = db();
$action = $_GET['a'] ?? 'list';

if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $fields = ['model_key','name','category','price_note','specs','release_info','source_url',
               'status','memo','review_url','link_official','link_amazon','link_rakuten','link_a8',
               'links_checked_at','price_checked_at'];
    $vals = [];
    foreach ($fields as $f) $vals[$f] = trim((string)($_POST[$f] ?? ''));
    $vals['price_jpy'] = ($_POST['price_jpy'] ?? '') === '' ? null : (int)$_POST['price_jpy'];
    $vals['sort_order'] = (int)($_POST['sort_order'] ?? 0);
    if (!preg_match('/^[a-z0-9_-]+$/', $vals['model_key'])) { http_response_code(400); exit('model_key は英小文字・数字・-・_ のみです'); }
    if (!isset(categories()[$vals['category']])) { http_response_code(400); exit('カテゴリが不正です'); }
    if (!in_array($vals['status'], ['none','owned','reviewed','considering'], true)) { http_response_code(400); exit('使用状況が不正です'); }
    foreach (['source_url','review_url','link_official','link_amazon','link_rakuten','link_a8'] as $k) {
        if ($vals[$k] !== '' && !preg_match('#^https?://#i', $vals[$k])) { http_response_code(400); exit($k . ' は http(s) URL にしてください'); }
    }
    foreach (['links_checked_at','price_checked_at'] as $k) {
        if ($vals[$k] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $vals[$k])) { http_response_code(400); exit($k . ' は YYYY-MM-DD 形式にしてください'); }
    }
    $vals['updated_at'] = date('Y-m-d');
    // optional image upload
    if (!empty($_FILES['image']['tmp_name']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $mime = (string)(getimagesize($_FILES['image']['tmp_name'])['mime'] ?? '');
        $mimeOk = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'][$ext] ?? null;
        if ($mimeOk !== null && $mime === $mimeOk && (int)($_FILES['image']['size'] ?? 0) <= 5 * 1024 * 1024) {
            $rel = 'assets/img/' . $vals['model_key'] . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../' . $rel);
            $vals['image_path'] = $rel;
        }
    }
    try {
    if ($id > 0) {
        $set = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($vals)));
        $st = $pdo->prepare("UPDATE products SET $set WHERE id = :id");
        $vals['id'] = $id; $st->execute($vals);
    } else {
        $cols = implode(', ', array_keys($vals));
        $ph = implode(', ', array_map(fn($k) => ":$k", array_keys($vals)));
        $pdo->prepare("INSERT INTO products ($cols) VALUES ($ph)")->execute($vals);
    }
    sync_affiliate_links_json($vals['model_key'], $vals['link_official'], $vals['link_amazon'], $vals['link_rakuten'], $vals['link_a8'], $vals['links_checked_at']);
    } catch (PDOException $ex) {
        http_response_code(400);
        exit('保存できませんでした。model_key の重複などを確認してください。');
    }
    header('Location: ./'); exit;
}
if ($action === 'save_links' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $st = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) { http_response_code(404); exit('製品が見つかりません'); }
    $official = trim((string)($_POST['link_official'] ?? ''));
    $amazon   = trim((string)($_POST['link_amazon'] ?? ''));
    foreach (['link_official' => $official, 'link_amazon' => $amazon] as $k => $v) {
        if ($v !== '' && !preg_match('#^https?://#i', $v)) { http_response_code(400); exit($k . ' は http(s) URL にしてください'); }
    }
    $today = date('Y-m-d');
    $pdo->prepare('UPDATE products SET link_official = ?, link_amazon = ?, links_checked_at = ?, updated_at = ? WHERE id = ?')
        ->execute([$official, $amazon, $today, $today, $id]);
    sync_affiliate_links_json($row['model_key'], $official, $amazon, (string)$row['link_rakuten'], (string)$row['link_a8'], $today);
    header('Location: ./'); exit;
}
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([(int)$_POST['id']]);
    header('Location: ./'); exit;
}
if ($action === 'delete_inquiry' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    ensure_inquiries_table();
    $pdo->prepare('DELETE FROM inquiries WHERE id = ?')->execute([(int)$_POST['id']]);
    header('Location: ./?a=inquiries'); exit;
}

header('Content-Type: text/html; charset=UTF-8');
echo '<!DOCTYPE html><html lang="ja"><head><meta charset="UTF-8"><title>製品エディター</title>'
   . '<style>body{font-family:sans-serif;max-width:980px;margin:2rem auto;padding:0 1rem}table{border-collapse:collapse;width:100%}td,th{border:1px solid #ccc;padding:.45rem;vertical-align:top}label{display:block;margin:.6rem 0 .2rem;font-weight:700}input,select,textarea{width:100%;padding:.4rem;box-sizing:border-box}.tag-ok{display:inline-block;background:#dcfce7;color:#166534;padding:.1rem .4rem;border-radius:4px;font-size:.78rem;margin-right:.25rem}.tag-no{display:inline-block;background:#f1f5f9;color:#64748b;padding:.1rem .4rem;border-radius:4px;font-size:.78rem;margin-right:.25rem}.quick-box{margin-top:.5rem;padding:.7rem;background:#f8fafc;border:1px solid #cbd5e1;border-radius:6px}</style></head><body>';
echo '<p><a href="./">製品一覧</a> ｜ <a href="./?a=edit">新規追加</a> ｜ <a href="./?a=inquiries">お問い合わせ一覧</a> ｜ <a href="../" target="_blank">公開ページ</a></p>'
   . '<form method="post" action="./?a=logout" style="display:inline"><input type="hidden" name="csrf" value="' . e(csrf()) . '"><button>ログアウト</button></form>';

if ($action === 'inquiries') {
    ensure_inquiries_table();
    $rows = $pdo->query('SELECT * FROM inquiries ORDER BY id DESC')->fetchAll();
    echo '<h1>お問い合わせ一覧（' . count($rows) . '件）</h1>';
    if (!$rows) {
        echo '<p>まだお問い合わせはありません。</p>';
    } else {
        echo '<table><tr><th>日時</th><th>お名前・メール</th><th>件名・内容</th><th></th></tr>';
        foreach ($rows as $r) {
            echo '<tr><td>' . e($r['created_at']) . '</td>'
               . '<td>' . e($r['name']) . '<br>' . e($r['email']) . '</td>'
               . '<td><strong>' . e($r['subject'] ?: '（件名なし）') . '</strong><br>' . nl2br(e($r['message'])) . '</td>'
               . '<td><form method="post" action="./?a=delete_inquiry" onsubmit="return confirm(\'削除しますか？\')">'
               . '<input type="hidden" name="csrf" value="' . e(csrf()) . '"><input type="hidden" name="id" value="' . (int)$r['id'] . '">'
               . '<button>削除</button></form></td></tr>';
        }
        echo '</table>';
    }
} elseif ($action === 'edit') {
    $p = ['id'=>0,'model_key'=>'','name'=>'','category'=>'c360','price_jpy'=>null,'price_note'=>'','specs'=>'',
          'release_info'=>'','source_url'=>'','image_path'=>'','status'=>'none','memo'=>'','review_url'=>'',
          'link_official'=>'','link_amazon'=>'','link_rakuten'=>'','link_a8'=>'','links_checked_at'=>'',
          'price_checked_at'=>'','sort_order'=>0];
    if (!empty($_GET['id'])) {
        $st = $pdo->prepare('SELECT * FROM products WHERE id = ?'); $st->execute([(int)$_GET['id']]);
        $row = $st->fetch();
        if ($row) $p = merge_affiliate_links($row);
    }
    echo '<h1>' . ($p['id'] ? '編集：' . e($p['name']) : '新規製品') . '</h1>';
    echo '<form method="post" action="./?a=save" enctype="multipart/form-data">';
    echo '<input type="hidden" name="csrf" value="' . e(csrf()) . '"><input type="hidden" name="id" value="' . (int)$p['id'] . '">';
    $text = function($k, $label, $rows = 0) use ($p) {
        echo '<label>' . e($label) . '</label>';
        if ($rows > 0) echo '<textarea name="' . $k . '" rows="' . $rows . '">' . e((string)$p[$k]) . '</textarea>';
        else echo '<input name="' . $k . '" value="' . e((string)($p[$k] ?? '')) . '">';
    };
    $text('model_key', '型番キー（URL用、英小文字）'); $text('name', '製品名');
    echo '<label>カテゴリ</label><select name="category">';
    foreach (categories() as $k => $label) echo '<option value="' . e($k) . '"' . ($p['category'] === $k ? ' selected' : '') . '>' . e($label) . '</option>';
    echo '</select>';
    $text('price_jpy', '公式価格（円、空欄=未設定）'); $text('price_note', '価格メモ'); $text('price_checked_at', '価格確認日 YYYY-MM-DD');
    $text('specs', '主な仕様', 5); $text('release_info', '発売情報'); $text('source_url', '出典URL');
    echo '<label>使用状況</label><select name="status">';
    foreach (['none'=>'（なし）','owned'=>'所有','reviewed'=>'レビュー済み','considering'=>'検討中'] as $k => $label)
        echo '<option value="' . $k . '"' . ($p['status'] === $k ? ' selected' : '') . '>' . $label . '</option>';
    echo '</select>';
    $text('memo', 'レビュー・補足メモ（公開）', 4); $text('review_url', 'レビュー記事URL');
    $text('link_official', 'アフィリエイト：公式サイト'); $text('link_amazon', 'アフィリエイト：Amazon');
    $text('link_rakuten', 'アフィリエイト：楽天'); $text('link_a8', 'アフィリエイト：A8等');
    $text('links_checked_at', 'リンク確認日 YYYY-MM-DD'); $text('sort_order', '並び順（数字）');
    echo '<label>製品画像（差し替え時のみ）</label><input type="file" name="image" accept="image/*">';
    if ($p['image_path']) echo '<p>現在の画像：' . e($p['image_path']) . '</p>';
    echo '<p><button type="submit">保存する</button></p></form>';
} else {
    echo '<h1>製品一覧（エディター）</h1><table><tr><th>製品名</th><th>カテゴリ</th><th>価格</th><th>アフィリエイト（公式 / Amazon）</th><th>操作</th></tr>';
    foreach (all_products() as $p) {
        $id = (int)$p['id'];
        $offBadge = !empty($p['link_official']) ? '<span class="tag-ok">公式済</span>' : '<span class="tag-no">公式未</span>';
        $amzBadge = !empty($p['link_amazon'])   ? '<span class="tag-ok">Amazon済</span>' : '<span class="tag-no">Amazon未</span>';
        echo '<tr><td>' . e($p['name']) . '</td><td>' . e(categories()[$p['category']] ?? $p['category']) . '</td><td>'
           . e(price_fmt($p['price_jpy'] !== null ? (int)$p['price_jpy'] : null)) . '</td><td>'
           . $offBadge . $amzBadge
           . '<details style="margin-top:.35rem"><summary style="cursor:pointer;color:#6d28d9;font-weight:700;font-size:.86rem">リンク編集（公式・Amazon）</summary>'
           . '<form class="quick-box" method="post" action="./?a=save_links">'
           . '<input type="hidden" name="csrf" value="' . e(csrf()) . '"><input type="hidden" name="id" value="' . $id . '">'
           . '<label>公式サイト URL</label><input type="url" name="link_official" placeholder="https://..." value="' . e((string)$p['link_official']) . '">'
           . '<label>Amazon URL</label><input type="url" name="link_amazon" placeholder="https://..." value="' . e((string)$p['link_amazon']) . '">'
           . '<p style="margin:.6rem 0 0"><button type="submit">リンクを保存</button></p></form></details>'
           . '</td>'
           . '<td><a href="./?a=edit&id=' . $id . '">詳細編集</a> '
           . '<form method="post" action="./?a=delete" style="display:inline" onsubmit="return confirm(\'削除しますか？\')">'
           . '<input type="hidden" name="csrf" value="' . e(csrf()) . '"><input type="hidden" name="id" value="' . $id . '">'
           . '<button>削除</button></form></td></tr>';
    }
    echo '</table>';
}
echo '</body></html>';
