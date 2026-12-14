<?php $owned = array_filter($products, fn($p) => $p['status'] === 'owned'); ?>
<section class="hero">
  <h1><?= e(config()['site_name']) ?></h1>
  <p><?= e(config()['site_tagline']) ?>。全<?= count($products) ?>製品をカテゴリ別に整理し、公式価格（確認日つき）と私の使用状況をまとめています。</p>
</section>
<section>
  <h2>所有機種（<?= count($owned) ?>台）</h2>
  <div class="grid"><?php foreach ($owned as $p) { include __DIR__ . '/_card.php'; } ?></div>
</section>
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
  <h2>全製品</h2>
  <div class="grid"><?php foreach ($products as $p) { include __DIR__ . '/_card.php'; } ?></div>
</section>
