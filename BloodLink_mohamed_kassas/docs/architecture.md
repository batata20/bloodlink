# Architecture : correspondance avec le cours

BloodLink applique l'architecture **MVC** du chapitre 6 (*PHP – PDO – CRUD*) et les jointures du chapitre 7.

| Notion du cours | Dans BloodLink |
|---|---|
| `config.php`, classe `config`, `getConnexion()`, Singleton, `try / catch` (Chap. 6, § 4.2) | `config.php` à la racine |
| Options PDO : `ERRMODE_EXCEPTION`, `FETCH_ASSOC` (§ 4.4) | `config.php` |
| `require_once` pour réutiliser le code (§ 5) | en tête de chaque vue et contrôleur |
| `prepare()` / `execute()` / `bindValue` : requêtes préparées (§ 6-7) | toutes les méthodes des `Controllers/*C.php` |
| Modèle = classe métier (`Personne`) avec getters (§ 9 a) | `Models/*.php` (12 classes) |
| Contrôleur = CRUD (`PersonneC`: add, liste, update, delete) (§ 9 b) | `Controllers/*C.php` : `addX`, `listeXs`, `getX`, `updateX`, `deleteX` |
| Vue = HTML, sans PDO (`liste_personne.php`) (§ 9 c) | `Views/back/<entité>/liste_x.php`, `ajouter_x.php`, `modifier_x.php`, `supprimer_x.php` |
| `fetchAll()` / `fetch()` / `rowCount()` (§ 8) | listes, lecture d'une ligne, suppression |
| `try / catch (PDOException)`, `error_log` en production (§ 10) | toutes les méthodes des contrôleurs |
| `INNER JOIN` / `LEFT JOIN` (Chap. 7) | chaque `listeXs()` (ex. `CentreC::listeCentres`, `GouvernoratC::listeGouvernorats` avec `LEFT JOIN` + `COUNT`) |
| `ON DELETE CASCADE` / `ON UPDATE CASCADE` (Chap. 7) | `database/bloodlink.sql` |
| Front-office et back-office séparés (§ 3.2) | `Views/front` et `Views/back` |
| HTML5 sémantique (Chap. 1) | `<header>`, `<nav>`, `<main>`, `<section>`, `<article>`, `<footer>`, formulaires étiquetés |
| CSS3 Flexbox & Grid (Chap. 3) | `assets/css` : navbar, filtres, cartes (`grid`), tableau de bord |
| JS : DOM, événements, formulaires (Chap. 3-4) | `assets/js/modules/validation.js`, `tableau.js`, `menu.js`, `confirmation.js` |
| JS asynchrone : `fetch`, `async/await`, `try/catch` (Chap. 5) | `assets/js/modules/besoins.js` + `Views/front/api_besoins.php` |
| Modules ES6 `import / export` (Chap. 6) | `assets/js/app.js` + `assets/js/modules/` |

## Conventions de nommage

- Table `centres` → modèle `Centre` → contrôleur `CentreC` → vues `Views/back/centres/`.
- Méthodes d'un contrôleur : `addCentre($centre)`, `listeCentres()`, `getCentre($id)`, `updateCentre($centre, $id)`, `deleteCentre($id)`, `valider($centre)` (contrôle de saisie serveur).
- Chaque vue commence par `require_once '.../init.php'` (session, en-têtes, noyau) puis les contrôleurs utiles.

## Ajouter une page de module

1. Table(s) avec clé étrangère dans `database/bloodlink.sql`.
2. `Models/X.php` (propriétés privées, getters/setters, `fromArray`, `toArray`) et `Controllers/XC.php` (CRUD PDO + `valider`).
3. Vues dans `Views/back/<dossier>/` (copier un dossier existant, ex. `sponsors/`) et/ou `Views/front/`.
4. Un lien dans `Views/back/partials/sidebar.php` ou `Views/front/partials/navbar.php`.

## Droits d'accès

| Garde (en haut de la vue) | Effet |
|---|---|
| `AuthC::requireAuth()` | connecté, sinon redirection vers la connexion |
| `AuthC::requireStaff()` | admin ou centre, sinon **403** |
| `AuthC::requireRole('admin')` | administrateur seul, sinon **403** |
| `AuthC::centreScope()` | un compte « centre » ne voit et ne modifie que les lignes de **son** centre |

## Assemblage des pages du Back Office (layout)

`Controllers/Controller.php` fournit `renderBack()` : il capture le HTML d'une vue puis inclut `Views/back/layout.php`, seul fichier qui décide de l'ordre `head → sidebar → header → contenu → footer → scripts`. Les pages historiques utilisent `partials/debut.php` et `fin.php`, qui aboutissent au même layout. Voir [template.md](template.md).
