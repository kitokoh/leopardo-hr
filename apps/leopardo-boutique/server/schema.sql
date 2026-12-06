-- Leopardo Boutique — schéma SQLite (B2C).
-- Une boutique = un tenant. Toutes les tables métier portent shop_id.

CREATE TABLE IF NOT EXISTS shops (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  name          TEXT    NOT NULL,
  slug          TEXT    NOT NULL UNIQUE,
  currency      TEXT    NOT NULL DEFAULT 'EUR',
  vat_rate      REAL    NOT NULL DEFAULT 20,
  free_shipping_threshold REAL NOT NULL DEFAULT 50,
  shipping_fee  REAL    NOT NULL DEFAULT 4.9,
  loyalty_rate  REAL    NOT NULL DEFAULT 10,   -- 1 point par X € dépensés
  email         TEXT,
  phone         TEXT,
  address       TEXT,
  created_at    TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS users (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  shop_id       INTEGER NOT NULL REFERENCES shops(id) ON DELETE CASCADE,
  email         TEXT    NOT NULL,
  password_hash TEXT    NOT NULL,
  full_name     TEXT    NOT NULL,
  role          TEXT    NOT NULL CHECK (role IN ('owner','staff','customer')),
  customer_id   INTEGER REFERENCES customers(id) ON DELETE SET NULL,
  status        TEXT    NOT NULL DEFAULT 'active' CHECK (status IN ('active','disabled')),
  created_at    TEXT    NOT NULL DEFAULT (datetime('now')),
  UNIQUE (shop_id, email)
);

CREATE TABLE IF NOT EXISTS categories (
  id       INTEGER PRIMARY KEY AUTOINCREMENT,
  shop_id  INTEGER NOT NULL REFERENCES shops(id) ON DELETE CASCADE,
  name     TEXT    NOT NULL,
  slug     TEXT    NOT NULL,
  UNIQUE (shop_id, slug)
);

CREATE TABLE IF NOT EXISTS products (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  shop_id     INTEGER NOT NULL REFERENCES shops(id) ON DELETE CASCADE,
  category_id INTEGER REFERENCES categories(id) ON DELETE SET NULL,
  sku         TEXT    NOT NULL,
  name        TEXT    NOT NULL,
  description TEXT,
  price_ht    REAL    NOT NULL DEFAULT 0,
  vat_rate    REAL    NOT NULL DEFAULT 20,
  stock       INTEGER NOT NULL DEFAULT 0,
  low_stock   INTEGER NOT NULL DEFAULT 5,
  status      TEXT    NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','published')),
  image_url   TEXT,
  created_at  TEXT    NOT NULL DEFAULT (datetime('now')),
  UNIQUE (shop_id, sku)
);

CREATE TABLE IF NOT EXISTS customers (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  shop_id       INTEGER NOT NULL REFERENCES shops(id) ON DELETE CASCADE,
  name          TEXT    NOT NULL,
  email         TEXT    NOT NULL,
  phone         TEXT,
  address       TEXT,
  marketing_ok  INTEGER NOT NULL DEFAULT 0,
  loyalty_points INTEGER NOT NULL DEFAULT 0,
  created_at    TEXT    NOT NULL DEFAULT (datetime('now')),
  UNIQUE (shop_id, email)
);

CREATE TABLE IF NOT EXISTS promotions (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  shop_id     INTEGER NOT NULL REFERENCES shops(id) ON DELETE CASCADE,
  code        TEXT    NOT NULL,
  kind        TEXT    NOT NULL CHECK (kind IN ('percent','amount')),
  value       REAL    NOT NULL,
  min_total   REAL    NOT NULL DEFAULT 0,
  starts_at   TEXT,
  ends_at     TEXT,
  max_uses    INTEGER,
  used_count  INTEGER NOT NULL DEFAULT 0,
  active      INTEGER NOT NULL DEFAULT 1,
  UNIQUE (shop_id, code)
);

CREATE TABLE IF NOT EXISTS orders (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  shop_id        INTEGER NOT NULL REFERENCES shops(id) ON DELETE CASCADE,
  number         TEXT    NOT NULL,
  customer_id    INTEGER REFERENCES customers(id) ON DELETE SET NULL,
  customer_name  TEXT    NOT NULL,
  customer_email TEXT    NOT NULL,
  customer_phone TEXT,
  fulfillment    TEXT    NOT NULL DEFAULT 'pickup' CHECK (fulfillment IN ('pickup','delivery')),
  address        TEXT,
  promo_code     TEXT,
  subtotal       REAL    NOT NULL DEFAULT 0,
  discount       REAL    NOT NULL DEFAULT 0,
  vat_total      REAL    NOT NULL DEFAULT 0,
  shipping       REAL    NOT NULL DEFAULT 0,
  total          REAL    NOT NULL DEFAULT 0,
  status         TEXT    NOT NULL DEFAULT 'pending'
                 CHECK (status IN ('pending','paid','preparing','ready','shipped','completed','cancelled')),
  note           TEXT,
  created_at     TEXT    NOT NULL DEFAULT (datetime('now')),
  updated_at     TEXT    NOT NULL DEFAULT (datetime('now')),
  UNIQUE (shop_id, number)
);

CREATE TABLE IF NOT EXISTS order_items (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  order_id    INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
  product_id  INTEGER REFERENCES products(id) ON DELETE SET NULL,
  sku         TEXT    NOT NULL,
  name        TEXT    NOT NULL,
  unit_price  REAL    NOT NULL,
  vat_rate    REAL    NOT NULL,
  quantity    INTEGER NOT NULL,
  line_total  REAL    NOT NULL
);

CREATE TABLE IF NOT EXISTS stock_moves (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  shop_id    INTEGER NOT NULL REFERENCES shops(id) ON DELETE CASCADE,
  product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
  kind       TEXT    NOT NULL CHECK (kind IN ('in','out','adjust')),
  quantity   INTEGER NOT NULL,
  reason     TEXT,
  user_id    INTEGER REFERENCES users(id) ON DELETE SET NULL,
  created_at TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS tickets (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  shop_id     INTEGER NOT NULL REFERENCES shops(id) ON DELETE CASCADE,
  customer_id INTEGER REFERENCES customers(id) ON DELETE SET NULL,
  order_id    INTEGER REFERENCES orders(id) ON DELETE SET NULL,
  subject     TEXT    NOT NULL,
  priority    TEXT    NOT NULL DEFAULT 'normal' CHECK (priority IN ('low','normal','high')),
  status      TEXT    NOT NULL DEFAULT 'open' CHECK (status IN ('open','pending','closed')),
  created_at  TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS ticket_messages (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  ticket_id  INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
  author     TEXT    NOT NULL,
  author_role TEXT   NOT NULL,
  body       TEXT    NOT NULL,
  created_at TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS activity (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  shop_id    INTEGER NOT NULL REFERENCES shops(id) ON DELETE CASCADE,
  user_id    INTEGER REFERENCES users(id) ON DELETE SET NULL,
  actor      TEXT    NOT NULL,
  action     TEXT    NOT NULL,
  detail     TEXT,
  created_at TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_products_shop   ON products(shop_id, status);
CREATE INDEX IF NOT EXISTS idx_orders_shop     ON orders(shop_id, status);
CREATE INDEX IF NOT EXISTS idx_orders_email    ON orders(shop_id, customer_email);
CREATE INDEX IF NOT EXISTS idx_customers_shop  ON customers(shop_id);
CREATE INDEX IF NOT EXISTS idx_tickets_shop    ON tickets(shop_id, status);
