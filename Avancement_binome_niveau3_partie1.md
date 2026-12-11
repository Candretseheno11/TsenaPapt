# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Candretseheno11 |
| ETU 1 (numéro étudiant du membre 1) | ETU004151 |
| Membre 2 (nom, prénom) | Raptors3712 |
| ETU 2 (numéro étudiant du membre 2) | ETU004331 |
| Contexte choisi (gargote, papeterie, autre) | papeterie |
| Nom du projet | TsenaPapt |
| Adresse du dépôt Git | https://github.com/Candretseheno11/TsenaPapt.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié |`Terminé`  | 11/12/2026 |
| 2 | Vérification de l'adresse e-mail | `Bloque` | 11/12/2026 |
| 3 | Journal des actions sensibles | `Terminé`  | 11/12/2026 |
| 4 | Historique des changements de statut des commandes | `Terminé` | 11/12/2026 |
| 5 | Tests de sécurité de la partie 1 | À faire | 11/12/2026 |
| 6 | Jalon de la partie 1 | À faire | 11/12/2026 |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11/12/2026 | ETU004331  |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 11/12/2026 | ETU004331 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 11/12/2026 | ETU004331 |
| Page de saisie du nouveau mot de passe | [x] | 11/12/2026 | ETU004331 |
| Jeton à usage unique, invalidé après emploi | [ ] | 11/12/2026 | ETU004331 |
| Message identique que le compte existe ou non | [x] | 11/12/2026 | ETU004331 |
| Limite du nombre de demandes par adresse ou par période | [x] | 11/12/2026 | ETU004331 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix :  1 heure. Ce délai est suffisamment long pour l’utilisateur tout en limitant les risques d’utilisation abusive.
- Jeton stocké en clair ou haché, avec l`a raison : haché. Cela empêche une personne accédant à la base de lire directement les jetons envoyés.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : simulé dans mail.log. Le lien est affichable depuis « Voir mon e-mail ».

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

> Le jeton doit expirer pour empecher une nouvelle tentative de modification avec le meme jeton.
> Usage nique pour une sécurité renforcer.
> 

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 11/12/26 | ETU004331 |
| Lien de vérification envoyé à l'inscription | [x] | 11/12/26 | ETU004331 |
| Renvoi possible du lien | [x] | 11/12/26 | ETU004331 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11/12/26 | ETU004331 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11/12/26 | ETU004331 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11/12/26 | ETU004331 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

> L’accès au compte est bloqué tant que l’adresse e-mail n’est pas vérifiée. Cela évite qu’un utilisateur accède aux fonctions du site avec une adresse qu’il ne contrôle pas. Les pages publiques restent accessibles, et l’utilisateur peut demander un nouveau lien de vérification.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 11/12/2026 | ETU004151 |
| Connexions échouées enregistrées | [x] | 11/12/2026 | ETU004151  |
| Suppressions (logiques et définitives) enregistrées | [x] | 11/12/2026 | ETU004151  |
| Changements de rôle enregistrés | [x] | 11/12/2026 | ETU004151  |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11/12/2026 | ETU004151  |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11/12/2026 | ETU004151  |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11/12/2026 | ETU004151  |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| LOGIN_FAILED | Détecter tentatives d’accès invalides / brute force (email tenté, sans mot de passe). |
| LOGIN |  Tracer les connexions réussies à un compte.|
| LOGOUT| Tracer la fin de session volontaire. |
| CREATE (user/order/product/customer) |  Tracer la création d’entités sensibles/métier. |
| UPDATE (user profil/mot de passe/reset) |  Tracer les modifications de compte sans stocker de secret. |
| DELETE (order/product)  | Tracer les suppressions logiques (corbeille). |
|PURGE (order/product) | Tracer les suppressions définitives irréversibles.|
| ROLE_CHANGE | Tracer les changements de privilèges (sécurité).|
|STATUS_CHANGE (order) | Tracer les changements d’état métier des commandes.|

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 11/12/2026 | ETU004151 |
| Enregistrement automatique à chaque changement de statut | [x] | 11/12/2026 | ETU004151 |
| Affichage chronologique dans le détail d'une commande | [x] | 11/12/2026 | ETU004151 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 11/12/2026 | ETU004151 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| … | … | … |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | … |
| Jeton de réinitialisation déjà utilisé | Refusé | … |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | … |
| Plusieurs demandes rapprochées | Limite appliquée | … |
| Accès au journal avec un compte non administrateur | Refus (403) | … |
| Changement de statut non autorisé par un utilisateur | Refus | … |

**Autres tests réalisés :** …

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/26 | … | … | … | … |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| ETU004331 | Mot de Passe oublie  |
| ETU004151 | Audit |

---

## Bilan de la partie 1

**Points réussis :** 3

**Difficultés principales :** Etapes 5

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** 

**Points à reprendre avec l'enseignant :** …
