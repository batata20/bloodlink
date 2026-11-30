# Travail de Mohamed Benzekri

**Tâche principale : Mot de passe oublié (reset password)**

Mot de passe oublié : demande du lien, jeton à usage unique valable 1 h (stocké haché), page de nouveau mot de passe, journal des e-mails dans `storage/mails.log`.

## Fichiers de la tâche
- `Controllers/traits/AuthReinitTrait.php`
- `Controllers/traits/UserReinitTrait.php`
- `Views/front/mot_de_passe_oublie.php`
- `Views/front/reinitialiser_mot_de_passe.php`

## Autres parties du projet confiées à Mohamed Benzekri
- Cœur : AuthC (inscription, session, CSRF), UserC, User
- Tableau de bord (pourcentages réels)
- Documentation (1/2)

Ces fichiers complètent le projet pour que chaque membre rende une charge de travail équivalente
(environ 1464 lignes). Chaque fichier du projet appartient à **un seul** membre : les six
branches ne modifient jamais le même fichier, donc la fusion sur GitHub se fait sans conflit.
Le site ne fonctionne en entier qu'une fois les six branches fusionnées dans `main`.
