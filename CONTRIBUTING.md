# Contribuer à BloodLink

## Branches
- `main` : version stable (protégée), `develop` : intégration.
- `feature/<module>-<description>`, `fix/<description>`, `docs/<description>`.

## Commits (Conventional Commits)
`feat: ajoute la page des collectes` · `fix: corrige le lien actif de la sidebar` · `docs: met à jour le README`

## Pull Requests
Une PR par fonctionnalité, relue par au moins un membre, liée à une issue (`Closes #12`).

## Ajouter une page de module
Voir [docs/architecture.md](docs/architecture.md#ajouter-une-page-de-module) :
1. table(s) dans `database/bloodlink.sql` ; 2. `Models/X.php` + `Controllers/XC.php` ; 3. vues dans `Views/back/<dossier>/` ou `Views/front/` ; 4. lien dans la sidebar ou la navbar.

Règles MVC du cours : le **Modèle** ne contient ni SQL ni HTML ; la **Vue** n'appelle jamais PDO ; le **Contrôleur** ne fait aucun affichage.

## Suivi
Chaque tâche est une issue ajoutée au GitHub Project (To do, In progress, Review, Done).
