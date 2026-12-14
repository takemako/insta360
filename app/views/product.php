<article class="detail">
  <p class="crumb"><a href="<?= e(url('category/' . $p['category'])) ?>"><?= e(categories()[$p['category']] ?? $p['category']) ?></a></p>
  <h1><?= e($p['name']) ?></h1>
  <?php if (status_label($p['status'])): ?><span class="badge badge-<?= e($p['status']) ?>"><?= e(status_label($p['status'])) ?></span><?php endif; ?>
  <?php if ($p['image_path']): ?><img class="detail-img" src="<?= e(url($p['image_path'])) ?>" alt="<?= e($p['name']) ?>"><?php endif; ?>
  <table class="spec-table">
    <tr><th>公式価格</th><td><?= e(price_fmt($p['price_jpy'] !== null ? (int)$p['price_jpy'] : null)) ?>
      <?php if ($p['price_note']): ?><br><?= e($p['price_note']) ?><?php endif; ?>
      <?php if ($p['price_checked_at']): ?><br><span class="checked"><?= e($p['price_checked_at']) ?>確認</span><?php endif; ?></td></tr>
    <?php if ($p['release_info']): ?><tr><th>発売</th><td><?= e($p['release_info']) ?></td></tr><?php endif; ?>
    <?php if ($p['specs']): ?><tr><th>主な仕様</th><td><?= nl2br(e($p['specs'])) ?></td></tr><?php endif; ?>
    <?php if ($p['source_url']): ?><tr><th>出典</th><td><a href="<?= e($p['source_url']) ?>" rel="noopener" target="_blank">公式ストア／公式ページ</a></td></tr><?php endif; ?>
  </table>
  <?php if ($p['memo']): ?><section class="memo"><h2>私の使用メモ</h2><p><?= nl2br(e($p['memo'])) ?></p></section><?php endif; ?>
  <?php if ($p['review_url']): ?><p><a class="btn" href="<?= e($p['review_url']) ?>" target="_blank" rel="noopener">レビュー記事を読む</a></p><?php endif; ?>
  <section class="buy">
    <h2>購入リンク</h2>
    <?php
      $links = ['link_official' => '公式ストア', 'link_amazon' => 'Amazon', 'link_rakuten' => '楽天市場', 'link_a8' => '公式（キャンペーン）'];
      $any = false;
      foreach ($links as $k => $label): if (!empty($p[$k])): $any = true; ?>
        <a class="btn buy-btn" href="<?= e($p[$k]) ?>" target="_blank" rel="nofollow sponsored noopener"><?= e($label) ?></a>
      <?php endif; endforeach; ?>
    <?php if (!$any): ?><p>購入リンクは準備中です。</p><?php endif; ?>
    <?php if ($p['links_checked_at']): ?><p class="checked">リンク確認日：<?= e($p['links_checked_at']) ?></p><?php endif; ?>
  </section>
</article>
