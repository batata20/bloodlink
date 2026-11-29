# Travail de Aymen Naffeti

**Tâche principale : Bannir / débannir un utilisateur (ban user)**

Bannir / débannir un compte : bouton « Bannir / Débannir » dans la liste des comptes, méthode `setActive`, garde-fous (impossible de se bannir soi-même, au moins un administrateur actif).

## Fichiers de la tâche
- `Controllers/traits/UserBanTrait.php`
- `Views/back/utilisateurs/_action_bannir.php`
- `Views/back/utilisateurs/statut_utilisateur.php`

## Autres parties du projet confiées à Aymen Naffeti
- Module Gouvernorats
- Module Réservations
- Module Notifications
- Gabarit Back Office

Ces fichiers complètent le projet pour que chaque membre rende une charge de travail équivalente
(environ 1462 lignes). Chaque fichier du projet appartient à **un seul** membre : les six
branches ne modifient jamais le même fichier, donc la fusion sur GitHub se fait sans conflit.
Le site ne fonctionne en entier qu'une fois les six branches fusionnées dans `main`.
