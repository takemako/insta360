#!/usr/bin/env python3
"""Build data/reviews.json and sync review images from content/reviews/<slug>/article.md."""
from __future__ import annotations

import datetime
import html
import json
import os
import re
import shutil
from typing import Any

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
CONTENT_DIR = os.path.join(ROOT, "content", "reviews")
IMG_OUT_DIR = os.path.join(ROOT, "assets", "img", "reviews")
OUT_JSON = os.path.join(ROOT, "data", "reviews.json")

SAFE_SLUG_RE = re.compile(r"^[a-z0-9][a-z0-9_-]{0,80}$")
SAFE_URL_RE = re.compile(r"^(https?://|/)", re.I)


def is_safe_url(u: str) -> bool:
    u = u.strip()
    return bool(u and SAFE_URL_RE.match(u))


def parse_frontmatter(text: str) -> tuple[dict[str, str], str]:
    text = text.replace("\r\n", "\n").replace("\r", "\n")
    m = re.match(r"^---\n(.*?)\n---\n?(.*)$", text, re.S)
    if not m:
        return {}, text
    meta: dict[str, str] = {}
    for line in m.group(1).split("\n"):
        line = line.strip()
        if not line or line.startswith("#") or ":" not in line:
            continue
        k, v = line.split(":", 1)
        meta[k.strip().lower()] = v.strip().strip('"').strip("'")
    return meta, m.group(2)


def resolve_img_src(src: str, slug: str, img_prefix: str) -> tuple[str, str | None]:
    """Resolve image path. Returns (rendered_url, local_rel_filename_or_None)."""
    src = src.strip()
    if src.startswith("http://") or src.startswith("https://") or src.startswith("/"):
        return src, None
    clean = src.lstrip("./")
    if clean.startswith("images/"):
        clean = clean[len("images/"):]
    # Prevent path traversal
    clean = os.path.basename(clean)
    if not clean:
        return "", None
    return f"{img_prefix}{slug}/{clean}", clean


def render_inline(text: str) -> str:
    """Render inline markdown safely (code, links, bold, italic, marker)."""
    tokens: list[str] = []

    def stash(html_frag: str) -> str:
        idx = len(tokens)
        tokens.append(html_frag)
        return f"\x00TOK{idx}\x00"

    # 1. Inline code
    def repl_code(m: re.Match[str]) -> str:
        return stash(f"<code>{html.escape(m.group(1))}</code>")

    s = re.sub(r"`([^`\n]+)`", repl_code, text)

    # 2. Inline links [label](url)
    def repl_link(m: re.Match[str]) -> str:
        label = html.escape(m.group(1))
        url = m.group(2).strip()
        if not is_safe_url(url):
            return label
        ext = url.startswith("http://") or url.startswith("https://")
        attrs = ' target="_blank" rel="noopener"' if ext else ""
        return stash(f'<a href="{html.escape(url, quote=True)}"{attrs}>{label}</a>')

    s = re.sub(r"\[([^\]]+)\]\(([^)\s]+)\)", repl_link, s)

    # Escape remaining plain text
    s = html.escape(s)

    # 3. Bold **text**
    s = re.sub(r"\*\*([^*\n]+)\*\*", r"<strong>\1</strong>", s)
    # 4. Highlight ==text==
    s = re.sub(r"==([^=\n]+)==", r'<mark class="hl">\1</mark>', s)
    # 5. Italic *text*
    s = re.sub(r"(?<!\*)\*([^*\n]+)\*(?!\*)", r"<em>\1</em>", s)

    # Restore stashed HTML
    for idx, frag in enumerate(tokens):
        s = s.replace(f"\x00TOK{idx}\x00", frag)
    return s


def render_affiliate_box(lines: list[str], slug: str, img_prefix: str, used_images: set[str]) -> str:
    kv: dict[str, str] = {}
    for line in lines:
        line = line.strip()
        if not line or ":" not in line:
            continue
        k, v = line.split(":", 1)
        kv[k.strip().lower()] = v.strip()

    title = kv.get("title", "おすすめ製品")
    note = kv.get("note", "")
    img_raw = kv.get("image", "")
    img_html = ""
    if img_raw:
        img_url, local_fn = resolve_img_src(img_raw, slug, img_prefix)
        if local_fn:
            used_images.add(local_fn)
        if img_url:
            img_html = f'<div class="aff-img"><img src="{html.escape(img_url, quote=True)}" alt="{html.escape(title, quote=True)}" loading="lazy"></div>'

    buttons = [
        ("official", "公式ストアで見る", "aff-btn-official"),
        ("amazon", "Amazonで見る", "aff-btn-amazon"),
        ("rakuten", "楽天市場で見る", "aff-btn-rakuten"),
        ("a8", "公式キャンペーンを見る", "aff-btn-a8"),
        ("yahoo", "Yahoo!ショッピングで見る", "aff-btn-yahoo"),
    ]
    btn_html = []
    for key, label, cls in buttons:
        u = kv.get(key, "")
        if is_safe_url(u):
            btn_html.append(
                f'<a class="aff-btn {cls}" href="{html.escape(u, quote=True)}" target="_blank" rel="nofollow sponsored noopener">{label}</a>'
            )

    if not btn_html:
        btn_html.append('<span class="aff-pending">※リンクURLを設定すると購入ボタンが表示されます</span>')

    note_html = f'<p class="aff-note">{render_inline(note)}</p>' if note else ""
    return (
        '<div class="aff-box">'
        f"{img_html}"
        '<div class="aff-body">'
        f'<div class="aff-title">{html.escape(title)}</div>'
        f"{note_html}"
        f'<div class="aff-btns">{"".join(btn_html)}</div>'
        "</div></div>"
    )


def render_pros_cons(lines: list[str]) -> str:
    pros: list[str] = []
    cons: list[str] = []
    for line in lines:
        s = line.strip()
        if s.startswith("+ "):
            pros.append(s[2:].strip())
        elif s.startswith("- "):
            cons.append(s[2:].strip())
    p_li = "".join(f"<li>{render_inline(x)}</li>" for x in pros) or "<li>（記入なし）</li>"
    c_li = "".join(f"<li>{render_inline(x)}</li>" for x in cons) or "<li>（記入なし）</li>"
    return (
        '<div class="pros-cons">'
        f'<div class="pc-col pc-pros"><div class="pc-head">良い点（メリット）</div><ul>{p_li}</ul></div>'
        f'<div class="pc-col pc-cons"><div class="pc-head">気になる点（デメリット）</div><ul>{c_li}</ul></div>'
        "</div>"
    )


def parse_table_row(line: str) -> list[str]:
    s = line.strip()
    if s.startswith("|"):
        s = s[1:]
    if s.endswith("|"):
        s = s[:-1]
    return [c.strip() for c in s.split("|")]


def is_table_sep(line: str) -> bool:
    s = line.strip()
    if "|" not in s:
        return False
    cells = parse_table_row(s)
    return bool(cells) and all(re.match(r"^:?-{2,}:?$", c) for c in cells)


def render_markdown(
    body: str,
    slug: str,
    img_prefix: str = "{{ASSET_BASE}}assets/img/reviews/",
) -> tuple[str, list[dict[str, Any]], bool, set[str]]:
    """Convert extended Markdown to safe HTML, TOC list, has_affiliate flag, and local images set."""
    lines = body.replace("\r\n", "\n").replace("\r", "\n").split("\n")
    out: list[str] = []
    toc: list[dict[str, Any]] = []
    has_affiliate = False
    used_images: set[str] = set()
    sec_num = 0
    i = 0
    n = len(lines)

    while i < n:
        line = lines[i]
        stripped = line.strip()

        # Blank line
        if not stripped:
            i += 1
            continue

        # Custom container :::type [title] ... :::
        m_box = re.match(r"^:::([a-z0-9_-]+)(?:\s+(.*))?$", stripped)
        if m_box:
            btype = m_box.group(1).lower()
            btitle = (m_box.group(2) or "").strip()
            i += 1
            inner: list[str] = []
            while i < n and lines[i].strip() != ":::":
                inner.append(lines[i])
                i += 1
            if i < n and lines[i].strip() == ":::":
                i += 1

            if btype == "affiliate":
                has_affiliate = True
                out.append(render_affiliate_box(inner, slug, img_prefix, used_images))
            elif btype == "pros-cons":
                out.append(render_pros_cons(inner))
            elif btype in ("point", "warn", "note"):
                default_titles = {"point": "ポイント", "warn": "注意点", "note": "補足"}
                t_text = btitle or default_titles[btype]
                inner_html, _, sub_aff, sub_imgs = render_markdown("\n".join(inner), slug, img_prefix)
                has_affiliate = has_affiliate or sub_aff
                used_images |= sub_imgs
                out.append(
                    f'<div class="box box-{btype}">'
                    f'<div class="box-title">{html.escape(t_text)}</div>'
                    f'<div class="box-body">{inner_html}</div>'
                    "</div>"
                )
            else:
                inner_html, _, sub_aff, sub_imgs = render_markdown("\n".join(inner), slug, img_prefix)
                has_affiliate = has_affiliate or sub_aff
                used_images |= sub_imgs
                out.append(f'<div class="box">{inner_html}</div>')
            continue

        # Horizontal rule
        if re.match(r"^(-{3,}|\*{3,}|_{3,})$", stripped):
            out.append("<hr>")
            i += 1
            continue

        # Headings (##, ###, ####)
        m_h = re.match(r"^(#{2,4})\s+(.+)$", stripped)
        if m_h:
            level = len(m_h.group(1))
            htext = m_h.group(2).strip()
            sec_num += 1
            sec_id = f"sec-{sec_num}"
            if level in (2, 3):
                toc.append({"id": sec_id, "level": level, "text": htext})
            out.append(f'<h{level} id="{sec_id}">{render_inline(htext)}</h{level}>')
            i += 1
            continue

        # Standalone image ![alt](src "caption")
        m_img = re.match(r'^!\[([^\]]*)\]\(([^)\s]+)(?:\s+"([^"]*)")?\)$', stripped)
        if m_img:
            alt = m_img.group(1).strip()
            raw_src = m_img.group(2).strip()
            caption = (m_img.group(3) or "").strip()
            img_url, local_fn = resolve_img_src(raw_src, slug, img_prefix)
            if local_fn:
                used_images.add(local_fn)
            if img_url:
                cap_html = f"<figcaption>{html.escape(caption)}</figcaption>" if caption else ""
                out.append(
                    '<figure class="review-figure">'
                    f'<img src="{html.escape(img_url, quote=True)}" alt="{html.escape(alt or caption, quote=True)}" loading="lazy">'
                    f"{cap_html}</figure>"
                )
            i += 1
            continue

        # Table
        if "|" in stripped and i + 1 < n and is_table_sep(lines[i + 1]):
            headers = parse_table_row(line)
            i += 2
            rows: list[list[str]] = []
            while i < n and "|" in lines[i].strip() and lines[i].strip():
                rows.append(parse_table_row(lines[i]))
                i += 1
            th = "".join(f"<th>{render_inline(h)}</th>" for h in headers)
            tbody_rows = []
            for r in rows:
                tds = "".join(f"<td>{render_inline(c)}</td>" for c in r)
                tbody_rows.append(f"<tr>{tds}</tr>")
            out.append(
                '<div class="table-wrap"><table class="review-table">'
                f"<thead><tr>{th}</tr></thead>"
                f'<tbody>{"".join(tbody_rows)}</tbody>'
                "</table></div>"
            )
            continue

        # Blockquote
        if stripped.startswith(">"):
            q_lines: list[str] = []
            while i < n and lines[i].strip().startswith(">"):
                q_lines.append(re.sub(r"^>\s?", "", lines[i].strip()))
                i += 1
            out.append(f'<blockquote><p>{"<br>".join(render_inline(x) for x in q_lines)}</p></blockquote>')
            continue

        # Unordered list
        if re.match(r"^[-*]\s+", stripped):
            items: list[str] = []
            while i < n and re.match(r"^[-*]\s+", lines[i].strip()):
                items.append(re.sub(r"^[-*]\s+", "", lines[i].strip()))
                i += 1
            out.append("<ul>" + "".join(f"<li>{render_inline(x)}</li>" for x in items) + "</ul>")
            continue

        # Ordered list
        if re.match(r"^\d+\.\s+", stripped):
            items = []
            while i < n and re.match(r"^\d+\.\s+", lines[i].strip()):
                items.append(re.sub(r"^\d+\.\s+", "", lines[i].strip()))
                i += 1
            out.append("<ol>" + "".join(f"<li>{render_inline(x)}</li>" for x in items) + "</ol>")
            continue

        # Paragraph (collect consecutive plain lines)
        p_lines: list[str] = []
        while i < n:
            s = lines[i].strip()
            if (
                not s
                or s.startswith(":::")
                or re.match(r"^#{2,4}\s+", s)
                or re.match(r"^[-*]\s+", s)
                or re.match(r"^\d+\.\s+", s)
                or s.startswith(">")
                or re.match(r"^(-{3,}|\*{3,}|_{3,})$", s)
                or re.match(r'^!\[([^\]]*)\]\(([^)\s]+)(?:\s+"([^"]*)")?\)$', s)
                or ("|" in s and i + 1 < n and is_table_sep(lines[i + 1]))
            ):
                break
            p_lines.append(s)
            i += 1
        out.append("<p>" + "<br>".join(render_inline(x) for x in p_lines) + "</p>")

    return "\n".join(out), toc, has_affiliate, used_images


def build_all() -> dict[str, Any]:
    os.makedirs(CONTENT_DIR, exist_ok=True)
    os.makedirs(IMG_OUT_DIR, exist_ok=True)

    reviews: list[dict[str, Any]] = []
    published_slugs: set[str] = set()

    for entry in sorted(os.listdir(CONTENT_DIR)):
        if entry.startswith(".") or entry.startswith("_"):
            continue
        folder = os.path.join(CONTENT_DIR, entry)
        md_path = os.path.join(folder, "article.md")
        if not os.path.isdir(folder) or not os.path.isfile(md_path):
            continue

        raw = open(md_path, encoding="utf-8").read()
        meta, body = parse_frontmatter(raw)
        slug = (meta.get("slug") or entry).strip().lower()
        if not SAFE_SLUG_RE.match(slug):
            print(f"SKIP invalid slug: {slug}")
            continue

        status = (meta.get("status") or "draft").strip().lower()
        if status != "published":
            continue

        published_slugs.add(slug)
        body_html, toc, has_affiliate, used_images = render_markdown(body, slug)

        # Eyecatch image
        eyecatch_rel = ""
        eyecatch_raw = (meta.get("eyecatch") or "").strip()
        if eyecatch_raw:
            if eyecatch_raw.startswith("http://") or eyecatch_raw.startswith("https://"):
                eyecatch_rel = eyecatch_raw
            else:
                fn = os.path.basename(eyecatch_raw.lstrip("./"))
                if fn:
                    used_images.add(fn)
                    eyecatch_rel = f"assets/img/reviews/{slug}/{fn}"

        # Sync images from content/reviews/<entry>/images/ -> assets/img/reviews/<slug>/
        src_img_dir = os.path.join(folder, "images")
        dst_img_dir = os.path.join(IMG_OUT_DIR, slug)
        if os.path.isdir(src_img_dir):
            os.makedirs(dst_img_dir, exist_ok=True)
            for fn in os.listdir(src_img_dir):
                if fn.startswith("."):
                    continue
                sp = os.path.join(src_img_dir, fn)
                if os.path.isfile(sp):
                    shutil.copy2(sp, os.path.join(dst_img_dir, fn))

        # Auto description fallback
        desc = (meta.get("description") or "").strip()
        if not desc:
            plain = re.sub(r"<[^>]+>", "", body_html)
            plain = re.sub(r"\s+", " ", plain).strip()
            desc = plain[:120]

        today = datetime.date.today().isoformat()
        pub_date = (meta.get("published_at") or today).strip()
        upd_date = (meta.get("updated_at") or pub_date).strip()
        tags = [t.strip() for t in (meta.get("tags") or "").split(",") if t.strip()]

        reviews.append({
            "slug": slug,
            "title": (meta.get("title") or slug).strip(),
            "description": desc,
            "product_key": (meta.get("product_key") or "").strip(),
            "published_at": pub_date,
            "updated_at": upd_date,
            "eyecatch": eyecatch_rel,
            "tags": tags,
            "has_affiliate": has_affiliate,
            "toc": toc,
            "body_html": body_html,
        })

    # Clean stale image folders of unpublished/removed slugs
    if os.path.isdir(IMG_OUT_DIR):
        for entry in os.listdir(IMG_OUT_DIR):
            p = os.path.join(IMG_OUT_DIR, entry)
            if os.path.isdir(p) and entry not in published_slugs:
                shutil.rmtree(p)

    reviews.sort(key=lambda r: (r["published_at"], r["slug"]), reverse=True)
    payload = {
        "generated_at": datetime.date.today().isoformat(),
        "reviews": reviews,
    }
    with open(OUT_JSON, "w", encoding="utf-8") as fp:
        json.dump(payload, fp, ensure_ascii=False, indent=2)
    print(f"reviews.json built: {len(reviews)} published review(s)")
    return payload


if __name__ == "__main__":
    build_all()
