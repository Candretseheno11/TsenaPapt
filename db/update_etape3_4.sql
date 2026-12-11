-- Mise à jour Étapes 3 et 4 (à exécuter sur une base existante)
-- Usage: sqlite3 data/papeterie.sqlite < db/update_etape3_4.sql
PRAGMA foreign_keys = ON;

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
