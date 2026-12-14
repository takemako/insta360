<?php /** @var string $title @var string $desc @var string $content */ ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?>｜<?= e(config()['site_name']) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:type" content="website">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<header class="site-header">
  <a class="logo" href="<?= e(url()) ?>"><?= e(config()['site_name']) ?></a>
  <nav>
    <?php foreach (categories() as $k => $label): ?>
      <a href="<?= e(url('category/' . $k)) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
    <a href="<?= e(url('compare')) ?>">比較</a>
  </nav>
</header>
<main><?= $content ?></main>
<footer class="site-footer">
  <p><?= e(config()['site_tagline']) ?>。価格は公式ストアの確認日つき参考価格です。</p>
</footer>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
