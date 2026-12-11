# Mise à jour Étapes 3 & 4

Date: 11/12/2026 (réalisé dans le code)

## Étape 3 — Journal des actions sensibles

### Déjà présent avant
- Table `audit_logs` dans `db/schema.sql`.
- `app/models/AuditLogModel.php` avec `log()` (ne fait pas échouer l'action).
- Journalisation partielle: création commande/client, suppressions logiques/définitives produits/commandes.

### Ajouté
- **`AuditLogModel` enrichi** (`app/models/AuditLogModel.php`)
  - Constante `ACTIONS` (labels).
  - `search($filters, $page, $perPage)` avec filtres par action, utilisateur (nom/email), date début/fin, pagination.
  - Détails stockés en JSON; aucun mot de passe/jeton n'est écrit (seuls identifiants métier/états sont loggés).

- **Connexions échouées/succès/déconnexions** (`app/controllers/AuthController.php`)
  - `LOGIN_FAILED` lors d'une authentification invalide (email saisi en détail, pas de mot de passe).
  - `LOGIN` après authentification réussie.
  - `LOGOUT` lors de la déconnexion.

- **Suppressions journalisées** (existant confirmé/complété)
  - Produits: `DELETE` (logique) et `PURGE` (définitif) avec sku/nom (`ProductController`).
  - Commandes: `DELETE` / `PURGE` avec référence (`OrderController`, existant).

- **Changements de rôle journalisés**
  - `AuthModel::updateUserRole()` + `AuthModel::listUsers()`.
  - Écran admin `/admin/utilisateurs` + action POST `/admin/utilisateurs/@id/role` (`AdminController`).
  - Journalise `ROLE_CHANGE` avec email, ancien/nouveau rôle.
  - Protection: admin ne peut pas changer son propre rôle; CSRF vérifié.

- **Écran admin `/admin/journal`** (réservé admin)
  - Route `GET /admin/journal` (`routes.php`).
  - `AdminController::auditLogs()`.
  - Vue `app/views/admin/audit.php` : liste paginée, filtres action/utilisateur/date, affichage date/utilisateur/action/entité/détails/IP.
  - Lien "Journal" ajouté au menu admin (`app/views/admin/_header.php`, `app/views/layout.php`).

- **Autres actions sensibles journalisées (bonus utile)**
  - `CREATE user` (création de compte), `UPDATE user` (profil/mot de passe/réinitialisation).

## Étape 4 — Historique des changements de statut des commandes

### Ajouté
- **Table d'historique** `order_status_history` (migration: `db/update_etape3_4.sql`)
  - Colonnes: commande, ancien statut, nouveau statut, utilisateur, date, note.
  - Index par commande/date et par utilisateur.
  - Backfill: insère le statut initial des commandes existantes (idempotent).

- **Transitions autorisées côté serveur** (`app/models/OrderModel.php`)
  - `STATUS_TRANSITIONS` + `canTransition()`.
  - `changeStatus()` transactionnel: verrouille la commande, vérifie transition autorisée, met à jour `orders.status`, insère une ligne d'historique. Refuse les transitions invalides.
  - `approve()` utilise `changeStatus()`.

- **Enregistrement automatique à chaque changement de statut**
  - Création commande: historique initial `NULL -> en_attente` inséré dans la transaction de création (`OrderModel::create`).
  - Validation commande: `en_attente -> payee` enregistré atomiquement + audit `STATUS_CHANGE`.

- **Affichage chronologique dans le détail commande** (`OrderController::show`, `views/orders/show.php`)
  - Récupère `OrderModel::statusHistory()`.
  - Affiche tableau chronologique (date, ancien statut, nouveau statut, utilisateur, note) + transitions autorisées depuis le statut courant.

## Fichiers modifiés / ajoutés
- Modifiés: `app/models/AuditLogModel.php`, `app/models/OrderModel.php`, `app/models/AuthModel.php`, `app/controllers/AuthController.php`, `app/controllers/OrderController.php`, `app/controllers/AdminController.php`, `app/controllers/ProductController.php`, `app/controllers/UserController.php`, `app/config/routes.php`, `app/views/orders/show.php`, `app/views/layout.php`, `app/views/admin/_header.php`.
- Ajoutés: `app/views/admin/audit.php`, `app/views/admin/users.php`, `db/update_etape3_4.sql`, `UPDATE_ETAPE3_4.md`.

## Commande de migration (base existante)
```bash
sqlite3 data/papeterie.sqlite < db/update_etape3_4.sql
```

## Vérification effectuée
- `php -l` sur tous les fichiers PHP modifiés/ajoutés: OK.

## Notes
- Aucune donnée sensible (mot de passe, jeton, hash, cookie) n'est enregistrée dans `audit_logs.details`.
- La suppression définitive de commandes/produits reste contrainte par les FK DB; les erreurs sont gérées.
- `data/papeterie.sqlite` a été modifié localement pendant les tests/manips; ne pas committer la DB.
