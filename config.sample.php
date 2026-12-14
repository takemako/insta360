<?php
// Copy this file to config.php and edit. config.php is NOT committed to git.
return [
    'site_name'    => 'Insta360ワードローブDB',
    'site_tagline' => '実際に買って毎日使う人のInsta360製品データベース',
    'base_url'            => '',       // e.g. https://example.com (no trailing slash); '' = auto
    'admin_password_hash' => '',       // generate: php -r "echo password_hash('YOUR_PASSWORD', PASSWORD_DEFAULT), PHP_EOL;"
    'gtm_id'              => '',       // Google Tag Manager コンテナID (e.g. GTM-XXXXXXXX); '' = 無効
    'ga4_id'              => '',       // Google Analytics 4 測定ID (e.g. G-XXXXXXXXXX); GTM経由なら空欄でOK
    'gsc_verification'    => '',       // Google Search Console HTMLタグ確認の content 値; '' = 無効
    'db_path'             => __DIR__ . '/data/site.sqlite',
];
