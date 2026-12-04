# Travail de Wael Bali

**Tâche principale : Supprimer un utilisateur (delete user)**

Suppression d'un compte par l'administrateur : bouton « Supprimer » (avec confirmation), requête POST protégée par jeton CSRF, interdiction de se supprimer soi-même, suppression de la photo du compte (méthode `deleteUser`).

## Fichiers de la tâche
- `Controllers/traits/UserSupprimerTrait.php`
- `Views/back/utilisateurs/_action_supprimer.php`
- `Views/back/utilisateurs/supprimer_utilisateur.php`
- `assets/js/modules/confirmation.js`

## Autres parties du projet confiées à Wael Bali
- Cœur : init, config, helpers, accès
- Admin : CRUD des comptes (liste, ajout, modification)
- Module Sponsors
- Module Contrats

Ces fichiers complètent le projet pour que chaque membre rende une charge de travail équivalente
(environ 1462 lignes). Chaque fichier du projet appartient à **un seul** membre : les six
branches ne modifient jamais le même fichier, donc la fusion sur GitHub se fait sans conflit.
Le site ne fonctionne en entier qu'une fois les six branches fusionnées dans `main`.
