<?php
// Copy this file to config.php and edit. config.php is NOT committed to git.
return [
    'site_name'           => 'Insta360ファン',
    'site_tagline'        => 'Insta360の最新モデル・公式価格・スペックを比較できる製品データベース',
    'base_url'            => '',       // e.g. https://360camera.info (no trailing slash); '' = auto
    'admin_password_hash' => '',       // generate: php -r "echo password_hash('YOUR_PASSWORD', PASSWORD_DEFAULT), PHP_EOL;"
    'gtm_id'              => '',       // Google Tag Manager コンテナID (e.g. GTM-XXXXXXXX); '' = 無効
    'ga4_id'              => '',       // Google Analytics 4 測定ID (e.g. G-XXXXXXXXXX); GTM経由なら空欄でOK
    'gsc_verification'    => '',       // Google Search Console HTMLタグ確認の content 値; '' = 無効
    'operator_name'       => 'Insta360ファン 運営事務局',
    'operator_email'      => '',       // 連絡先メールアドレス
    'google_form_url'     => '',       // GoogleフォームURL (例: https://docs.google.com/forms/d/e/.../viewform)
    'operator_bio'        => '360度カメラ・アクションカメラ・ジンバルカメラなど、Insta360製品の最新ラインナップ・公式価格・主な仕様を整理し、比較検討をサポートする独立系の製品データベースサイトです。',
    'db_path'             => __DIR__ . '/data/site.sqlite',
];
