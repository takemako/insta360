<?php
// Copy this file to config.php and edit. config.php is NOT committed to git.
return [
    'site_name'    => 'Insta360ワードローブDB',
    'site_tagline' => '実際に買って毎日使う人のInsta360製品データベース',
    'base_url'     => '',              // e.g. https://example.com (no trailing slash); '' = auto
    'admin_password_hash' => '',       // generate: php -r "echo password_hash('YOUR_PASSWORD', PASSWORD_DEFAULT), PHP_EOL;"
    'db_path'      => __DIR__ . '/data/site.sqlite',
];
