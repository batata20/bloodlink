# BloodLink : module 2 « Centres et gouvernorats » (seul)

## Installation (XAMPP / WAMP)
1. Copier ce dossier dans `htdocs` (XAMPP) ou `www` (WAMP).
2. Démarrer Apache et MySQL, puis importer `database/module2.sql` dans phpMyAdmin.
   La base créée est `bloodlink_module2` : elle ne touche pas à la base `bloodlink` du projet.
3. Ouvrir http://localhost/BloodLink_module2/
4. Si MySQL n'est pas `root` sans mot de passe : copier `config.local.example.php` en `config.local.php` et l'adapter.

PHP 8.1 ou plus. Le site doit être ouvert en `http://` (modules JavaScript).

- Front Office : `Views/front/centres.php`, `besoins.php`, `couverture.php`
- Back Office : bouton « Back Office » de la barre de navigation

## Différences avec le projet complet
- **Aucune connexion** : `Controllers/AuthC.php` est une version simplifiée, réservée à la démonstration locale.
  Ne la copiez pas dans le projet complet.
- Pas de réservations, campagnes ni utilisateurs : les protections qui dépendent de ces tables
  (suppression et suspension) se vérifient dans la version intégrée.
- Menus réduits ; les boutons « Réserver » sont masqués ou remplacés par « Voir le centre ».

Explications : [docs/module2/RAPPORT_MODULE2.md](docs/module2/RAPPORT_MODULE2.md).
Les commandes de `GIT_ET_PROJECT_BOARD.md` s'appliquent au dépôt du **projet complet**.
