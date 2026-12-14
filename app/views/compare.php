<section>
  <h1>製品比較</h1>
  <?php if (count($items) < 2): ?>
    <p>一覧ページで「比較に入れる」にチェックした製品（2〜3点）を比べます。カテゴリページから選んでください。</p>
  <?php else: ?>
  <div class="table-wrap"><table class="compare-table">
    <tr><th></th><?php foreach ($items as $p): ?><th><?= e($p['name']) ?></th><?php endforeach; ?></tr>
    <tr><th>写真</th><?php foreach ($items as $p): ?><td><?php if ($p['image_path']): ?><img src="<?= e(url($p['image_path'])) ?>" alt="<?= e($p['name']) ?>"><?php endif; ?></td><?php endforeach; ?></tr>
    <tr><th>公式価格</th><?php foreach ($items as $p): ?><td><?= e(price_fmt($p['price_jpy'] !== null ? (int)$p['price_jpy'] : null)) ?></td><?php endforeach; ?></tr>
    <tr><th>発売</th><?php foreach ($items as $p): ?><td><?= e($p['release_info']) ?></td><?php endforeach; ?></tr>
    <tr><th>主な仕様</th><?php foreach ($items as $p): ?><td><?= nl2br(e($p['specs'])) ?></td><?php endforeach; ?></tr>
    <tr><th>価格確認日</th><?php foreach ($items as $p): ?><td><?= e($p['price_checked_at'] ?: '—') ?></td><?php endforeach; ?></tr>
    <tr><th>詳細</th><?php foreach ($items as $p): ?><td><a href="<?= e(url('product/' . $p['model_key'])) ?>">製品ページ</a></td><?php endforeach; ?></tr>
  </table></div>
  <?php endif; ?>
</section>
