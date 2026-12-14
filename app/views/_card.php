<?php /** @var array $p */ ?>
<article class="card">
  <a href="<?= e(url('product/' . $p['model_key'])) ?>">
    <?php if ($p['image_path']): ?><img src="<?= e(url($p['image_path'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy"><?php endif; ?>
    <h3><?= e($p['name']) ?></h3>
  </a>
  <p class="price"><?= e(price_fmt($p['price_jpy'] !== null ? (int)$p['price_jpy'] : null)) ?>
    <?php if ($p['price_checked_at']): ?><span class="checked">（<?= e($p['price_checked_at']) ?>確認）</span><?php endif; ?></p>
  <?php if (status_label($p['status'])): ?><span class="badge badge-<?= e($p['status']) ?>"><?= e(status_label($p['status'])) ?></span><?php endif; ?>
  <label class="cmp"><input type="checkbox" class="cmp-check" value="<?= e($p['model_key']) ?>"> 比較に入れる</label>
</article>
