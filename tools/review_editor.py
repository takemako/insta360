#!/usr/bin/env python3
"""Local Blog Editor for Insta360ファン review articles.

Run: python3 tools/review_editor.py
Open: http://127.0.0.1:8765/
Zero external dependencies (Python 3 standard library only).
"""
from __future__ import annotations

import base64
import datetime
import html as html_lib
import json
import mimetypes
import os
import re
import sqlite3
import sys
import urllib.parse
import webbrowser
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

SCRIPT_DIR = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(SCRIPT_DIR)
sys.path.insert(0, SCRIPT_DIR)
import build_reviews  # noqa: E402
import deploy_reviews  # noqa: E402

CONTENT_DIR = build_reviews.CONTENT_DIR
DB_PATH = os.path.join(ROOT, "data", "site.sqlite")
AFF_JSON_PATH = os.path.join(ROOT, "data", "affiliate_links.json")
ALLOWED_IMG_EXT = {".jpg", ".jpeg", ".png", ".webp", ".gif"}


def load_affiliate_map() -> dict[str, dict[str, str]]:
    if not os.path.isfile(AFF_JSON_PATH):
        return {}
    try:
        d = json.load(open(AFF_JSON_PATH, encoding="utf-8"))
        return d if isinstance(d, dict) else {}
    except Exception:
        return {}


def list_products() -> list[dict[str, object]]:
    if not os.path.isfile(DB_PATH):
        return []
    aff_map = load_affiliate_map()
    con = sqlite3.connect(DB_PATH)
    con.row_factory = sqlite3.Row
    rows = con.execute(
        "SELECT id, model_key, name, category, price_jpy, image_path, link_official, link_amazon, link_rakuten, link_a8, links_checked_at "
        "FROM products ORDER BY sort_order, id"
    ).fetchall()
    con.close()
    result = []
    for r in rows:
        item = dict(r)
        ov = aff_map.get(item["model_key"])
        if isinstance(ov, dict):
            for k in ("link_official", "link_amazon", "link_rakuten", "link_a8", "links_checked_at"):
                if k in ov and isinstance(ov[k], str):
                    item[k] = ov[k]
        result.append(item)
    return result


def save_product_links(model_key: str, link_official: str, link_amazon: str) -> dict[str, object]:
    for label, u in (("公式サイトURL", link_official), ("Amazon URL", link_amazon)):
        if u and not re.match(r"^https?://", u, re.I):
            raise ValueError(f"{label} は http:// または https:// で始めてください")
    today = datetime.date.today().isoformat()
    con = sqlite3.connect(DB_PATH)
    con.row_factory = sqlite3.Row
    row = con.execute("SELECT * FROM products WHERE model_key = ?", (model_key,)).fetchone()
    if not row:
        con.close()
        raise FileNotFoundError("製品が見つかりません")
    con.execute(
        "UPDATE products SET link_official = ?, link_amazon = ?, links_checked_at = ?, updated_at = ? WHERE model_key = ?",
        (link_official, link_amazon, today, today, model_key),
    )
    con.commit()
    con.close()

    aff_map = load_affiliate_map()
    prev = aff_map.get(model_key) or {}
    aff_map[model_key] = {
        "link_official": link_official,
        "link_amazon": link_amazon,
        "link_rakuten": str(prev.get("link_rakuten", row["link_rakuten"] or "")),
        "link_a8": str(prev.get("link_a8", row["link_a8"] or "")),
        "links_checked_at": today,
    }
    with open(AFF_JSON_PATH, "w", encoding="utf-8") as fp:
        json.dump(aff_map, fp, ensure_ascii=False, indent=2)
    return {"model_key": model_key, "link_official": link_official, "link_amazon": link_amazon, "links_checked_at": today}


def list_articles() -> list[dict[str, str]]:
    os.makedirs(CONTENT_DIR, exist_ok=True)
    items = []
    for entry in sorted(os.listdir(CONTENT_DIR)):
        if entry.startswith("."):
            continue
        folder = os.path.join(CONTENT_DIR, entry)
        md_path = os.path.join(folder, "article.md")
        if not os.path.isdir(folder) or not os.path.isfile(md_path):
            continue
        meta, _ = build_reviews.parse_frontmatter(open(md_path, encoding="utf-8").read())
        items.append({
            "folder": entry,
            "slug": meta.get("slug") or entry,
            "title": meta.get("title") or entry,
            "status": (meta.get("status") or "draft").lower(),
            "published_at": meta.get("published_at") or "",
            "product_key": meta.get("product_key") or "",
        })
    items.sort(key=lambda x: (x["status"] != "published", x["published_at"], x["folder"]), reverse=False)
    return items


def load_article(folder: str) -> dict[str, object]:
    safe_folder = os.path.basename(folder)
    md_path = os.path.join(CONTENT_DIR, safe_folder, "article.md")
    if not os.path.isfile(md_path):
        raise FileNotFoundError("記事が見つかりません")
    meta, body = build_reviews.parse_frontmatter(open(md_path, encoding="utf-8").read())
    img_dir = os.path.join(CONTENT_DIR, safe_folder, "images")
    images = []
    if os.path.isdir(img_dir):
        for fn in sorted(os.listdir(img_dir)):
            if not fn.startswith(".") and os.path.splitext(fn)[1].lower() in ALLOWED_IMG_EXT:
                images.append(fn)
    return {
        "folder": safe_folder,
        "meta": {
            "slug": meta.get("slug") or safe_folder.lstrip("_"),
            "title": meta.get("title") or "",
            "description": meta.get("description") or "",
            "product_key": meta.get("product_key") or "",
            "published_at": meta.get("published_at") or datetime.date.today().isoformat(),
            "updated_at": meta.get("updated_at") or datetime.date.today().isoformat(),
            "status": (meta.get("status") or "draft").lower(),
            "eyecatch": meta.get("eyecatch") or "",
            "tags": meta.get("tags") or "",
        },
        "body": body,
        "images": images,
    }


def serialize_frontmatter(meta: dict[str, str], body: str) -> str:
    keys = ["slug", "title", "description", "product_key", "published_at", "updated_at", "status", "eyecatch", "tags"]
    lines = ["---"]
    for k in keys:
        v = str(meta.get(k, "")).replace("\n", " ").strip()
        lines.append(f"{k}: {v}" if v else f"{k}:")
    lines.append("---")
    return "\n".join(lines) + "\n\n" + body.lstrip("\n")


EDITOR_HTML = r"""<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ローカル レビュー記事エディター｜Insta360ファン</title>
<link rel="stylesheet" href="/assets/css/style.css">
<style>
  html,body{height:100%;margin:0;background:#f3f4f6;color:#1a1a2e}
  .ed-shell{display:flex;flex-direction:column;height:100vh}
  .ed-top{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.65rem 1.2rem;background:#1e1b4b;color:#fff;flex-shrink:0}
  .ed-top h1{margin:0;font-size:1rem;font-weight:800;display:flex;align-items:center;gap:.6rem}
  .ed-top-actions{display:flex;gap:.5rem;align-items:center;flex-wrap:wrap}
  .ed-btn{border:none;border-radius:7px;padding:.45rem .85rem;font-weight:700;font-size:.84rem;cursor:pointer;background:#e2e8f0;color:#111}
  .ed-btn:hover{filter:brightness(.95)}
  .ed-btn-primary{background:#7c3aed;color:#fff}
  .ed-btn-deploy{background:#059669;color:#fff}
  .ed-btn-sm{padding:.3rem .6rem;font-size:.78rem}
  .ed-tabs{display:inline-flex;gap:.35rem;margin-left:.6rem}
  .ed-tab{border:1px solid rgba(255,255,255,.3);background:transparent;color:#e0e7ff;border-radius:7px;padding:.32rem .72rem;font-size:.82rem;font-weight:700;cursor:pointer}
  .ed-tab.active{background:#fff;color:#1e1b4b;border-color:#fff}
  .ed-main{display:grid;grid-template-columns:230px minmax(360px,1fr) minmax(360px,1fr);flex:1;min-height:0}
  .prod-view{flex:1;overflow-y:auto;padding:1.4rem;background:#faf9fc;display:none}
  .prod-view-inner{max-width:1080px;margin:0 auto}
  .prod-links-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:1rem;margin-top:1rem}
  .pl-card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:1rem;display:flex;flex-direction:column;gap:.45rem}
  .pl-card img{width:100%;height:140px;object-fit:contain}
  .pl-card h3{margin:0;font-size:.98rem}
  .pl-badges{display:flex;flex-wrap:wrap;gap:.35rem;font-size:.74rem}
  .pl-ok{background:#dcfce7;color:#166534;padding:.1rem .45rem;border-radius:4px;font-weight:700}
  .pl-no{background:#f1f5f9;color:#64748b;padding:.1rem .45rem;border-radius:4px}
  .pl-url{font-size:.74rem;color:#64748b;word-break:break-all;line-height:1.35}
  .pl-actions{margin-top:auto;padding-top:.4rem}
  .ed-side{background:#fff;border-right:1px solid #e5e7eb;overflow-y:auto;padding:.8rem}
  .ed-side-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:.6rem}
  .ed-side-head h2{margin:0;font-size:.9rem}
  .art-list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:.35rem}
  .art-item{padding:.55rem .65rem;border-radius:8px;cursor:pointer;border:1px solid transparent;font-size:.84rem}
  .art-item:hover{background:#f8fafc}
  .art-item.active{background:#ede9fe;border-color:#c4b5fd}
  .art-item .st{display:inline-block;font-size:.7rem;padding:.05rem .4rem;border-radius:4px;font-weight:700;margin-right:.3rem}
  .st-published{background:#dcfce7;color:#166534}
  .st-draft{background:#fef3c7;color:#92400e}
  .art-item .t{display:block;font-weight:700;margin-top:.2rem;word-break:break-word}
  .ed-pane{display:flex;flex-direction:column;min-height:0;border-right:1px solid #e5e7eb;background:#fff}
  .meta-box{padding:.75rem 1rem;background:#f8fafc;border-bottom:1px solid #e5e7eb;display:grid;grid-template-columns:1fr 1fr;gap:.5rem .7rem;font-size:.82rem}
  .meta-box .full{grid-column:1 / -1}
  .meta-box label{display:block;font-weight:700;margin-bottom:.15rem;color:#475569;font-size:.75rem}
  .meta-box input,.meta-box select{width:100%;padding:.35rem .5rem;border:1px solid #cbd5e1;border-radius:6px;font:inherit;background:#fff}
  .toolbar{display:flex;flex-wrap:wrap;gap:.3rem;padding:.5rem .8rem;background:#fff;border-bottom:1px solid #e5e7eb;align-items:center}
  .tb-btn{border:1px solid #d1d5db;background:#fff;border-radius:6px;padding:.28rem .52rem;font-size:.78rem;font-weight:700;cursor:pointer;color:#1f2937}
  .tb-btn:hover{background:#f3e8ff;border-color:#a78bfa;color:#5b21b6}
  .tb-sep{width:1px;height:18px;background:#e5e7eb;margin:0 .15rem}
  #md-editor{flex:1;width:100%;border:none;resize:none;padding:1rem;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.92rem;line-height:1.7;outline:none}
  .ed-preview{overflow-y:auto;padding:1.2rem 1.4rem;background:#faf9fc}
  .ed-preview .preview-wrap{background:#fff;border:1px solid var(--line);border-radius:12px;padding:1.5rem;max-width:780px;margin:0 auto}
  .status-bar{font-size:.78rem;padding:.35rem 1rem;background:#f1f5f9;border-top:1px solid #e5e7eb;color:#475569;display:flex;justify-content:space-between}
  .img-tray{display:flex;gap:.4rem;flex-wrap:wrap;padding:.4rem .8rem;background:#f8fafc;border-top:1px solid #e5e7eb;align-items:center;font-size:.76rem}
  .img-chip{display:inline-flex;align-items:center;gap:.3rem;background:#fff;border:1px solid #cbd5e1;border-radius:6px;padding:.2rem .45rem;cursor:pointer}
  .img-chip:hover{border-color:#7c3aed}
  .img-chip img{width:24px;height:24px;object-fit:cover;border-radius:3px}
  dialog{border:none;border-radius:12px;padding:1.2rem 1.4rem;max-width:480px;width:92%;box-shadow:0 20px 50px rgba(0,0,0,.25)}
  dialog::backdrop{background:rgba(15,23,42,.5)}
  dialog h3{margin:0 0 .8rem;font-size:1.05rem}
  dialog label{display:block;font-size:.8rem;font-weight:700;margin:.55rem 0 .2rem}
  dialog input{width:100%;padding:.45rem .6rem;border:1px solid #cbd5e1;border-radius:6px;font:inherit}
  .dlg-actions{display:flex;justify-content:flex-end;gap:.5rem;margin-top:1rem}
  @media (max-width:1080px){.ed-main{grid-template-columns:190px 1fr}.ed-preview{display:none}}
</style>
</head>
<body>
<div class="ed-shell">
  <header class="ed-top">
    <div style="display:flex;align-items:center;flex-wrap:wrap;gap:.5rem">
      <h1>✍️ Insta360ファン｜ローカルエディター</h1>
      <div class="ed-tabs">
        <button id="tab-reviews" class="ed-tab active" type="button" onclick="switchTab('reviews')">📝 レビュー記事</button>
        <button id="tab-products" class="ed-tab" type="button" onclick="switchTab('products')">🛒 製品リンク編集（公式・Amazon）</button>
      </div>
    </div>
    <div class="ed-top-actions">
      <span id="msg" style="font-size:.82rem;color:#c4b5fd"></span>
      <button id="btn-save-draft" class="ed-btn" onclick="saveArticle(false)">下書き保存</button>
      <button id="btn-save-build" class="ed-btn ed-btn-primary" onclick="saveArticle(true)">保存＆サイト変換（ビルド）</button>
      <button id="deploy-btn" class="ed-btn ed-btn-deploy" onclick="deployReviews()" style="display:none">本番へアップ（360camera.info）</button>
    </div>
  </header>

  <div id="view-reviews" class="ed-main">
    <aside class="ed-side">
      <div class="ed-side-head">
        <h2>記事一覧</h2>
        <button class="ed-btn ed-btn-sm ed-btn-primary" onclick="newArticle()">＋ 新規</button>
      </div>
      <ul id="art-list" class="art-list"></ul>
    </aside>

    <section class="ed-pane">
      <div class="meta-box">
        <div class="full">
          <label>記事タイトル</label>
          <input id="m-title" placeholder="例：Insta360 X6 実機レビュー｜暗所性能とバッテリー持ちを徹底検証" oninput="schedulePreview()">
        </div>
        <div>
          <label>URLスラッグ（半角英小文字・数字・ハイフン）</label>
          <input id="m-slug" placeholder="例：x6-review">
        </div>
        <div>
          <label>対象製品（製品ページと自動連携）</label>
          <select id="m-product" onchange="schedulePreview()"></select>
        </div>
        <div>
          <label>公開状態</label>
          <select id="m-status">
            <option value="draft">下書き（非公開）</option>
            <option value="published">公開（ビルド対象）</option>
          </select>
        </div>
        <div>
          <label>公開日 / 更新日</label>
          <div style="display:flex;gap:.35rem">
            <input id="m-pub" type="date" oninput="schedulePreview()">
            <input id="m-upd" type="date" oninput="schedulePreview()">
          </div>
        </div>
        <div class="full">
          <label>メタ説明文（SEO description・空欄なら本文から自動生成）</label>
          <input id="m-desc" placeholder="検索結果や一覧カードに表示される説明文（120文字目安）">
        </div>
        <div>
          <label>タグ（カンマ区切り）</label>
          <input id="m-tags" placeholder="例：360度カメラ, レビュー, Insta360 X6" oninput="schedulePreview()">
        </div>
        <div>
          <label>アイキャッチ画像（ファイル名またはアップ）</label>
          <div style="display:flex;gap:.3rem">
            <input id="m-eyecatch" placeholder="images/cover.jpg" oninput="schedulePreview()">
            <button class="ed-btn ed-btn-sm" type="button" onclick="pickImage(true)">選択</button>
          </div>
        </div>
      </div>

      <div class="toolbar">
        <button class="tb-btn" type="button" onclick="insertLine('## 大見出し')">H2 大見出し</button>
        <button class="tb-btn" type="button" onclick="insertLine('### 中見出し')">H3 中見出し</button>
        <button class="tb-btn" type="button" onclick="insertLine('#### 小見出し')">H4 小見出し</button>
        <span class="tb-sep"></span>
        <button class="tb-btn" type="button" onclick="wrapSel('**','**','太字テキスト')">B 太字</button>
        <button class="tb-btn" type="button" onclick="wrapSel('==','==','強調テキスト')">黄マーカー</button>
        <button class="tb-btn" type="button" onclick="insertLine('- リスト項目')">箇条書き</button>
        <button class="tb-btn" type="button" onclick="insertLine('1. 手順項目')">番号</button>
        <button class="tb-btn" type="button" onclick="insertLine('> 引用テキスト')">引用</button>
        <span class="tb-sep"></span>
        <button class="tb-btn" type="button" onclick="openTableDialog()">📊 表</button>
        <button class="tb-btn" type="button" onclick="pickImage(false)">🖼️ 画像</button>
        <button class="tb-btn" type="button" onclick="insertBlock(':::point ポイント見出し\nここに要点を記入\n:::')">💡 ポイント枠</button>
        <button class="tb-btn" type="button" onclick="insertBlock(':::warn 注意点\nここに注意書きを記入\n:::')">⚠️ 注意枠</button>
        <button class="tb-btn" type="button" onclick="insertBlock(':::pros-cons\n+ 良かった点1\n+ 良かった点2\n- 気になった点1\n:::')">⚖️ メリデメ</button>
        <button class="tb-btn" type="button" onclick="openAffDialog()">🛒 アフィリエイト</button>
      </div>

      <textarea id="md-editor" placeholder="ここにレビュー記事を書きます（画像はエディタにドラッグ＆ドロップでも追加できます）" oninput="schedulePreview()"></textarea>

      <div class="img-tray" id="img-tray">
        <span style="color:#64748b">記事画像：</span>
      </div>
      <div class="status-bar">
        <span id="char-count">0 文字</span>
        <span>ローカル専用エディター（127.0.0.1）</span>
      </div>
    </section>

    <section class="ed-preview">
      <div class="preview-wrap">
        <div id="preview-area"></div>
      </div>
    </section>
  </div>

  <div id="view-products" class="prod-view">
    <div class="prod-view-inner">
      <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:.5rem">
        <div>
          <h2 style="margin:0">製品一覧｜アフィリエイトリンク編集（公式サイト・Amazon）</h2>
          <p style="margin:.25rem 0 0;font-size:.86rem;color:#64748b">各製品の「リンクを編集」ボタンから公式サイトURL・Amazon URLを設定できます。保存後、右上の「本番へアップ」で360camera.infoに反映されます。</p>
        </div>
      </div>
      <div id="prod-links-grid" class="prod-links-grid"></div>
    </div>
  </div>
</div>

<input type="file" id="img-file-input" accept="image/jpeg,image/png,image/webp,image/gif" style="display:none">

<dialog id="dlg-prod-links">
  <h3 id="pl-dlg-title">アフィリエイトリンク編集</h3>
  <input type="hidden" id="pl-model-key">
  <label>公式サイト アフィリエイトURL</label>
  <input id="pl-official" type="url" placeholder="https://www.insta360.com/...">
  <label>Amazon アフィリエイトURL</label>
  <input id="pl-amazon" type="url" placeholder="https://amzn.to/... または https://www.amazon.co.jp/...">
  <p style="font-size:.78rem;color:#64748b;margin:.5rem 0 0">※空欄にして保存するとリンクを削除（非表示）にできます。</p>
  <div class="dlg-actions">
    <button class="ed-btn" type="button" onclick="document.getElementById('dlg-prod-links').close()">キャンセル</button>
    <button class="ed-btn ed-btn-primary" type="button" onclick="saveProdLinks()">保存する</button>
  </div>
</dialog>

<dialog id="dlg-table">
  <h3>表（テーブル）を挿入</h3>
  <label>列数（横）</label><input id="t-cols" type="number" min="2" max="8" value="3">
  <label>データ行数（縦）</label><input id="t-rows" type="number" min="1" max="20" value="3">
  <div class="dlg-actions">
    <button class="ed-btn" type="button" onclick="document.getElementById('dlg-table').close()">キャンセル</button>
    <button class="ed-btn ed-btn-primary" type="button" onclick="confirmTable()">挿入する</button>
  </div>
</dialog>

<dialog id="dlg-aff">
  <h3>アフィリエイト商品ボックスを挿入</h3>
  <label>商品名（見出し）</label><input id="a-title" placeholder="例：Insta360 X6（通常版）">
  <label>補足メモ（任意）</label><input id="a-note" placeholder="例：公式ストア・Amazon・楽天で最新価格をチェック">
  <label>公式ストア URL</label><input id="a-official" placeholder="https://...">
  <label>Amazon アフィリエイト URL</label><input id="a-amazon" placeholder="https://...">
  <label>楽天市場 アフィリエイト URL</label><input id="a-rakuten" placeholder="https://...">
  <label>A8 / 公式キャンペーン URL</label><input id="a-a8" placeholder="https://...">
  <label>Yahoo!ショッピング URL</label><input id="a-yahoo" placeholder="https://...">
  <div class="dlg-actions">
    <button class="ed-btn" type="button" onclick="document.getElementById('dlg-aff').close()">キャンセル</button>
    <button class="ed-btn ed-btn-primary" type="button" onclick="confirmAff()">挿入する</button>
  </div>
</dialog>

<script>
let currentFolder = "";
let products = [];
let previewTimer = null;
let uploadForEyecatch = false;

const $ = id => document.getElementById(id);
const ed = $("md-editor");

function switchTab(tab) {
  const isRev = tab === "reviews";
  $("tab-reviews").classList.toggle("active", isRev);
  $("tab-products").classList.toggle("active", !isRev);
  $("view-reviews").style.display = isRev ? "grid" : "none";
  $("view-products").style.display = isRev ? "none" : "block";
  $("btn-save-draft").style.display = isRev ? "inline-block" : "none";
  $("btn-save-build").style.display = isRev ? "inline-block" : "none";
  if (!isRev) renderProductLinksGrid();
}

function renderProductLinksGrid() {
  $("prod-links-grid").innerHTML = products.map(p => {
    const hasOff = !!(p.link_official && p.link_official.trim());
    const hasAmz = !!(p.link_amazon && p.link_amazon.trim());
    const price = p.price_jpy != null ? "¥" + Number(p.price_jpy).toLocaleString() : "価格未設定";
    return `
      <article class="pl-card">
        ${p.image_path ? `<img src="/${esc(p.image_path)}" alt="${esc(p.name)}">` : ""}
        <h3>${esc(p.name)}</h3>
        <div style="font-size:.82rem;font-weight:700">${esc(price)}</div>
        <div class="pl-badges">
          <span class="${hasOff ? 'pl-ok' : 'pl-no'}">公式サイト：${hasOff ? '設定済' : '未設定'}</span>
          <span class="${hasAmz ? 'pl-ok' : 'pl-no'}">Amazon：${hasAmz ? '設定済' : '未設定'}</span>
        </div>
        ${hasOff ? `<div class="pl-url">公式: ${esc(p.link_official)}</div>` : ""}
        ${hasAmz ? `<div class="pl-url">Amazon: ${esc(p.link_amazon)}</div>` : ""}
        <div class="pl-actions">
          <button class="ed-btn ed-btn-primary" style="width:100%" type="button" onclick="openProdLinksDialog('${esc(p.model_key)}')">リンクを編集（公式・Amazon）</button>
        </div>
      </article>
    `;
  }).join("");
}

function openProdLinksDialog(modelKey) {
  const p = products.find(x => x.model_key === modelKey);
  if (!p) return;
  $("pl-dlg-title").textContent = p.name + "｜リンク編集";
  $("pl-model-key").value = p.model_key;
  $("pl-official").value = p.link_official || "";
  $("pl-amazon").value = p.link_amazon || "";
  $("dlg-prod-links").showModal();
}

async function saveProdLinks() {
  const model_key = $("pl-model-key").value;
  const link_official = $("pl-official").value.trim();
  const link_amazon = $("pl-amazon").value.trim();
  const res = await fetch("/api/product-links", {
    method: "POST",
    headers: {"Content-Type": "application/json"},
    body: JSON.stringify({model_key, link_official, link_amazon}),
  });
  const data = await res.json();
  if (!res.ok) { setMsg(data.error || "リンク保存に失敗しました", true); return; }
  const p = products.find(x => x.model_key === model_key);
  if (p) {
    p.link_official = data.link_official;
    p.link_amazon = data.link_amazon;
    p.links_checked_at = data.links_checked_at;
  }
  renderProductLinksGrid();
  $("dlg-prod-links").close();
  setMsg((p ? p.name : model_key) + " のリンクを保存しました（「本番へアップ」で反映）");
}

function setMsg(text, isErr=false) {
  const el = $("msg");
  el.textContent = text;
  el.style.color = isErr ? "#fca5a5" : "#a7f3d0";
}

async function init() {
  const res = await fetch("/api/init");
  const data = await res.json();
  products = data.products || [];
  const sel = $("m-product");
  sel.innerHTML = '<option value="">（紐づけなし）</option>' +
    products.map(p => `<option value="${esc(p.model_key)}">${esc(p.name)}</option>`).join("");
  if (data.can_deploy) $("deploy-btn").style.display = "inline-block";
  renderArticleList(data.articles || []);
  renderProductLinksGrid();
  if (data.articles && data.articles.length > 0) {
    loadArticle(data.articles[0].folder);
  } else {
    newArticle();
  }
}

function esc(s) {
  return String(s||"").replace(/[&<>"']/g, m => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[m]));
}

function renderArticleList(articles) {
  $("art-list").innerHTML = articles.map(a => `
    <li class="art-item ${a.folder === currentFolder ? 'active' : ''}" onclick="loadArticle('${esc(a.folder)}')">
      <span class="st st-${a.status === 'published' ? 'published' : 'draft'}">${a.status === 'published' ? '公開' : '下書き'}</span>
      <span style="font-size:.72rem;color:#64748b">${esc(a.published_at)}</span>
      <span class="t">${esc(a.title)}</span>
    </li>
  `).join("");
}

async function loadArticle(folder) {
  const res = await fetch("/api/article?folder=" + encodeURIComponent(folder));
  const data = await res.json();
  currentFolder = data.folder;
  const m = data.meta;
  $("m-title").value = m.title || "";
  $("m-slug").value = m.slug || "";
  $("m-desc").value = m.description || "";
  $("m-product").value = m.product_key || "";
  $("m-status").value = m.status || "draft";
  $("m-pub").value = m.published_at || today();
  $("m-upd").value = m.updated_at || today();
  $("m-tags").value = m.tags || "";
  $("m-eyecatch").value = m.eyecatch || "";
  ed.value = data.body || "";
  renderImgTray(data.images || []);
  refreshList();
  runPreview();
  setMsg("読み込みました: " + folder);
}

function today() { return new Date().toISOString().slice(0, 10); }

function newArticle() {
  currentFolder = "";
  const d = today();
  $("m-title").value = "";
  $("m-slug").value = "review-" + d.replace(/-/g, "");
  $("m-desc").value = "";
  $("m-product").value = "";
  $("m-status").value = "draft";
  $("m-pub").value = d;
  $("m-upd").value = d;
  $("m-tags").value = "レビュー";
  $("m-eyecatch").value = "";
  ed.value = "導入文をここに書きます。\n\n## 大見出し\n\n本文テキスト。\n\n### 中見出し\n\n";
  renderImgTray([]);
  runPreview();
  setMsg("新規記事を作成中（保存でフォルダ作成）");
}

async function refreshList() {
  const res = await fetch("/api/init");
  const data = await res.json();
  renderArticleList(data.articles || []);
}

function renderImgTray(images) {
  const tray = $("img-tray");
  const folder = currentFolder || $("m-slug").value.trim();
  if (!images.length) {
    tray.innerHTML = '<span style="color:#64748b">記事画像：まだありません（🖼️画像ボタン or ドラッグ＆ドロップで追加）</span>';
    return;
  }
  tray.innerHTML = '<span style="color:#64748b">記事画像（クリックで挿入）：</span>' +
    images.map(fn => `
      <span class="img-chip" onclick="insertBlock('![画像の説明](images/${esc(fn)} \\\"キャプション\\\")')">
        <img src="/preview-img/${encodeURIComponent(folder)}/${encodeURIComponent(fn)}">${esc(fn)}
      </span>
    `).join("");
}

function wrapSel(before, after, placeholder) {
  const s = ed.selectionStart, e = ed.selectionEnd;
  const sel = ed.value.slice(s, e) || placeholder;
  ed.setRangeText(before + sel + after, s, e, "select");
  ed.focus();
  schedulePreview();
}

function insertLine(text) {
  const s = ed.selectionStart;
  const prefix = (s > 0 && ed.value[s - 1] !== "\n") ? "\n\n" : "";
  ed.setRangeText(prefix + text + "\n", s, ed.selectionEnd, "end");
  ed.focus();
  schedulePreview();
}

function insertBlock(block) {
  const s = ed.selectionStart;
  const prefix = (s > 0 && ed.value[s - 1] !== "\n") ? "\n\n" : "";
  ed.setRangeText(prefix + block + "\n\n", s, ed.selectionEnd, "end");
  ed.focus();
  schedulePreview();
}

function openTableDialog() { $("dlg-table").showModal(); }
function confirmTable() {
  const cols = Math.max(2, Math.min(8, parseInt($("t-cols").value, 10) || 3));
  const rows = Math.max(1, Math.min(20, parseInt($("t-rows").value, 10) || 3));
  const head = "| " + Array.from({length: cols}, (_, i) => `項目${i+1}`).join(" | ") + " |";
  const sep  = "|" + Array.from({length: cols}, () => "---").join("|") + "|";
  const body = Array.from({length: rows}, (_, r) => "| " + Array.from({length: cols}, (_, c) => `値${r+1}-${c+1}`).join(" | ") + " |").join("\n");
  insertBlock(head + "\n" + sep + "\n" + body);
  $("dlg-table").close();
}

function openAffDialog() {
  const pk = $("m-product").value;
  const prod = products.find(p => p.model_key === pk);
  $("a-title").value = prod ? prod.name : "";
  $("a-note").value = "公式ストア・Amazon・楽天市場で最新価格をチェック";
  $("a-official").value = (prod && prod.link_official) ? prod.link_official : "";
  $("a-amazon").value = (prod && prod.link_amazon) ? prod.link_amazon : "";
  $("a-rakuten").value = ""; $("a-a8").value = ""; $("a-yahoo").value = "";
  $("dlg-aff").showModal();
}
function confirmAff() {
  const lines = [":::affiliate"];
  const fields = [["title","a-title"],["note","a-note"],["official","a-official"],["amazon","a-amazon"],["rakuten","a-rakuten"],["a8","a-a8"],["yahoo","a-yahoo"]];
  for (const [k, id] of fields) {
    const v = $(id).value.trim();
    if (v) lines.push(`${k}: ${v}`);
  }
  lines.push(":::");
  insertBlock(lines.join("\n"));
  $("dlg-aff").close();
}

function pickImage(forEyecatch) {
  uploadForEyecatch = forEyecatch;
  $("img-file-input").value = "";
  $("img-file-input").click();
}

$("img-file-input").addEventListener("change", async (ev) => {
  const file = ev.target.files[0];
  if (file) await uploadImageFile(file, uploadForEyecatch);
});

ed.addEventListener("dragover", e => { e.preventDefault(); });
ed.addEventListener("drop", async (e) => {
  const file = e.dataTransfer.files && e.dataTransfer.files[0];
  if (file && file.type.startsWith("image/")) {
    e.preventDefault();
    await uploadImageFile(file, false);
  }
});

async function uploadImageFile(file, forEyecatch) {
  const slug = $("m-slug").value.trim().toLowerCase();
  if (!/^[a-z0-9][a-z0-9_-]*$/.test(slug)) {
    setMsg("先に有効なURLスラッグ（半角英小文字・数字・ハイフン）を入力してください", true);
    return;
  }
  const folder = currentFolder || slug;
  const b64 = await new Promise((resolve, reject) => {
    const fr = new FileReader();
    fr.onload = () => resolve(fr.result.split(",")[1]);
    fr.onerror = reject;
    fr.readAsDataURL(file);
  });
  const res = await fetch("/api/upload-image", {
    method: "POST",
    headers: {"Content-Type": "application/json"},
    body: JSON.stringify({folder, filename: file.name, data_b64: b64}),
  });
  const data = await res.json();
  if (!res.ok) { setMsg(data.error || "画像アップロード失敗", true); return; }
  currentFolder = data.folder;
  if (forEyecatch) {
    $("m-eyecatch").value = "images/" + data.filename;
  } else {
    insertBlock(`![${file.name.replace(/\.[^.]+$/, '')}](images/${data.filename} "キャプション")`);
  }
  renderImgTray(data.images || []);
  runPreview();
  setMsg("画像を保存しました: " + data.filename);
}

function schedulePreview() {
  $("char-count").textContent = ed.value.length.toLocaleString() + " 文字";
  clearTimeout(previewTimer);
  previewTimer = setTimeout(runPreview, 180);
}

async function runPreview() {
  $("char-count").textContent = ed.value.length.toLocaleString() + " 文字";
  const folder = currentFolder || $("m-slug").value.trim() || "draft";
  const res = await fetch("/api/preview", {
    method: "POST",
    headers: {"Content-Type": "application/json"},
    body: JSON.stringify({
      folder,
      title: $("m-title").value,
      published_at: $("m-pub").value,
      updated_at: $("m-upd").value,
      eyecatch: $("m-eyecatch").value,
      tags: $("m-tags").value,
      body: ed.value,
    }),
  });
  const data = await res.json();
  $("preview-area").innerHTML = data.html || "";
}

async function saveArticle(andBuild) {
  const slug = $("m-slug").value.trim().toLowerCase();
  if (!/^[a-z0-9][a-z0-9_-]*$/.test(slug)) {
    setMsg("URLスラッグは半角英小文字・数字・ハイフン・アンダースコアで入力してください", true);
    return;
  }
  if (!$("m-title").value.trim()) {
    setMsg("記事タイトルを入力してください", true);
    return;
  }
  const payload = {
    prev_folder: currentFolder,
    build: andBuild,
    meta: {
      slug,
      title: $("m-title").value.trim(),
      description: $("m-desc").value.trim(),
      product_key: $("m-product").value,
      published_at: $("m-pub").value || today(),
      updated_at: $("m-upd").value || today(),
      status: $("m-status").value,
      eyecatch: $("m-eyecatch").value.trim(),
      tags: $("m-tags").value.trim(),
    },
    body: ed.value,
  };
  const res = await fetch("/api/save", {
    method: "POST",
    headers: {"Content-Type": "application/json"},
    body: JSON.stringify(payload),
  });
  const data = await res.json();
  if (!res.ok) { setMsg(data.error || "保存失敗", true); return; }
  currentFolder = data.folder;
  await refreshList();
  setMsg(andBuild ? `保存＆ビルド完了（公開記事 ${data.published_count}件）` : "保存しました");
}

async function deployReviews() {
  if (!confirm("保存済みの公開レビュー記事と製品アフィリエイトリンクを 360camera.info へアップロードしますか？")) return;
  setMsg("本番サーバーへアップロード中...");
  const res = await fetch("/api/deploy", {method: "POST"});
  const data = await res.json();
  if (!res.ok) { setMsg(data.error || "アップロード失敗", true); return; }
  setMsg(`本番アップ完了！（${data.uploaded}ファイル / 公開記事 ${data.reviews}件）`);
}

init();
</script>
</body>
</html>
"""


class EditorHandler(BaseHTTPRequestHandler):
    def log_message(self, fmt: str, *args: object) -> None:
        pass

    def send_json(self, obj: object, code: int = 200) -> None:
        raw = json.dumps(obj, ensure_ascii=False).encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", "application/json; charset=UTF-8")
        self.send_header("Content-Length", str(len(raw)))
        self.end_headers()
        self.wfile.write(raw)

    def send_file(self, abs_path: str) -> None:
        if not os.path.isfile(abs_path):
            self.send_error(404)
            return
        ctype, _ = mimetypes.guess_type(abs_path)
        data = open(abs_path, "rb").read()
        self.send_response(200)
        self.send_header("Content-Type", ctype or "application/octet-stream")
        self.send_header("Content-Length", str(len(data)))
        self.end_headers()
        self.wfile.write(data)

    def read_json(self) -> dict:
        length = int(self.headers.get("Content-Length", "0"))
        raw = self.rfile.read(length) if length > 0 else b"{}"
        return json.loads(raw.decode("utf-8"))

    def do_GET(self) -> None:
        parsed = urllib.parse.urlsplit(self.path)
        path = parsed.path
        qs = urllib.parse.parse_qs(parsed.query)

        if path == "/":
            raw = EDITOR_HTML.encode("utf-8")
            self.send_response(200)
            self.send_header("Content-Type", "text/html; charset=UTF-8")
            self.send_header("Content-Length", str(len(raw)))
            self.end_headers()
            self.wfile.write(raw)
            return

        if path == "/api/init":
            self.send_json({
                "articles": list_articles(),
                "products": list_products(),
                "can_deploy": os.path.isfile(os.path.join(ROOT, ".deploy.json")),
            })
            return

        if path == "/api/article":
            folder = (qs.get("folder") or [""])[0]
            try:
                self.send_json(load_article(folder))
            except Exception as e:
                self.send_json({"error": str(e)}, 404)
            return

        if path.startswith("/preview-img/"):
            parts = path[len("/preview-img/"):].split("/", 1)
            if len(parts) == 2:
                folder = os.path.basename(urllib.parse.unquote(parts[0]))
                fn = os.path.basename(urllib.parse.unquote(parts[1]))
                self.send_file(os.path.join(CONTENT_DIR, folder, "images", fn))
                return

        if path.startswith("/assets/"):
            rel = os.path.normpath(path.lstrip("/"))
            if not rel.startswith("assets" + os.sep):
                self.send_error(403)
                return
            self.send_file(os.path.join(ROOT, rel))
            return

        self.send_error(404)

    def do_POST(self) -> None:
        path = urllib.parse.urlsplit(self.path).path
        try:
            if path == "/api/preview":
                d = self.read_json()
                folder = os.path.basename(str(d.get("folder") or "draft"))
                body = str(d.get("body") or "")
                body_html, toc, has_aff, _ = build_reviews.render_markdown(body, folder, img_prefix="/preview-img/")
                title = html_lib.escape(str(d.get("title") or "（無題のレビュー記事）"))
                pub = html_lib.escape(str(d.get("published_at") or ""))
                upd = html_lib.escape(str(d.get("updated_at") or ""))
                pr_html = '<p class="pr-notice">※本記事にはプロモーション（アフィリエイトリンク）が含まれます。</p>' if has_aff else ""
                eye = str(d.get("eyecatch") or "").strip()
                eye_html = ""
                if eye:
                    eye_url, _ = build_reviews.resolve_img_src(eye, folder, "/preview-img/")
                    if eye_url:
                        eye_html = f'<img class="review-eyecatch" src="{html_lib.escape(eye_url, quote=True)}" alt="{title}">'
                toc_html = ""
                if toc:
                    lis = "".join(
                        f'<li class="toc-l{t["level"]}"><a href="#{html_lib.escape(t["id"])}">{html_lib.escape(t["text"])}</a></li>'
                        for t in toc
                    )
                    toc_html = f'<nav class="toc"><div class="toc-title">目次</div><ol>{lis}</ol></nav>'
                date_html = f'<p class="review-meta">公開：{pub}' + (f' ／ 更新：{upd}' if upd and upd != pub else '') + '</p>'
                full = f'<article class="review-article">{pr_html}<h1>{title}</h1>{date_html}{eye_html}{toc_html}<div class="review-body">{body_html}</div></article>'
                self.send_json({"html": full})
                return

            if path == "/api/upload-image":
                d = self.read_json()
                folder = os.path.basename(str(d.get("folder") or "")).strip()
                if not folder or folder.startswith("."):
                    self.send_json({"error": "フォルダ名が不正です"}, 400)
                    return
                raw_name = os.path.basename(str(d.get("filename") or "image.jpg"))
                stem, ext = os.path.splitext(raw_name)
                ext = ext.lower()
                if ext not in ALLOWED_IMG_EXT:
                    self.send_json({"error": "対応画像形式は jpg / png / webp / gif のみです"}, 400)
                    return
                safe_stem = re.sub(r"[^a-zA-Z0-9_-]+", "-", stem).strip("-") or "img"
                fn = f"{safe_stem}{ext}"
                img_dir = os.path.join(CONTENT_DIR, folder, "images")
                os.makedirs(img_dir, exist_ok=True)
                data = base64.b64decode(str(d.get("data_b64") or ""))
                if len(data) > 10 * 1024 * 1024:
                    self.send_json({"error": "画像サイズは10MB以下にしてください"}, 400)
                    return
                with open(os.path.join(img_dir, fn), "wb") as fp:
                    fp.write(data)
                images = [f for f in sorted(os.listdir(img_dir)) if not f.startswith(".") and os.path.splitext(f)[1].lower() in ALLOWED_IMG_EXT]
                self.send_json({"folder": folder, "filename": fn, "images": images})
                return

            if path == "/api/save":
                d = self.read_json()
                meta = d.get("meta") or {}
                slug = str(meta.get("slug") or "").strip().lower()
                if not build_reviews.SAFE_SLUG_RE.match(slug):
                    self.send_json({"error": "スラッグは半角英小文字・数字・ハイフン・アンダースコアにしてください"}, 400)
                    return
                prev = os.path.basename(str(d.get("prev_folder") or "")).strip()
                target_folder = prev if (prev and prev.startswith("_") and meta.get("status") != "published") else slug
                target_dir = os.path.join(CONTENT_DIR, target_folder)
                os.makedirs(target_dir, exist_ok=True)
                if prev and prev != target_folder:
                    prev_dir = os.path.join(CONTENT_DIR, prev)
                    prev_imgs = os.path.join(prev_dir, "images")
                    if os.path.isdir(prev_imgs):
                        os.makedirs(os.path.join(target_dir, "images"), exist_ok=True)
                        for fn in os.listdir(prev_imgs):
                            sp = os.path.join(prev_imgs, fn)
                            if os.path.isfile(sp):
                                with open(sp, "rb") as sfp, open(os.path.join(target_dir, "images", fn), "wb") as dfp:
                                    dfp.write(sfp.read())
                md_text = serialize_frontmatter(meta, str(d.get("body") or ""))
                with open(os.path.join(target_dir, "article.md"), "w", encoding="utf-8") as fp:
                    fp.write(md_text)

                pub_count = 0
                if d.get("build"):
                    built = build_reviews.build_all()
                    pub_count = len(built["reviews"])
                self.send_json({"folder": target_folder, "published_count": pub_count})
                return

            if path == "/api/product-links":
                d = self.read_json()
                mk = str(d.get("model_key") or "").strip()
                off = str(d.get("link_official") or "").strip()
                amz = str(d.get("link_amazon") or "").strip()
                try:
                    res = save_product_links(mk, off, amz)
                    self.send_json(res)
                except ValueError as ve:
                    self.send_json({"error": str(ve)}, 400)
                except FileNotFoundError as fe:
                    self.send_json({"error": str(fe)}, 404)
                return

            if path == "/api/deploy":
                res = deploy_reviews.deploy()
                self.send_json(res)
                return

            self.send_error(404)
        except Exception as e:
            self.send_json({"error": str(e)}, 500)


def main() -> None:
    port = int(sys.argv[1]) if len(sys.argv) > 1 else 8765
    server = ThreadingHTTPServer(("127.0.0.1", port), EditorHandler)
    url = f"http://127.0.0.1:{port}/"
    print(f"Review Editor running at {url}  (Ctrl+C to stop)")
    if "--no-browser" not in sys.argv:
        try:
            webbrowser.open(url)
        except Exception:
            pass
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        print("\nStopped.")


if __name__ == "__main__":
    main()
