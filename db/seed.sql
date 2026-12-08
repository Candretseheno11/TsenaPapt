-- =====================================================================
-- Papeterie : jeu de données de démonstration (à exécuter APRÈS schema.sql)
-- Les mots de passe sont posés par db/init.php (marqueur __A_REMPLACER__).
-- Avec le CLI sqlite3 seul, les comptes existent mais ne peuvent pas se connecter.
-- Montants : entiers, devise définie dans app/bootstrap.php (CURRENCY).
-- =====================================================================
PRAGMA foreign_keys = ON;

INSERT INTO users (id, name, email, password_hash, role) VALUES
 (1, 'Administrateur Démo', 'admin@papeterie.test',        '__A_REMPLACER__', 'administrateur'),
 (2, 'Gestionnaire Démo',   'gestionnaire@papeterie.test', '__A_REMPLACER__', 'gestionnaire'),
 (3, 'Employé Démo 1',      'employe1@papeterie.test',     '__A_REMPLACER__', 'utilisateur'),
 (4, 'Employé Démo 2',      'employe2@papeterie.test',     '__A_REMPLACER__', 'utilisateur');

INSERT INTO categories (id, name, description) VALUES
 (1, 'Écriture',                  'Stylos, crayons, surligneurs, marqueurs'),
 (2, 'Papier et cahiers',         'Ramettes, cahiers, blocs-notes'),
 (3, 'Classement et archivage',   'Chemises, classeurs, boîtes d''archives'),
 (4, 'Petit matériel de bureau',  'Agrafeuses, ruban adhésif, ciseaux'),
 (5, 'Fournitures scolaires',     'Trousses, règles, calculatrices'),
 (6, 'Arts et dessin',            'Crayons de couleur, blocs à dessin'),
 (7, 'Consommables informatique', 'Cartouches, clés USB');

INSERT INTO products (category_id, sku, name, unit_price, stock_qty, min_stock) VALUES
 (1, 'ECR-001', 'Stylo à bille bleu',                         500, 240, 50),
 (1, 'ECR-002', 'Stylo à bille noir',                         500, 200, 50),
 (1, 'ECR-003', 'Crayon HB',                                  300, 180, 40),
 (1, 'ECR-004', 'Surligneur jaune',                          1500,  60, 15),
 (1, 'ECR-005', 'Marqueur tableau blanc noir',               2500,  35, 10),
 (2, 'PAP-001', 'Ramette papier A4 80 g (500 feuilles)',    16000,  45, 10),
 (2, 'PAP-002', 'Cahier 96 pages grands carreaux',           2500, 120, 30),
 (2, 'PAP-003', 'Cahier 192 pages',                          4500,  70, 20),
 (2, 'PAP-004', 'Bloc-notes A5',                             3000,  40, 10),
 (2, 'PAP-005', 'Papier calque A4 (pochette)',               7000,   8, 10),
 (3, 'CLA-001', 'Chemises cartonnées (lot de 10)',           4000,  55, 15),
 (3, 'CLA-002', 'Classeur à levier A4',                      7500,  28,  8),
 (3, 'CLA-003', 'Pochettes plastiques perforées (lot de 100)', 12000, 14, 5),
 (3, 'CLA-004', 'Boîte d''archives',                         6500,   4,  6),
 (4, 'BUR-001', 'Agrafeuse de bureau',                       9000,  18,  5),
 (4, 'BUR-002', 'Agrafes 24/6 (boîte)',                      1800,  50, 15),
 (4, 'BUR-003', 'Ruban adhésif transparent',                 1200,  90, 20),
 (4, 'BUR-004', 'Ciseaux de bureau',                         3500,  25,  8),
 (5, 'SCO-001', 'Trousse scolaire',                          6000,  22,  8),
 (5, 'SCO-002', 'Règle plate 30 cm',                         1000,  75, 20),
 (5, 'SCO-003', 'Calculatrice scientifique',                45000,   6,  4),
 (6, 'ART-001', 'Boîte de 12 crayons de couleur',            8000,  30, 10),
 (6, 'ART-002', 'Bloc à dessin A3',                          9500,  12,  6),
 (7, 'INF-001', 'Cartouche d''encre noire',                 55000,   5,  5),
 (7, 'INF-002', 'Clé USB 32 Go',                            25000,   3,  5);

-- Un produit inactif et un produit dans la corbeille (pour tester filtres et corbeille)
INSERT INTO products (category_id, sku, name, unit_price, stock_qty, min_stock, is_active)
VALUES (2, 'PAP-006', 'Cahier 48 pages (fin de série)', 1500, 0, 0, 0);
INSERT INTO products (category_id, sku, name, unit_price, stock_qty, min_stock, deleted_at)
VALUES (1, 'ECR-006', 'Gomme blanche (ancien modèle)', 400, 0, 0, '2026-11-20 09:00:00');

INSERT INTO customers (id, name, type, email, phone, address, created_by) VALUES
 (1,  'École Les Lauriers',        'ecole',       'direction@leslauriers.example.com',  '034 00 100 01', 'Rue des Écoles, secteur nord', 2),
 (2,  'Collège Saint-Michel',      'ecole',       'intendance@saintmichel.example.com', '034 00 100 02', 'Avenue principale', 2),
 (3,  'Cabinet Rakoto & Associés', 'entreprise',  'contact@rakoto-associes.example.com','034 00 100 03', 'Immeuble Les Palmiers, 2e étage', 3),
 (4,  'Hanitra Rasoamanana',       'particulier', 'hanitra.r@example.com',              '034 00 100 04', NULL, 3),
 (5,  'Boutique Mada Print',       'entreprise',  'commandes@madaprint.example.com',    '034 00 100 05', 'Zone commerciale, boutique 7', 3),
 (6,  'Association Tanjona',       'association', 'tanjona@example.com',                '034 00 100 06', 'Maison des associations', 4),
 (7,  'Jean Randria',              'particulier', NULL,                                 '034 00 100 07', NULL, 4),
 (8,  'Pharmacie Soa',             'entreprise',  'pharmacie.soa@example.com',          '034 00 100 08', 'Place du marché', 3),
 (9,  'Lycée Les Cigales',         'ecole',       'economat@lescigales.example.com',    '034 00 100 09', 'Boulevard de l''Université', 2),
 (10, 'Miora Andriamihaja',        'particulier', 'miora.a@example.com',                '034 00 100 10', NULL, 4),
 (11, 'Imprimerie Vola',           'entreprise',  'achats@vola.example.com',            '034 00 100 11', 'Zone industrielle', 3),
 (12, 'ONG Fanilo',                'association', 'contact@fanilo.example.org',         '034 00 100 12', 'Résidence Les Jacarandas', 2),
 (13, 'Tiana Rakotomalala',        'particulier', NULL,                                 '034 00 100 13', NULL, 4),
 (14, 'Cabinet Dentaire Ravo',     'entreprise',  'accueil@dentaire-ravo.example.com',  '034 00 100 14', 'Centre-ville', 3);

-- Client dans la corbeille, sans commande (peut être purgé définitivement)
INSERT INTO customers (id, name, type, created_by, deleted_at)
VALUES (15, 'Boutique Akory (fermée)', 'entreprise', 2, '2026-11-20 08:30:00');

INSERT INTO orders (id, reference, customer_id, user_id, status, order_date, note, deleted_at) VALUES
 (1,  'CMD-2026-0001',  1, 3, 'livree',     '2026-09-03', 'Rentrée : lot cahiers et crayons', NULL),
 (2,  'CMD-2026-0002',  2, 4, 'livree',     '2026-09-10', NULL, NULL),
 (3,  'CMD-2026-0003',  4, 4, 'livree',     '2026-09-17', NULL, NULL),
 (4,  'CMD-2026-0004',  3, 3, 'livree',     '2026-09-24', 'Fournitures de bureau du trimestre', NULL),
 (5,  'CMD-2026-0005',  5, 3, 'livree',     '2026-10-02', NULL, NULL),
 (6,  'CMD-2026-0006',  1, 4, 'livree',     '2026-10-08', NULL, NULL),
 (7,  'CMD-2026-0007',  7, 4, 'livree',     '2026-10-14', NULL, NULL),
 (8,  'CMD-2026-0008',  8, 3, 'payee',      '2026-10-21', NULL, NULL),
 (9,  'CMD-2026-0009',  9, 3, 'livree',     '2026-10-27', 'Grosse commande de rentrée de période', NULL),
 (10, 'CMD-2026-0010',  6, 4, 'livree',     '2026-11-03', NULL, NULL),
 (11, 'CMD-2026-0011',  2, 3, 'livree',     '2026-11-09', NULL, NULL),
 (12, 'CMD-2026-0012', 10, 4, 'payee',      '2026-11-14', NULL, NULL),
 (13, 'CMD-2026-0013', 11, 3, 'livree',     '2026-11-19', NULL, NULL),
 (14, 'CMD-2026-0014',  3, 4, 'annulee',    '2026-11-25', 'Annulée à la demande du client', NULL),
 (15, 'CMD-2026-0015', 12, 3, 'payee',      '2026-11-28', NULL, NULL),
 (16, 'CMD-2026-0016',  1, 3, 'en_attente', '2026-12-02', NULL, NULL),
 (17, 'CMD-2026-0017',  4, 4, 'en_attente', '2026-12-04', NULL, NULL),
 (18, 'CMD-2026-0018',  9, 3, 'en_attente', '2026-12-05', NULL, NULL),
 (19, 'CMD-2026-0019', 13, 4, 'annulee',    '2026-12-01', 'Saisie en double', '2026-12-03 10:15:00');

-- Dates de création réalistes (sinon : date du jour de l'initialisation)
UPDATE orders SET created_at = order_date || ' 10:00:00', updated_at = order_date || ' 10:00:00';

-- Lignes de commande : le prix est figé à partir du catalogue
WITH l(order_id, sku, qty) AS (VALUES
 (1,'PAP-002',60),(1,'ECR-001',40),(1,'ECR-003',40),(1,'SCO-002',30),
 (2,'PAP-002',80),(2,'PAP-003',20),(2,'ART-001',15),
 (3,'PAP-001',2),(3,'ECR-002',5),
 (4,'PAP-001',10),(4,'CLA-001',6),(4,'CLA-002',4),(4,'BUR-002',3),
 (5,'INF-001',1),(5,'PAP-001',5),(5,'BUR-003',6),
 (6,'SCO-001',25),(6,'SCO-002',25),(6,'ECR-003',50),
 (7,'PAP-004',3),(7,'ECR-001',4),
 (8,'PAP-001',3),(8,'ECR-005',4),(8,'BUR-004',2),
 (9,'PAP-002',100),(9,'ECR-001',60),(9,'ECR-003',60),(9,'ART-002',10),
 (10,'PAP-001',4),(10,'CLA-001',10),(10,'CLA-003',2),
 (11,'PAP-003',30),(11,'SCO-003',2),
 (12,'ART-001',3),(12,'ART-002',2),
 (13,'PAP-001',12),(13,'INF-001',2),(13,'INF-002',3),
 (14,'PAP-001',20),
 (15,'PAP-002',40),(15,'ECR-004',10),(15,'BUR-001',2),
 (16,'PAP-002',50),(16,'SCO-002',20),(16,'ECR-001',30),
 (17,'PAP-004',2),(17,'ECR-002',6),(17,'PAP-005',1),
 (18,'PAP-001',6),(18,'CLA-004',4),
 (19,'PAP-004',1)
)
INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
SELECT l.order_id, p.id, l.qty, p.unit_price
FROM l JOIN products p ON p.sku = l.sku;

INSERT INTO audit_logs (user_id, action, entity, entity_id, details, ip, created_at) VALUES
 (2, 'LOGIN',  NULL,       NULL, NULL,                                  '127.0.0.1', '2026-12-01 08:02:11'),
 (4, 'CREATE', 'order',    19,   '{"reference":"CMD-2026-0019"}',       '127.0.0.1', '2026-12-01 14:20:40'),
 (2, 'DELETE', 'order',    19,   '{"motif":"saisie en double"}',        '127.0.0.1', '2026-12-03 10:15:00'),
 (2, 'DELETE', 'customer', 15,   '{"name":"Boutique Akory (fermée)"}',  '127.0.0.1', '2026-11-20 08:30:00');


UPDATE users SET password_hash = '$2y$10$dpQGhwM8wWtqh8ROaeCQBeA.pKIrxd/JWl70DYNhQ0yjPv3JFcLh.' WHERE email = 'admin@papeterie.test';
UPDATE users SET password_hash = '$2y$10$fTJUD8rayUZi8.Q53rAiheBIxNA3QJdLHn6HB7CPdd36OWC1y8Qye' WHERE email = 'gestionnaire@papeterie.test';
UPDATE users SET password_hash = '$2y$10$4dgfIzCw3M9DXtWyEJofM.JyUUI.wFusEzA7z6Oj6j3cXhCxZBU9K' WHERE email = 'employe1@papeterie.test';
UPDATE users SET password_hash = '$2y$10$I1L86bf1JYbEV4MGu8RVHepfYwFeyar0Zt35Payn2xJPgAqiHBSNe' WHERE email = 'employe2@papeterie.test';


-- admin@papeterie.test	Admin#2026
-- gestionnaire@papeterie.test	Gestion#2026
-- employe1@papeterie.test	Employe#2026
-- employe2@papeterie.test	Employe#2026