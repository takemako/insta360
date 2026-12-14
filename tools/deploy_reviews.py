#!/usr/bin/env python3
"""Build published review articles and deploy data/reviews.json + assets/img/reviews/ via FTPS.

Reads FTP settings from .deploy.json (gitignored; copy deploy.sample.json to .deploy.json).
Does NOT touch data/site.sqlite so production inquiries and admin edits remain intact.
"""
from __future__ import annotations

import ftplib
import json
import os
import sys

SCRIPT_DIR = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(SCRIPT_DIR)
sys.path.insert(0, SCRIPT_DIR)
import build_reviews  # noqa: E402


def ensure_remote_dir(ftp: ftplib.FTP, remote_dir: str, created: set[str]) -> None:
    if remote_dir in created:
        return
    parts = [p for p in remote_dir.split("/") if p]
    cur = ""
    for part in parts:
        cur += "/" + part
        if cur in created:
            continue
        try:
            ftp.mkd(cur)
        except ftplib.error_perm:
            pass
        created.add(cur)


def deploy() -> dict[str, object]:
    built = build_reviews.build_all()
    cfg_path = os.path.join(ROOT, ".deploy.json")
    if not os.path.isfile(cfg_path):
        raise FileNotFoundError(".deploy.json が見つかりません。deploy.sample.json をコピーして設定してください。")

    cfg = json.load(open(cfg_path, encoding="utf-8"))
    host = cfg["host"]
    port = int(cfg.get("port", 21))
    user = cfg["user"]
    password = cfg["password"]
    remote_root = cfg.get("remote_root", "/public_html").rstrip("/")
    use_tls = bool(cfg.get("use_tls", True))

    upload_files = ["data/reviews.json"]
    if os.path.isfile(os.path.join(ROOT, "data", "affiliate_links.json")):
        upload_files.append("data/affiliate_links.json")
    img_root = os.path.join(ROOT, "assets", "img", "reviews")
    if os.path.isdir(img_root):
        for r, dirs, files in os.walk(img_root):
            dirs[:] = sorted(d for d in dirs if not d.startswith("."))
            for fn in sorted(files):
                if fn.startswith("."):
                    continue
                abs_p = os.path.join(r, fn)
                rel = os.path.relpath(abs_p, ROOT).replace(os.sep, "/")
                upload_files.append(rel)

    if use_tls:
        ftp = ftplib.FTP_TLS()
        ftp.connect(host, port, timeout=30)
        ftp.auth()
        ftp.login(user, password)
        ftp.prot_p()
    else:
        ftp = ftplib.FTP()
        ftp.connect(host, port, timeout=30)
        ftp.login(user, password)

    created = {remote_root}
    for rel in upload_files:
        local_path = os.path.join(ROOT, rel)
        remote_path = f"{remote_root}/{rel}"
        ensure_remote_dir(ftp, os.path.dirname(remote_path), created)
        with open(local_path, "rb") as fp:
            ftp.storbinary(f"STOR {remote_path}", fp)
        print(f"  UP  {rel} ({os.path.getsize(local_path)} B)")

    ftp.quit()
    print(f"Deployed {len(upload_files)} file(s) ({len(built['reviews'])} published reviews).")
    return {"uploaded": len(upload_files), "reviews": len(built["reviews"])}


if __name__ == "__main__":
    deploy()
