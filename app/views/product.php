<article class="detail">
  <h1><?= e($p['name']) ?></h1>
  <?php if ($p['status'] === 'reviewed'): ?><span class="badge badge-reviewed"><?= e(status_label('reviewed')) ?></span><?php endif; ?>
  <?php if ($p['image_path']): ?><img class="detail-img" src="<?= e(url($p['image_path'])) ?>" alt="<?= e($p['name']) ?>"><?php endif; ?>
  <table class="spec-table">
    <tr><th>公式価格</th><td><?= e(price_fmt($p['price_jpy'] !== null ? (int)$p['price_jpy'] : null)) ?>
      <?php if ($p['price_note']): ?><br><?= e($p['price_note']) ?><?php endif; ?>
      <?php if ($p['price_checked_at']): ?><br><span class="checked"><?= e($p['price_checked_at']) ?>確認</span><?php endif; ?></td></tr>
    <?php if ($p['release_info']): ?><tr><th>発売</th><td><?= e($p['release_info']) ?></td></tr><?php endif; ?>
    <?php if ($p['specs']): ?><tr><th>主な仕様</th><td><?= nl2br(e($p['specs'])) ?></td></tr><?php endif; ?>
    <?php if ($p['source_url']): ?><tr><th>出典</th><td><a href="<?= e($p['source_url']) ?>" rel="noopener" target="_blank">公式ストア／公式ページ</a></td></tr><?php endif; ?>
  </table>
  <?php if ($p['memo']): ?><section class="memo"><h2>レビュー・補足メモ</h2><p><?= nl2br(e($p['memo'])) ?></p></section><?php endif; ?>
  <?php $siteReviews = reviews_for_product($p['model_key']); if ($siteReviews): ?>
    <section class="panel" style="margin:1.2rem 0">
      <h2 style="margin-top:0">この製品のレビュー記事</h2>
      <ul class="news-list">
        <?php foreach ($siteReviews as $sr): ?>
          <li>
            <div class="news-meta"><time datetime="<?= e($sr['published_at'] ?? '') ?>"><?= e($sr['published_at'] ?? '') ?></time><span class="news-tag">レビュー</span></div>
            <a class="news-title" href="<?= e(url('review/' . $sr['slug'])) ?>"><?= e($sr['title']) ?></a>
            <?php if (!empty($sr['description'])): ?><p class="news-desc"><?= e($sr['description']) ?></p><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>
  <?php if ($p['review_url']): ?><p><a class="btn" href="<?= e($p['review_url']) ?>" target="_blank" rel="noopener">外部レビュー記事を読む</a></p><?php endif; ?>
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
