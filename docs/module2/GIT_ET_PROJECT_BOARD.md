# Git et GitHub Project Board : module 2

Les zips ne contiennent pas d'historique Git. Le professeur demande une traçabilité **régulière** : intégrez le travail
partie par partie, au fil de la semaine, après avoir lu et testé chaque partie.

## Tâches à créer dans le Project Board (colonnes : To do, In progress, Review, Done)

| # | Tâche (issue) | Critère de fin |
|---|---|---|
| 1 | Schéma BD module 2 et migration | import et migration sans erreur |
| 2 | Modèles Centre et Gouvernorat | getters, setters, `fromArray` |
| 3 | CRUD et règles métiers Gouvernorat | ajout, modification, suppression, refus testés |
| 4 | CRUD et règles métiers Centre, cycle de vie | validation et suspension testées |
| 5 | Back Office gouvernorats et atelier jointure | pages accessibles à l'admin |
| 6 | Back Office centres et export CSV | filtres, statuts, export |
| 7 | Validation JavaScript | aucun envoi si le formulaire est invalide |
| 8 | Front Office : recherche, fiche, proximité | marche avec et sans JavaScript |
| 9 | Métier avancé : tension par gouvernorat | page publique |
| 10 | Documentation | rapport relu |

## Commits proposés (dans cet ordre)

Créer la branche : `git checkout -b feature/centres-gouvernorats`, puis copier les fichiers concernés avant chaque commit.
Les étapes intermédiaires ne sont pas toutes exécutables seules : testez l'ensemble après le dernier commit,
avant d'ouvrir la pull request.

```bash
git add database/bloodlink.sql database/migration_module2_centres.sql
git commit -m "feat(centres): enrichit le schema des centres et gouvernorats"

git add Models/Centre.php Models/Gouvernorat.php
git commit -m "feat(centres): complete les modeles Centre et Gouvernorat"

git add helpers.php Controllers/GouvernoratC.php
git commit -m "feat(gouvernorats): CRUD, regles metiers et indice de tension"

git add Controllers/CentreC.php
git commit -m "feat(centres): CRUD, cycle de vie et recherche avancee"

git add Views/back/gouvernorats
git commit -m "feat(gouvernorats): back office et atelier jointure"

git add Views/back/centres
git commit -m "feat(centres): back office, statuts et export CSV"

git add assets
git commit -m "feat(centres): validation JavaScript, recherche fetch et styles"

git add Views/front/centres.php Views/front/centre.php Views/front/api_centres.php Views/front/_filtres_centres.php Views/front/partials/carte_centre.php
git commit -m "feat(centres): front office, fiche centre et proximite"

git add Views/front/couverture.php
git commit -m "feat(gouvernorats): page publique de tension"

git add docs README.md
git commit -m "docs: documente le module centres et gouvernorats"

git push -u origin feature/centres-gouvernorats
```
Ouvrez ensuite une pull request et liez les issues (`Closes #numéro`).

## À signaler à l'équipe (fichiers communs modifiés)
| Fichier | Modification |
|---|---|
| `database/bloodlink.sql` | tables `gouvernorats` et `centres`, données de démonstration |
| `helpers.php` | statut `suspended`, listes `region` et `tension` |
| `assets/js/app.js` | 2 imports et 2 appels |
| `assets/js/modules/validation.js` | la fonction `afficher` est exportée |
| `assets/css/style.css`, `admin.css` | bloc ajouté en fin de fichier |
| `README.md`, `docs/conception.md` | mention du module |

**Chaque membre qui a déjà la base doit exécuter une fois `database/migration_module2_centres.sql`.**
Nouveauté qui touche les autres modules : un centre lié à des réservations, des campagnes ou des comptes
ne peut plus être supprimé depuis l'application ; il faut le suspendre.
