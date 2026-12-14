<?php
/** @var array $r @var ?array $product */
$eye = (string)($r['eyecatch'] ?? '');
$eyeUrl = ($eye !== '' && preg_match('#^https?://#i', $eye)) ? $eye : ($eye !== '' ? url($eye) : '');
$bodyHtml = str_replace('{{ASSET_BASE}}', e(url()), (string)($r['body_html'] ?? ''));
?>
<article class="doc review-article">
  <?php if (!empty($r['has_affiliate'])): ?>
    <p class="pr-notice">※本記事にはプロモーション（アフィリエイトリンク）が含まれます。</p>
  <?php endif; ?>
  <h1><?= e($r['title']) ?></h1>
  <div class="review-meta">
    <?php if (!empty($r['published_at'])): ?>
      <span>公開：<time datetime="<?= e($r['published_at']) ?>"><?= e($r['published_at']) ?></time></span>
    <?php endif; ?>
    <?php if (!empty($r['updated_at']) && $r['updated_at'] !== ($r['published_at'] ?? '')): ?>
      <span>更新：<time datetime="<?= e($r['updated_at']) ?>"><?= e($r['updated_at']) ?></time></span>
    <?php endif; ?>
    <?php if (!empty($r['tags'])): ?>
      <span class="review-tags">
        <?php foreach ($r['tags'] as $tag): ?><span class="news-tag"><?= e($tag) ?></span><?php endforeach; ?>
      </span>
    <?php endif; ?>
  </div>

  <?php if ($eyeUrl !== ''): ?>
    <img class="review-eyecatch" src="<?= e($eyeUrl) ?>" alt="<?= e($r['title']) ?>">
  <?php endif; ?>

  <?php if (!empty($r['toc'])): ?>
    <nav class="toc" aria-label="目次">
      <div class="toc-title">目次</div>
      <ol>
        <?php foreach ($r['toc'] as $item): ?>
          <li class="toc-l<?= (int)$item['level'] ?>">
            <a href="#<?= e($item['id']) ?>"><?= e($item['text']) ?></a>
          </li>
        <?php endforeach; ?>
      </ol>
    </nav>
  <?php endif; ?>

  <div class="review-body">
    <?= $bodyHtml ?>
  </div>

  <?php if ($product): ?>
    <section class="related-product">
      <h2>このレビューの対象製品</h2>
      <div class="rel-prod-card">
        <?php if (!empty($product['image_path'])): ?>
          <img src="<?= e(url($product['image_path'])) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
        <?php endif; ?>
        <div>
          <h3><a href="<?= e(url('product/' . $product['model_key'])) ?>"><?= e($product['name']) ?></a></h3>
          <p class="price"><?= e(price_fmt($product['price_jpy'] !== null ? (int)$product['price_jpy'] : null)) ?>
            <?php if (!empty($product['price_checked_at'])): ?><span class="checked">（<?= e($product['price_checked_at']) ?>確認）</span><?php endif; ?>
          </p>
          <p><a class="btn" href="<?= e(url('product/' . $product['model_key'])) ?>">詳細スペック・価格を見る</a></p>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <p style="margin-top:2rem"><a href="<?= e(url('reviews')) ?>">← レビュー記事一覧へ戻る</a></p>
</article>
