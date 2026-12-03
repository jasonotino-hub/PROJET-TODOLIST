# ToDo List (PHP 8.2+ & MySQL / PDO)

Application web de gestion de listes et de tâches personnelles développée en PHP natif (sans framework) et MySQL avec PDO.

## Fonctionnalités

- **Comptes utilisateurs** : inscription avec validation et hachage du mot de passe (`password_hash`), connexion avec renouvellement d'identifiant de session (`session_regenerate_id`), déconnexion en `POST` et messages flash.
- **Gestion des listes** : consultation (`mes-listes.php`, `liste.php`), création (`liste-creer.php`), renommage (`liste-renommer.php`) et suppression (`liste-supprimer.php`) avec suppression en cascade des tâches (`ON DELETE CASCADE`).
- **Gestion des tâches** : ajout (`tache-ajouter.php`) avec validation côté serveur et conservation des saisies en cas d'erreur, changement de statut (`tache-statut.php`) et suppression (`tache-supprimer.php`).
- **Filtrage, recherche et tri** : filtrage par statut et priorité, recherche par mot-clé et tri (`date_creation`, `titre`, `echeance`) conservés dans l'URL (`GET`).
- **Tableau de bord (`index.php`)** : indicateurs calculés en SQL (nombre de listes, tâches au total, répartition par statut et par priorité) et affichage des 5 prochaines tâches non terminées ayant une échéance.

## Architecture du projet

- `config/bdd.php` : connexion MySQL via `PDO` et journalisation des erreurs.
- `config/init.php` : initialisation de l'application, configuration des erreurs et démarrage de session.
- `inc/entete.php`, `inc/pied.php`, `inc/404.php` : gabarits communs et page d'erreur `404`.
- `inc/fonctions.php` : fonctions utilitaires (session, messages flash, échappement XSS `e()`, libellés, filtrage et tri).
- `inc/requetes.php` : requêtes SQL préparées (`PDO`).
- `sql/todolist.sql` : script de création de la base de données, des tables et des données de test.
- `css/style.css` : feuille de styles de l'application.

## Installation en local

1. Cloner le dépôt :
   ```bash
   git clone [https://github.com/jasonotino-hub/PROJET-TODOLIST.git](https://github.com/jasonotino-hub/PROJET-TODOLIST.git)