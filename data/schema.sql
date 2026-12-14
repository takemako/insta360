CREATE TABLE IF NOT EXISTS products (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  model_key TEXT NOT NULL UNIQUE,
  name TEXT NOT NULL,
  category TEXT NOT NULL,
  price_jpy INTEGER,
  price_note TEXT NOT NULL DEFAULT '',
  specs TEXT NOT NULL DEFAULT '',
  release_info TEXT NOT NULL DEFAULT '',
  source_url TEXT NOT NULL DEFAULT '',
  image_path TEXT NOT NULL DEFAULT '',
  status TEXT NOT NULL DEFAULT 'none',          -- owned / reviewed / considering / none
  memo TEXT NOT NULL DEFAULT '',                -- public usage memo (his own words)
  review_url TEXT NOT NULL DEFAULT '',          -- review article URL (e.g. pcefan.com)
  link_official TEXT NOT NULL DEFAULT '',
  link_amazon TEXT NOT NULL DEFAULT '',
  link_rakuten TEXT NOT NULL DEFAULT '',
  link_a8 TEXT NOT NULL DEFAULT '',
  links_checked_at TEXT NOT NULL DEFAULT '',    -- YYYY-MM-DD
  price_checked_at TEXT NOT NULL DEFAULT '',    -- YYYY-MM-DD
  sort_order INTEGER NOT NULL DEFAULT 0,
  updated_at TEXT NOT NULL DEFAULT ''
);
CREATE INDEX IF NOT EXISTS idx_products_category ON products(category);
CREATE INDEX IF NOT EXISTS idx_products_status ON products(status);

CREATE TABLE IF NOT EXISTS inquiries (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  email TEXT NOT NULL,
  subject TEXT NOT NULL DEFAULT '',
  message TEXT NOT NULL,
  created_at TEXT NOT NULL
);
