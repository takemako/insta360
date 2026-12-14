<?php
/** @var string $csrf @var array $form @var string $error @var bool $sent */
$cfg = config();
$opEmail = trim((string)($cfg['operator_email'] ?? ''));
?>
<article class="doc">
  <p class="crumb"><a href="<?= e(url()) ?>">ホーム</a> ＞ お問い合わせ</p>
  <h1>お問い合わせ</h1>
  <p>掲載データの誤りのご指摘、新製品・情報提供、著作権や掲載内容に関するご連絡、その他サイトに関するお問い合わせは下記フォームよりお送りください。</p>
  <?php if ($opEmail !== ''): ?>
    <p>メールでのご連絡先：<code><?= e($opEmail) ?></code></p>
  <?php endif; ?>

  <?php if (!empty($sent)): ?>
    <div class="alert alert-ok">
      <strong>お問い合わせを受け付けました。</strong><br>
      ご連絡ありがとうございます。内容を確認のうえ、必要に応じてご返信いたします。
    </div>
  <?php else: ?>
    <?php if (!empty($error)): ?>
      <div class="alert alert-err"><?= e($error) ?></div>
    <?php endif; ?>
    <form class="contact-form" method="post" action="<?= e(url('contact')) ?>">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <div class="hp-field" aria-hidden="true">
        <label>Webサイト（空欄のままにしてください）<input type="text" name="website" value="" tabindex="-1" autocomplete="off"></label>
      </div>
      <label for="c-name">お名前（ハンドルネーム可）<span class="req">必須</span></label>
      <input id="c-name" name="name" type="text" required maxlength="80" value="<?= e($form['name'] ?? '') ?>">

      <label for="c-email">メールアドレス<span class="req">必須</span></label>
      <input id="c-email" name="email" type="email" required maxlength="120" value="<?= e($form['email'] ?? '') ?>">

      <label for="c-subject">件名</label>
      <input id="c-subject" name="subject" type="text" maxlength="120" placeholder="例：製品スペックの修正依頼、掲載について など" value="<?= e($form['subject'] ?? '') ?>">

      <label for="c-message">お問い合わせ内容<span class="req">必須</span></label>
      <textarea id="c-message" name="message" rows="6" required maxlength="3000"><?= e($form['message'] ?? '') ?></textarea>

      <p class="form-note">送信いただいた内容は<a href="<?= e(url('privacy')) ?>">プライバシーポリシー</a>に基づき適切に管理いたします。</p>
      <button class="btn" type="submit">送信する</button>
    </form>
  <?php endif; ?>
</article>
