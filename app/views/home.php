<?php
/** @var array $products */
$nd    = news_data();
$news  = $nd['news'] ?? [];
$links = $nd['links'] ?? [];
?>
<section class="hero">
  <h1><?= e(config()['site_name']) ?></h1>
  <p><?= e(config()['site_tagline']) ?>。全<?= count($products) ?>製品をカテゴリ別に整理し、公式ストア価格（確認日つき）と主な仕様を一覧・比較できます。</p>
</section>

<?php if ($news || $links): ?>
<section class="top-hub">
  <?php if ($news): ?>
  <div class="panel news-panel">
    <div class="panel-head">
      <h2>最新ニュース・新製品トピック</h2>
      <a class="more-link" href="https://prtimes.jp/main/html/searchrlp/company_id/52813" target="_blank" rel="noopener">PR TIMES一覧 →</a>
    </div>
    <ul class="news-list">
      <?php foreach ($news as $n): ?>
      <li>
        <div class="news-meta">
          <time datetime="<?= e($n['date'] ?? '') ?>"><?= e($n['date'] ?? '') ?></time>
          <?php if (!empty($n['tag'])): ?><span class="news-tag"><?= e($n['tag']) ?></span><?php endif; ?>
        </div>
        <div class="news-body">
          <?php if (!empty($n['internal_path'])): ?>
            <a class="news-title" href="<?= e(url($n['internal_path'])) ?>"><?= e($n['title'] ?? '') ?></a>
          <?php elseif (!empty($n['external_url'])): ?>
            <a class="news-title" href="<?= e($n['external_url']) ?>" target="_blank" rel="noopener"><?= e($n['title'] ?? '') ?></a>
          <?php else: ?>
            <span class="news-title"><?= e($n['title'] ?? '') ?></span>
          <?php endif; ?>
          <?php if (!empty($n['summary'])): ?><p class="news-desc"><?= e($n['summary']) ?></p><?php endif; ?>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <?php if ($links): ?>
  <aside class="panel links-panel">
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
  </aside>
  <?php endif; ?>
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
