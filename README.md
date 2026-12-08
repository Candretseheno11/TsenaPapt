# TsenaPapt

Application web de papeterie construite avec PHP, FlightPHP et SQLite.

## Prérequis

- PHP 7.4 ou plus récent
- Composer
- Extensions PHP `pdo_sqlite` et `mbstring`

Vérifier la version et les extensions :

```bash
php -v
php -m
```

## Installation et lancement

Depuis la racine du projet :

```bash
composer install
```

Si `data/papeterie.sqlite` n’existe pas encore, initialisez la base avant de démarrer le serveur :

```bash
php db/init.php
```

Cette commande applique le schéma et charge les comptes et données de démonstration. Elle refuse de remplacer une base déjà existante ; si le fichier existe, conservez-le et passez directement à `composer start`.

Lancez ensuite le serveur :

```bash
composer start
```

Ouvrir ensuite [http://localhost:8000](http://localhost:8000).

> **Attention :** `php db/init.php --fresh` supprime la base existante avant de la recréer. Sauvegardez `data/papeterie.sqlite` avant de l’utiliser ; les données enregistrées seront perdues.

Le serveur de développement peut aussi être lancé directement avec :

```bash
php -S localhost:8000 -t public
```

## Comptes de démonstration

| Rôle | Adresse de connexion | Mot de passe |
|---|---|---|
| Administrateur | `admin@papeterie.test` | `Admin#2026` |
| Gestionnaire | `gestionnaire@papeterie.test` | `Gestion#2026` |
| Client (`utilisateur`) | Adresse e-mail de sa fiche client | `Employe#2026` |

Un compte `utilisateur` est créé pour chaque client actif du seed. Si la fiche n’a pas d’adresse e-mail, l’identifiant est `client-{id}@papeterie.test` ; les deux exemples du seed sont `client-7@papeterie.test` et `client-13@papeterie.test`.

Ces identifiants valent pour une base nouvellement créée avec le seed. Lors de sa création, `php db/init.php` affiche les adresses et mots de passe de tous les comptes seedés. Les mots de passe sont réservés au développement et ne doivent pas être conservés en production.

## Rôles principaux

- **Utilisateur / client** : consulter les produits, créer une commande pour sa propre fiche et consulter uniquement ses commandes.
- **Gestionnaire** : consulter toutes les commandes, en créer pour le client choisi, gérer les produits et créer des comptes utilisateur.
- **Administrateur** : accès complet, dont la gestion des clients et des comptes.

Les listes de produits et de commandes sont paginées par cinq éléments. Les gestionnaires et administrateurs peuvent valider ou refuser une commande en attente ; un refus restitue au stock les produits réservés par cette commande.

## Initialisation manuelle de la base

`db/init.php` est la méthode recommandée : il exécute `db/schema.sql`, puis `db/seed.sql`, et remplace les marqueurs de mot de passe par des empreintes sécurisées. Exécuter uniquement `seed.sql` avec `sqlite3` ne génère pas les mots de passe utilisables.

La configuration SQLite de l’application se trouve dans `app/config/config.php`.
