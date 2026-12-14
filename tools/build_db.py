#!/usr/bin/env python3
"""Build data/site.sqlite from data/schema.sql + data/seed.json (wardrobe export)."""
import json, sqlite3, os, datetime
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
seed = json.load(open(f'{ROOT}/data/seed.json', encoding='utf-8'))
db_path = f'{ROOT}/data/site.sqlite'
if os.path.exists(db_path): os.remove(db_path)
db = sqlite3.connect(db_path)
db.executescript(open(f'{ROOT}/data/schema.sql', encoding='utf-8').read())
today = '2026-12-14'
for p in seed['products']:
    w = p.get('wardrobe') or {}
    db.execute('''INSERT INTO products
      (model_key,name,category,price_jpy,price_note,specs,release_info,source_url,image_path,
       status,memo,review_url,sort_order,price_checked_at,updated_at)
      VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)''',
      (p['model_key'], p['name'], p['category'], p['price_jpy'], p['price_note'], p['specs'],
       p['release_info'], p['source_url'], seed['images'].get(p['model_key'], ''),
       w.get('status') or 'none', w.get('memo') or '', w.get('article_url') or '',
       p['sort_order'], today, today))
db.commit()
n = db.execute('select count(*) from products').fetchone()[0]
print(f'site.sqlite built: {n} products')
