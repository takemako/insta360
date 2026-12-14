<?php
$cfg = config();
$opEmail  = trim((string)($cfg['operator_email'] ?? ''));
$gformUrl = trim((string)($cfg['google_form_url'] ?? ''));

$isValidFormUrl = ($gformUrl !== '' && preg_match('#^https://#i', $gformUrl) === 1);
$canEmbed = ($isValidFormUrl && str_contains($gformUrl, 'docs.google.com/forms/'));
$embedUrl = '';
if ($canEmbed) {
    $embedUrl = str_contains($gformUrl, 'embedded=true')
        ? $gformUrl
        : $gformUrl . (str_contains($gformUrl, '?') ? '&' : '?') . 'embedded=true';
}
$mailtoHref = $opEmail !== ''
    ? 'mailto:' . rawurlencode($opEmail) . '?subject=' . rawurlencode('【' . $cfg['site_name'] . '】お問い合わせ')
    : '';
?>
<article class="doc">
  <h1>お問い合わせ</h1>
  <p>掲載データの誤りのご指摘、新製品・情報提供、著作権や掲載内容に関するご連絡、その他サイトに関するお問い合わせは下記よりご連絡ください。</p>

  <?php if ($canEmbed): ?>
    <div class="gform-wrap">
      <iframe class="gform-frame" src="<?= e($embedUrl) ?>" title="お問い合わせフォーム（Googleフォーム）" loading="lazy">読み込んでいます…</iframe>
    </div>
    <p class="form-note">フォームが表示されない場合は、<a href="<?= e($gformUrl) ?>" target="_blank" rel="noopener">こちらからGoogleフォームを開いて送信</a>してください。</p>
  <?php elseif ($isValidFormUrl): ?>
    <div class="contact-box">
      <h2>お問い合わせフォーム（Googleフォーム）</h2>
      <p>下記ボタンより Google フォームを開いてお問い合わせ内容をお送りください。</p>
      <p><a class="btn" href="<?= e($gformUrl) ?>" target="_blank" rel="noopener">Googleフォームでお問い合わせする →</a></p>
    </div>
  <?php endif; ?>

  <?php if ($opEmail !== ''): ?>
    <div class="contact-box">
      <h2>メールでのお問い合わせ</h2>
      <p>直接メールでお問い合わせいただく場合は、下記アドレス宛にお送りください。</p>
      <p class="contact-email">
        <code><?= e($opEmail) ?></code>
      </p>
      <p><a class="btn" href="<?= e($mailtoHref) ?>">メールソフトを起動してお問い合わせ</a></p>
    </div>
  <?php endif; ?>

  <h2>お問い合わせ時のお願い</h2>
  <ul>
    <li>製品価格・仕様の誤りのご指摘は、該当ページのURLや製品名を併記していただけると確認がスムーズです。</li>
    <li>内容によってはご返信までお時間をいただく場合や、お答えできない場合がございます。あらかじめご了承ください。</li>
    <li>お送りいただいた個人情報は<a href="<?= e(url('privacy')) ?>">プライバシーポリシー</a>に基づき適切に管理いたします。</li>
  </ul>
</article>
