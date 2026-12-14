<?php
/** @var array $products */
$nd    = news_data();
$news  = array_slice($nd['news'] ?? [], 0, 5);
$links = $nd['links'] ?? [];
?>
<section class="hero">
  <h1><?= e(config()['site_name']) ?></h1>
  <p><?= e(config()['site_tagline']) ?>。全<?= count($products) ?>製品をカテゴリ別に整理し、公式ストア価格（確認日つき）と主な仕様を一覧・比較できます。</p>
</section>

<?php if ($news): ?>
<section class="panel news-section">
  <div class="panel-head">
    <h2>新製品トピック</h2>
    <a class="more-link" href="https://prtimes.jp/main/html/searchrlp/company_id/52813" target="_blank" rel="noopener">PR TIMES一覧 →</a>
  </div>
  <ul class="topics-list">
    <?php foreach ($news as $n):
      $href = !empty($n['internal_path']) ? url($n['internal_path']) : (!empty($n['external_url']) ? $n['external_url'] : '');
      $isExt = empty($n['internal_path']) && !empty($n['external_url']);
    ?>
    <li>
      <?php if ($href !== ''): ?>
        <a class="topic-row" href="<?= e($href) ?>"<?= $isExt ? ' target="_blank" rel="noopener"' : '' ?>>
          <time class="topic-date" datetime="<?= e($n['date'] ?? '') ?>"><?= e($n['date'] ?? '') ?></time>
          <?php if (!empty($n['tag'])): ?><span class="news-tag"><?= e($n['tag']) ?></span><?php endif; ?>
          <span class="topic-title"><?= e($n['title'] ?? '') ?></span>
        </a>
      <?php else: ?>
        <div class="topic-row">
          <time class="topic-date" datetime="<?= e($n['date'] ?? '') ?>"><?= e($n['date'] ?? '') ?></time>
          <?php if (!empty($n['tag'])): ?><span class="news-tag"><?= e($n['tag']) ?></span><?php endif; ?>
          <span class="topic-title"><?= e($n['title'] ?? '') ?></span>
        </div>
      <?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<?php
$latestReviews = array_slice(all_reviews(), 0, 3);
if ($latestReviews):
?>
<section style="margin-bottom:2rem">
  <div class="panel-head">
    <h2>最新レビュー記事</h2>
    <a class="more-link" href="<?= e(url('reviews')) ?>">すべて見る →</a>
  </div>
  <div class="review-grid">
    <?php foreach ($latestReviews as $r):
      $eye = (string)($r['eyecatch'] ?? '');
      $eyeUrl = ($eye !== '' && preg_match('#^https?://#i', $eye)) ? $eye : ($eye !== '' ? url($eye) : '');
      $prod = !empty($r['product_key']) ? product_by_key($r['product_key']) : null;
      if ($eyeUrl === '' && $prod && !empty($prod['image_path'])) $eyeUrl = url($prod['image_path']);
    ?>
      <article class="card review-card">
        <a href="<?= e(url('review/' . $r['slug'])) ?>">
          <?php if ($eyeUrl !== ''): ?><img class="review-card-img" src="<?= e($eyeUrl) ?>" alt="<?= e($r['title']) ?>" loading="lazy"><?php endif; ?>
          <div class="review-card-meta"><time datetime="<?= e($r['published_at'] ?? '') ?>"><?= e($r['published_at'] ?? '') ?></time></div>
          <h3><?= e($r['title']) ?></h3>
        </a>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section>
  <h2>カテゴリから探す</h2>
  <div class="grid">
    <?php foreach (categories() as $k => $label): $items = array_filter($products, fn($p) => $p['category'] === $k); if (!$items) continue; ?>
      <article class="card cat-card">
        <a href="<?= e(url('category/' . $k)) ?>"><h3><?= e($label) ?></h3><p><?= count($items) ?>製品</p></a>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section>
  <h2>全製品一覧（<?= count($products) ?>製品）</h2>
  <div class="grid"><?php foreach ($products as $p) { include __DIR__ . '/_card.php'; } ?></div>
</section>

<?php if ($links): ?>
<section class="panel links-section">
  <h2>公式・ニュースリンク集</h2>
  <ul class="ext-links">
    <?php foreach ($links as $l): ?>
    <li>
      <a href="<?= e($l['url']) ?>" target="_blank" rel="noopener">
        <strong><?= e($l['label']) ?></strong>
        <?php if (!empty($l['desc'])): ?><span><?= e($l['desc']) ?></span><?php endif; ?>
      </a>
    </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
