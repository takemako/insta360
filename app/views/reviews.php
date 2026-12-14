<?php /** @var array $reviews */ ?>
<section>
  <h1>レビュー記事一覧</h1>
  <p>Insta360各モデルの実機レビュー・比較検証記事をまとめています。</p>
  <?php if (!$reviews): ?>
    <div class="panel">
      <p style="margin:0">レビュー記事は現在準備中です。公開までしばらくお待ちください。</p>
    </div>
  <?php else: ?>
    <div class="review-grid">
      <?php foreach ($reviews as $r):
        $eye = (string)($r['eyecatch'] ?? '');
        $eyeUrl = ($eye !== '' && preg_match('#^https?://#i', $eye)) ? $eye : ($eye !== '' ? url($eye) : '');
        $prod = !empty($r['product_key']) ? product_by_key($r['product_key']) : null;
        if ($eyeUrl === '' && $prod && !empty($prod['image_path'])) $eyeUrl = url($prod['image_path']);
      ?>
        <article class="card review-card">
          <a href="<?= e(url('review/' . $r['slug'])) ?>">
            <?php if ($eyeUrl !== ''): ?>
              <img class="review-card-img" src="<?= e($eyeUrl) ?>" alt="<?= e($r['title']) ?>" loading="lazy">
            <?php endif; ?>
            <div class="review-card-meta">
              <time datetime="<?= e($r['published_at'] ?? '') ?>"><?= e($r['published_at'] ?? '') ?></time>
              <?php if ($prod): ?><span class="news-tag"><?= e($prod['name']) ?></span><?php endif; ?>
            </div>
            <h3><?= e($r['title']) ?></h3>
            <?php if (!empty($r['description'])): ?>
              <p class="review-card-desc"><?= e($r['description']) ?></p>
            <?php endif; ?>
          </a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
