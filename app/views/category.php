<section>
  <h1><?= e(categories()[$cat]) ?></h1>
  <form class="sort-form" method="get">
    <label>並び替え
      <select name="sort" onchange="this.form.submit()">
        <option value="order" <?= $sort === 'order' ? 'selected' : '' ?>>おすすめ順</option>
        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>価格が安い順</option>
        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>価格が高い順</option>
      </select>
    </label>
    <label><input type="checkbox" name="owned" value="1" <?= $ownedOnly ? 'checked' : '' ?> onchange="this.form.submit()"> 所有・レビュー済みだけ</label>
  </form>
  <div class="grid"><?php foreach ($items as $p) { include __DIR__ . '/_card.php'; } ?></div>
  <?php if (!$items): ?><p>該当する製品がありません。</p><?php endif; ?>
</section>
