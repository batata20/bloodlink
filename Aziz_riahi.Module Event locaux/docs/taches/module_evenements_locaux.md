# Module Événements et Locaux

Un **local** est un lieu (nom, adresse, capacité, statut Disponible / Complet, photo en pièce jointe).
Un **événement** (titre, type, date de début, date de fin, représentant) a lieu dans un local.

## Fichiers du module
- `database/migration_module_evenements_locaux.sql` (tables `locals` et `evenements`, à importer après `bloodlink.sql`)
- `Models/Local.php`, `Models/Evenement.php`
- `Controllers/LocalC.php`, `Controllers/EvenementC.php`
- `Views/back/evenements/*` et `Views/back/locaux/*` (Back Office, administrateur)
- `Views/front/evenements.php` (Front Office, public)
- `uploads/locaux/` (photos des locaux, exécution de scripts interdite par `.htaccess`)

## Fichiers partagés modifiés (une ou deux lignes chacun)
- `helpers.php` : libellés `local` et `evenement_type`
- `Views/back/partials/sidebar.php` : liens Événements et Locaux
- `Views/front/partials/navbar.php` : lien Événements
- `assets/css/admin.css`, `assets/css/style.css` : quelques classes en fin de fichier

## Règles métier
- Date de fin postérieure à la date de début.
- Un local qui a des événements ne peut pas être supprimé (comme sponsor / contrat).
- Photo : JPG, PNG ou WEBP, 2 Mo maximum, type vérifié côté serveur.
