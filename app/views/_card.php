<?php /** @var array $p */ ?>
<article class="card">
  <a href="<?= e(url('product/' . $p['model_key'])) ?>">
    <?php if ($p['image_path']): ?><img src="<?= e(url($p['image_path'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy"><?php endif; ?>
    <h3><?= e($p['name']) ?></h3>
  </a>
  <p class="price"><?= e(price_fmt($p['price_jpy'] !== null ? (int)$p['price_jpy'] : null)) ?>
    <?php if ($p['price_checked_at']): ?><span class="checked">（<?= e($p['price_checked_at']) ?>確認）</span><?php endif; ?></p>
  <?php if ($p['status'] === 'reviewed' || reviews_for_product($p['model_key'])): ?><span class="badge badge-reviewed">レビューあり</span><?php endif; ?>
  <?php if (!empty($p['link_official']) || !empty($p['link_amazon'])): ?>
    <div class="card-aff">
      <?php if (!empty($p['link_official'])): ?>
        <a class="card-aff-btn card-aff-official" href="<?= e($p['link_official']) ?>" target="_blank" rel="nofollow sponsored noopener">公式サイト</a>
      <?php endif; ?>
      <?php if (!empty($p['link_amazon'])): ?>
        <a class="card-aff-btn card-aff-amazon" href="<?= e($p['link_amazon']) ?>" target="_blank" rel="nofollow sponsored noopener">Amazon</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  <label class="cmp"><input type="checkbox" class="cmp-check" value="<?= e($p['model_key']) ?>"> 比較に入れる</label>
</article>
