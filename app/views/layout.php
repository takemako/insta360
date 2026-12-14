<?php
/** @var string $title @var string $desc @var string $content @var array $meta */
$meta = $meta ?? [];
$gsc  = trim((string)(config()['gsc_verification'] ?? ''));
$gtm  = trim((string)(config()['gtm_id'] ?? ''));
$gtmValid = ($gtm !== '' && preg_match('/^GTM-[A-Z0-9]+$/i', $gtm) === 1);
$ga4  = trim((string)(config()['ga4_id'] ?? ''));
$ga4Valid = ($ga4 !== '' && preg_match('/^G-[A-Z0-9]+$/i', $ga4) === 1);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<?php if ($gtmValid): ?>
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer',<?= json_encode($gtm, JSON_HEX_TAG | JSON_HEX_AMP) ?>);</script>
<?php endif; ?>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?>｜<?= e(config()['site_name']) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php if (!empty($meta['robots'])): ?><meta name="robots" content="<?= e($meta['robots']) ?>">
<?php endif; ?>
<?php if (!empty($meta['canonical'])): ?><link rel="canonical" href="<?= e($meta['canonical']) ?>">
<?php endif; ?>
<?php if ($gsc !== ''): ?><meta name="google-site-verification" content="<?= e($gsc) ?>">
<?php endif; ?>
<meta property="og:site_name" content="<?= e(config()['site_name']) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:type" content="<?= e($meta['og_type'] ?? 'website') ?>">
<?php if (!empty($meta['canonical'])): ?><meta property="og:url" content="<?= e($meta['canonical']) ?>">
<?php endif; ?>
<?php if (!empty($meta['og_image'])): ?><meta property="og:image" content="<?= e($meta['og_image']) ?>">
<?php endif; ?>
<?php $cssVer = @filemtime(__DIR__ . '/../../assets/css/style.css') ?: 1; ?>
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=<?= (int)$cssVer ?>">
<?php if (!empty($meta['json_ld'])): foreach ($meta['json_ld'] as $ld): ?>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endforeach; endif; ?>
<?php if ($ga4Valid): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= e(rawurlencode($ga4)) ?>"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', <?= json_encode($ga4, JSON_HEX_TAG | JSON_HEX_AMP) ?>);
</script>
<?php endif; ?>
</head>
<body>
<?php if ($gtmValid): ?>
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?= e(rawurlencode($gtm)) ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<?php endif; ?>
<header class="site-header">
  <a class="logo" href="<?= e(url()) ?>"><?= e(config()['site_name']) ?></a>
  <nav>
    <?php foreach (categories() as $k => $label): ?>
      <a href="<?= e(url('category/' . $k)) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
    <a href="<?= e(url('reviews')) ?>">レビュー</a>
    <a href="<?= e(url('compare')) ?>">比較</a>
  </nav>
</header>
<main>
<?php if (!empty($meta['breadcrumbs'])): $bcCount = count($meta['breadcrumbs']); ?>
<nav class="breadcrumb" aria-label="パンくずリスト">
  <ol>
    <?php foreach ($meta['breadcrumbs'] as $i => $bc): $isLast = ($i === $bcCount - 1); ?>
      <li<?= $isLast ? ' aria-current="page"' : '' ?>>
        <?php if (!$isLast && !empty($bc[1])): ?>
          <a href="<?= e($bc[1]) ?>"><?= e($bc[0]) ?></a>
        <?php else: ?>
          <span><?= e($bc[0]) ?></span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ol>
</nav>
<?php endif; ?>
<?= $content ?>
</main>
<footer class="site-footer">
  <nav class="footer-nav" aria-label="フッターナビゲーション">
    <a href="<?= e(url()) ?>">ホーム</a>
    <a href="<?= e(url('reviews')) ?>">レビュー記事</a>
    <a href="<?= e(url('compare')) ?>">製品比較</a>
    <a href="<?= e(url('about')) ?>">運営者情報</a>
    <a href="<?= e(url('privacy')) ?>">プライバシーポリシー</a>
    <a href="<?= e(url('disclaimer')) ?>">免責事項・著作権</a>
    <a href="<?= e(url('contact')) ?>">お問い合わせ</a>
    <a href="<?= e(url('sitemap')) ?>">サイトマップ</a>
  </nav>
  <p><?= e(config()['site_tagline']) ?>。価格は公式ストアの確認日つき参考価格です。</p>
  <p class="copyright">&copy; <?= date('Y') ?> <?= e(config()['site_name']) ?>（360camera.info）※当サイトは独立した非公式情報サイトです。</p>
</footer>
<?php $jsVer = @filemtime(__DIR__ . '/../../assets/js/app.js') ?: 1; ?>
<script src="<?= e(url('assets/js/app.js')) ?>?v=<?= (int)$jsVer ?>"></script>
</body>
</html>
