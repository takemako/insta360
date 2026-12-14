<?php
$cfg = config();
$opName  = $cfg['operator_name'] ?? '360camera.info 運営事務局';
$opEmail = trim((string)($cfg['operator_email'] ?? ''));
$opBio   = $cfg['operator_bio'] ?? '';
?>
<article class="doc">
  <p class="crumb"><a href="<?= e(url()) ?>">ホーム</a> ＞ 運営者情報</p>
  <h1>運営者情報・このサイトについて</h1>
  <?php if ($opBio !== ''): ?><p><?= e($opBio) ?></p><?php endif; ?>

  <h2>サイト概要</h2>
  <table class="spec-table">
    <tr><th>サイト名</th><td><?= e($cfg['site_name']) ?></td></tr>
    <tr><th>サイトURL</th><td><a href="<?= e(url()) ?>"><?= e(url()) ?></a></td></tr>
    <tr><th>運営者</th><td><?= e($opName) ?></td></tr>
    <tr><th>開設</th><td>2026年12月</td></tr>
    <tr><th>連絡先</th><td>
      <?php if ($opEmail !== ''): ?>メール：<?= e($opEmail) ?> ／ <?php endif; ?>
      <a href="<?= e(url('contact')) ?>">お問い合わせフォーム</a>よりご連絡ください。
    </td></tr>
  </table>

  <h2>データ掲載方針・編集基準</h2>
  <ul>
    <li>掲載している製品仕様・発売時期・公式価格は、Insta360公式ストア・公式製品ページ・公式プレスリリース等の一次情報をもとに整理しています。</li>
    <li>価格には確認日と出典リンクを併記し、いつの時点の情報であるかを明示しています。</li>
    <li>当サイトは独立して運営されている非公式の情報データベースサイトであり、Arashi Vision Inc.（Insta360）が公式に運営するものではありません。</li>
    <li>掲載内容に誤りや古い情報を見つけた場合は、<a href="<?= e(url('contact')) ?>">お問い合わせページ</a>よりお知らせいただければ速やかに確認・修正いたします。</li>
  </ul>

  <h2>関連ページ</h2>
  <ul>
    <li><a href="<?= e(url('privacy')) ?>">プライバシーポリシー</a></li>
    <li><a href="<?= e(url('disclaimer')) ?>">免責事項・著作権・広告表記</a></li>
    <li><a href="<?= e(url('contact')) ?>">お問い合わせ</a></li>
  </ul>
</article>
