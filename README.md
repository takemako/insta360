# Insta360ワードローブDB（公開データベースサイト）

Insta360ワードローブ（MuseのSpace）で管理している製品データを、正本データとして公開用に切り出した
製品データベースサイトです。所有機種の使用メモとレビュー導線、アフィリエイトリンクを持ち、
管理画面（エディター）から更新できます。

## 技術スタック

| 層 | 採用 | 理由 |
|---|---|---|
| 言語 | PHP 8.1+（フレームワークなし） | レンタルサーバー（Xserver等）にFTPで置くだけで動く。ビルド工程なし |
| DB | SQLite 3（PDO） | DBサーバーの開設不要で、ファイル1個を一緒にアップすれば動く。SQLは標準寄りに書き、MySQL移行も可能な設計 |
| 画面 | サーバーサイドレンダリング（PHPテンプレート）＋素のCSS/JS | SEOに強く、JSなしでも全ページ表示できる。比較のチェックだけJSで補助 |
| 管理画面 | PHPセッション認証（password_hash）＋CSRFトークン | 外部ライブラリなしで実装できる最低限の安全水準 |
| 画像 | 製品ごとに `assets/img/` の静的ファイル | ワードローブから書き出した公式写真を使用 |

## 構成

```
index.php            フロントコントローラ（/, /category/<key>, /product/<model_key>, /compare, /sitemap.xml）
config.php           本番設定（git管理外。config.sample.php をコピーして作成）
config.sample.php    設定サンプル（管理パスワードのハッシュ生成方法も記載）
app/db.php           DB接続・共通関数（カテゴリ定義、価格表示、エスケープ）
app/views/           テンプレート（layout / home / category / product / compare / 404 / _card）
admin/index.php      エディター（ログイン、製品CRUD、画像差し替え、アフィリエイトリンク管理）
assets/css, assets/js, assets/img/
data/schema.sql      製品テーブルの定義
data/seed.json       ワードローブからの書き出しデータ（19製品）
data/site.sqlite     構築済みDB（seedから生成。このままアップすれば動く）
tools/build_db.py    seed.json → site.sqlite の再構築スクリプト
```

## セットアップ（ローカル確認）

1. `cp config.sample.php config.php` して、管理パスワードのハッシュを設定する
   （`php -r "echo password_hash('任意のパスワード', PASSWORD_DEFAULT), PHP_EOL;"`）
2. `php -S localhost:8080 router.php` で起動し、http://localhost:8080 を開く（router.php はローカル確認用。本番Apacheでは .htaccess が同じ振り分けをする）
3. 管理画面は http://localhost:8080/admin/

DBを作り直す場合：`python3 tools/build_db.py`（data/site.sqlite が再生成される。管理画面で編集した内容は消えるので注意）

## 本番デプロイ（FTP）

1. 配置先ドメインのドキュメントルートに、このフォルダの中身をそのままアップロードする
2. サーバー上で `config.php` を用意し、`base_url`・`admin_password_hash`・`gtm_id`（GTMコンテナID）や `ga4_id`（GA4測定ID）・`gsc_verification`（Search Console HTMLタグ確認コード）を設定する
3. `data/` と `app/` は `.htaccess` でアクセス拒否済み。サーバーが Apache 以外の場合は同等の拒否設定を入れる
4. `data/site.sqlite` に書き込み権限が必要（管理画面の保存用）。FTPでパーミッションを確認する
5. 公開後に `/robots.txt`（絶対URLのSitemap付き）と `/sitemap.xml` が出ることを確認し、Search Console に所有権確認＆サイトマップ登録する

## レビュー記事の作成・公開（ローカルブログエディター）

1. ローカルでブログエディターを起動する：
   ```bash
   python3 tools/review_editor.py
   ```
   ブラウザで `http://127.0.0.1:8765/` が開き、見出し（H2/H3/H4）・表・画像ドラッグ＆ドロップ・ポイント枠・注意枠・メリットデメリット・アフィリエイト商品ボックスをリアルタイムプレビューしながら執筆できます。
2. 記事の原本は `content/reviews/<slug>/article.md`（画像は同フォルダの `images/`）に保存されます。
3. 公開状態（`status: published`）にして「保存＆サイト変換（ビルド）」を押す（または `python3 tools/build_reviews.py` を実行）と、`data/reviews.json` と `assets/img/reviews/<slug>/` が生成されます。
4. 本番へ反映するには `.deploy.json`（`deploy.sample.json` をコピーして作成・git管理外）を用意し、エディターの「本番へアップ」ボタンまたは `python3 tools/deploy_reviews.py` を実行します（`data/site.sqlite` には触れず安全にレビュー記事と画像だけを同期します）。

## データの約束（公開品質ゲート）

- 写真は公式画像か自分のブログ写真のみ。無関係な画像で埋めない
- 価格は出典（source_url）と確認日（price_checked_at）とセットで表示する。未確認は「価格未設定」
- 所有バッジは実際に使っている機種だけ（status=owned）。レビュー済みと所有を混ぜない
- アフィリエイトリンクは遷移先と製品の一致を確認し、links_checked_at を更新する
- 体験していない製品の使用メモ（memo）は書かない

## 他AIによるチェック観点

- PHPの構文とPDOプリペアドステートメントの使い方（SQLインジェクション耐性）
- 出力エスケープ（e() の付け漏れ、特に admin のフォーム値とURL属性）
- 認証まわり（セッション、CSRF、パスワードハッシュの扱い）
- ルーティング（サブディレクトリ配置時の base_url とリンク生成）
- .htaccess による data/ app/ の保護が効く前提条件
