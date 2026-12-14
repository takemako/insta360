<?php
/** @var array $products */
$byCat = [];
foreach ($products as $p) {
    $byCat[$p['category']][] = $p;
}
?>
<article class="doc">
  <h1>サイトマップ</h1>
  <p><?= e(config()['site_name']) ?>内の全ページ一覧です。お探しのカテゴリ・製品・案内ページへ移動できます。</p>

  <h2>メインページ</h2>
  <ul>
    <li><a href="<?= e(url()) ?>">ホーム（トップページ）</a></li>
    <li><a href="<?= e(url('reviews')) ?>">レビュー記事一覧</a></li>
    <li><a href="<?= e(url('compare')) ?>">製品比較</a></li>
  </ul>

  <?php if (!empty($reviews)): ?>
  <h2>レビュー記事（全<?= count($reviews) ?>件）</h2>
  <ul>
    <?php foreach ($reviews as $r): ?>
      <li>
        <a href="<?= e(url('review/' . $r['slug'])) ?>"><?= e($r['title']) ?></a>
        <?php if (!empty($r['published_at'])): ?><span class="sitemap-price">（<?= e($r['published_at']) ?>）</span><?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>

  <h2>カテゴリ・製品一覧（全<?= count($products) ?>製品）</h2>
  <div class="sitemap-grid">
    <?php foreach (categories() as $k => $label): if (empty($byCat[$k])) continue; ?>
      <section class="sitemap-group">
        <h3><a href="<?= e(url('category/' . $k)) ?>"><?= e($label) ?>（<?= count($byCat[$k]) ?>製品）</a></h3>
        <ul>
          <?php foreach ($byCat[$k] as $p): ?>
            <li>
              <a href="<?= e(url('product/' . $p['model_key'])) ?>"><?= e($p['name']) ?></a>
              <span class="sitemap-price"><?= e(price_fmt($p['price_jpy'] !== null ? (int)$p['price_jpy'] : null)) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endforeach; ?>
  </div>

  <h2>サイト情報・ポリシー</h2>
  <ul>
    <li><a href="<?= e(url('about')) ?>">運営者情報・このサイトについて</a></li>
    <li><a href="<?= e(url('privacy')) ?>">プライバシーポリシー</a></li>
    <li><a href="<?= e(url('disclaimer')) ?>">免責事項・著作権・広告表記</a></li>
    <li><a href="<?= e(url('contact')) ?>">お問い合わせ</a></li>
    <li><a href="<?= e(url('sitemap.xml')) ?>">XMLサイトマップ（検索エンジン用）</a></li>
  </ul>
</article>
