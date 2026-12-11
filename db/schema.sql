-- =====================================================================
-- Papeterie : schéma SQLite (SQLite >= 3.31)
-- Création : php db/init.php   (ou : sqlite3 data/papeterie.sqlite < db/schema.sql)
-- ATTENTION : SQLite ignore les clés étrangères tant que
--   PRAGMA foreign_keys = ON;   n'est pas exécuté SUR CHAQUE CONNEXION.
-- Convention : dates en TEXT, format 'YYYY-MM-DD HH:MM:SS' (UTC) ;
--              montants en INTEGER (pas de décimales, pas d'erreurs d'arrondi).
-- =====================================================================
PRAGMA foreign_keys = ON;

-- ---------------------------------------------------------------------
-- USERS : comptes de l'application (le « Visiteur » n'est pas stocké)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id               INTEGER PRIMARY KEY AUTOINCREMENT,
  name             TEXT    NOT NULL CHECK (length(trim(name)) BETWEEN 2 AND 120),
  email            TEXT    NOT NULL UNIQUE COLLATE NOCASE CHECK (email LIKE '_%@_%._%'),
  password_hash    TEXT    NOT NULL,              -- password_hash() PHP, jamais de mot de passe en clair
  role             TEXT    NOT NULL DEFAULT 'utilisateur'
                   CHECK (role IN ('utilisateur','gestionnaire','administrateur')),
  customer_id      INTEGER REFERENCES customers(id) ON DELETE SET NULL, -- fiche client du compte utilisateur
  is_active        INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0,1)),
  failed_attempts  INTEGER NOT NULL DEFAULT 0 CHECK (failed_attempts >= 0),
  locked_until     TEXT,                          -- verrouillage temporaire après trop d'échecs
  last_login_at    TEXT,
  created_at       TEXT    NOT NULL DEFAULT (datetime('now')),
  updated_at       TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- Réinitialisation du mot de passe (niveau 3) : on stocke l'EMPREINTE du jeton, pas le jeton
CREATE TABLE password_resets (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  token_hash  TEXT    NOT NULL UNIQUE,
  expires_at  TEXT    NOT NULL,
  used_at     TEXT,
  created_at  TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- ---------------------------------------------------------------------
-- CUSTOMERS : clients (suppression logique via deleted_at)
-- ---------------------------------------------------------------------
CREATE TABLE customers (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  name        TEXT    NOT NULL CHECK (length(trim(name)) BETWEEN 2 AND 120),
  type        TEXT    NOT NULL DEFAULT 'particulier'
              CHECK (type IN ('particulier','ecole','entreprise','association')),
  email       TEXT    COLLATE NOCASE CHECK (email IS NULL OR email LIKE '_%@_%._%'),  -- '' doit devenir NULL
  phone       TEXT,
  address     TEXT,
  notes       TEXT,
  created_by  INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
  created_at  TEXT    NOT NULL DEFAULT (datetime('now')),
  updated_at  TEXT    NOT NULL DEFAULT (datetime('now')),
  deleted_at  TEXT                                  -- NULL = actif, sinon dans la corbeille
);
-- Un e-mail ne peut servir qu'à un client ACTIF
CREATE UNIQUE INDEX ux_customers_email_actifs
  ON customers(email) WHERE email IS NOT NULL AND deleted_at IS NULL;

-- ---------------------------------------------------------------------
-- CATEGORIES et PRODUCTS
-- ---------------------------------------------------------------------
CREATE TABLE categories (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  name         TEXT NOT NULL UNIQUE COLLATE NOCASE CHECK (length(trim(name)) BETWEEN 2 AND 80),
  description  TEXT,
  created_at   TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE products (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  category_id  INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
  sku          TEXT    NOT NULL UNIQUE COLLATE NOCASE CHECK (length(sku) BETWEEN 3 AND 30),
  name         TEXT    NOT NULL CHECK (length(trim(name)) BETWEEN 2 AND 120),
  description  TEXT,
  unit_price   INTEGER NOT NULL CHECK (unit_price >= 0),
  stock_qty    INTEGER NOT NULL DEFAULT 0 CHECK (stock_qty >= 0),   -- bloque le stock négatif
  min_stock    INTEGER NOT NULL DEFAULT 5 CHECK (min_stock >= 0),   -- seuil d'alerte
  is_active    INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0,1)),
  created_at   TEXT    NOT NULL DEFAULT (datetime('now')),
  updated_at   TEXT    NOT NULL DEFAULT (datetime('now')),
  deleted_at   TEXT
);
-- La suppression logique conserve les références de commande.
-- Une suppression définitive reste bloquée si order_lines référence le produit (RESTRICT).

-- ---------------------------------------------------------------------
-- ORDERS et ORDER_LINES
-- Le total d'une commande n'est PAS stocké : il se calcule (vue v_orders),
-- une seule source de vérité => listes et tableau de bord toujours cohérents.
-- ---------------------------------------------------------------------
CREATE TABLE orders (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  reference    TEXT    NOT NULL UNIQUE,                         -- ex. CMD-2026-0001
  customer_id  INTEGER NOT NULL REFERENCES customers(id) ON DELETE RESTRICT,
  user_id      INTEGER NOT NULL REFERENCES users(id)     ON DELETE RESTRICT,  -- compte qui a saisi
  status       TEXT    NOT NULL DEFAULT 'en_attente'
               CHECK (status IN ('en_attente','payee','livree','annulee')),
  order_date   TEXT    NOT NULL DEFAULT (date('now')),
  note         TEXT,
  created_at   TEXT    NOT NULL DEFAULT (datetime('now')),
  updated_at   TEXT    NOT NULL DEFAULT (datetime('now')),
  deleted_at   TEXT
);

CREATE TABLE order_lines (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  order_id    INTEGER NOT NULL REFERENCES orders(id)   ON DELETE CASCADE, -- supprimées avec une commande purgée
  product_id  INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
  quantity    INTEGER NOT NULL CHECK (quantity > 0),
  unit_price  INTEGER NOT NULL CHECK (unit_price >= 0),   -- prix figé au moment de la commande
  UNIQUE (order_id, product_id)
);

-- ---------------------------------------------------------------------
-- AUDIT_LOGS : journal des actions (niveau 3)
-- Actions suggérées : LOGIN, LOGIN_FAILED, LOGOUT, REGISTER, CREATE, UPDATE,
--   DELETE, RESTORE, PURGE, PASSWORD_CHANGE, PASSWORD_RESET, ROLE_CHANGE, FORBIDDEN
-- ---------------------------------------------------------------------
CREATE TABLE audit_logs (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id    INTEGER REFERENCES users(id) ON DELETE SET NULL,
  action     TEXT NOT NULL,
  entity     TEXT,                 -- 'customer', 'product', 'order', 'user'...
  entity_id  INTEGER,
  details    TEXT,                 -- JSON (valeurs avant/après, etc.)
  ip         TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- ---------------------------------------------------------------------
-- INDEX (tri, recherche, filtres, jointures)
-- ---------------------------------------------------------------------
CREATE INDEX ix_customers_name        ON customers(name);
CREATE INDEX ix_customers_type        ON customers(type);
CREATE INDEX ix_customers_deleted     ON customers(deleted_at);
CREATE INDEX ix_products_category     ON products(category_id);
CREATE INDEX ix_products_name         ON products(name);
CREATE INDEX ix_products_deleted      ON products(deleted_at);
CREATE INDEX ix_orders_customer       ON orders(customer_id);
CREATE INDEX ix_orders_user           ON orders(user_id);
CREATE UNIQUE INDEX ux_users_customer_account
  ON users(customer_id) WHERE customer_id IS NOT NULL;
CREATE INDEX ix_orders_status         ON orders(status);
CREATE INDEX ix_orders_date           ON orders(order_date);
CREATE INDEX ix_order_lines_order     ON order_lines(order_id);
CREATE INDEX ix_order_lines_product   ON order_lines(product_id);
CREATE INDEX ix_audit_created         ON audit_logs(created_at);
CREATE INDEX ix_audit_entity          ON audit_logs(entity, entity_id);
CREATE INDEX ix_audit_action          ON audit_logs(action);
CREATE INDEX ix_audit_user            ON audit_logs(user_id);
CREATE INDEX ix_pwreset_user          ON password_resets(user_id);

-- ---------------------------------------------------------------------
-- ORDER_STATUS_HISTORY : historique des changements de statut (niveau 3)
-- ---------------------------------------------------------------------
CREATE TABLE order_status_history (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  order_id       INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
  old_status     TEXT,
  new_status     TEXT NOT NULL CHECK (new_status IN ('en_attente','payee','livree','annulee')),
  changed_by     INTEGER REFERENCES users(id) ON DELETE SET NULL,
  changed_at     TEXT NOT NULL DEFAULT (datetime('now')),
  note           TEXT
);
CREATE INDEX ix_order_status_history_order ON order_status_history(order_id, changed_at, id);
CREATE INDEX ix_order_status_history_user  ON order_status_history(changed_by);

-- ---------------------------------------------------------------------
-- TRIGGERS : updated_at automatique (si le code ne le fixe pas lui-même)
-- ---------------------------------------------------------------------
CREATE TRIGGER trg_users_updated AFTER UPDATE ON users FOR EACH ROW
WHEN NEW.updated_at = OLD.updated_at
BEGIN UPDATE users SET updated_at = datetime('now') WHERE id = NEW.id; END;

CREATE TRIGGER trg_customers_updated AFTER UPDATE ON customers FOR EACH ROW
WHEN NEW.updated_at = OLD.updated_at
BEGIN UPDATE customers SET updated_at = datetime('now') WHERE id = NEW.id; END;

CREATE TRIGGER trg_products_updated AFTER UPDATE ON products FOR EACH ROW
WHEN NEW.updated_at = OLD.updated_at
BEGIN UPDATE products SET updated_at = datetime('now') WHERE id = NEW.id; END;

CREATE TRIGGER trg_orders_updated AFTER UPDATE ON orders FOR EACH ROW
WHEN NEW.updated_at = OLD.updated_at
BEGIN UPDATE orders SET updated_at = datetime('now') WHERE id = NEW.id; END;

-- ---------------------------------------------------------------------
-- VUES : une seule définition des totaux pour les listes ET le tableau de bord
-- (évite aussi le problème N+1 : tout vient d'une seule requête)
-- ---------------------------------------------------------------------
CREATE VIEW v_orders AS
SELECT o.id, o.reference, o.status, o.order_date, o.note, o.deleted_at,
       o.customer_id, c.name AS customer_name,
       o.user_id,     u.name AS user_name,
       COALESCE(t.total_amount, 0) AS total_amount,
       COALESCE(t.items_count, 0)  AS items_count
FROM orders o
JOIN customers c ON c.id = o.customer_id
JOIN users     u ON u.id = o.user_id
LEFT JOIN (
  SELECT order_id, SUM(quantity * unit_price) AS total_amount, SUM(quantity) AS items_count
  FROM order_lines GROUP BY order_id
) t ON t.order_id = o.id;

-- Chiffre d'affaires par mois (commandes non supprimées et non annulées)
CREATE VIEW v_monthly_revenue AS
SELECT strftime('%Y-%m', o.order_date) AS month,
       COUNT(DISTINCT o.id)            AS orders_count,
       SUM(l.quantity * l.unit_price)  AS revenue
FROM orders o
JOIN order_lines l ON l.order_id = o.id
WHERE o.deleted_at IS NULL AND o.status <> 'annulee'
GROUP BY strftime('%Y-%m', o.order_date);

-- Produits en alerte de stock
CREATE VIEW v_low_stock AS
SELECT p.id, p.sku, p.name, p.stock_qty, p.min_stock, c.name AS category_name
FROM products p JOIN categories c ON c.id = p.category_id
WHERE p.deleted_at IS NULL AND p.is_active = 1 AND p.stock_qty <= p.min_stock;


-- Étape 4 : historique des changements de statut des commandes

CREATE TABLE IF NOT EXISTS order_status_history (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  order_id       INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
  old_status     TEXT,
  new_status     TEXT NOT NULL CHECK (new_status IN ('en_attente','payee','livree','annulee')),
  changed_by     INTEGER REFERENCES users(id) ON DELETE SET NULL,
  changed_at     TEXT NOT NULL DEFAULT (datetime('now')),
  note           TEXT
);

CREATE INDEX IF NOT EXISTS ix_order_status_history_order ON order_status_history(order_id, changed_at, id);
CREATE INDEX IF NOT EXISTS ix_order_status_history_user  ON order_status_history(changed_by);

-- État initial pour les commandes existantes (sans doublon si relancé)
INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, changed_at, note)
SELECT o.id, NULL, o.status, o.user_id, o.created_at, 'Statut initial'
FROM orders o
WHERE NOT EXISTS (
  SELECT 1 FROM order_status_history h WHERE h.order_id = o.id
);

-- Index utile pour le journal admin (si absent)
CREATE INDEX IF NOT EXISTS ix_audit_action ON audit_logs(action);
CREATE INDEX IF NOT EXISTS ix_audit_user   ON audit_logs(user_id);
