# Intégration des templates (ateliers « Intégration Template »)

## Ce qui est en place

**Front Office (atelier partie 1)** — `Views/front/partials/` : `head.php`, `spinner.php`, `navbar.php` (lien actif calculé avec `navActive()`), `footer.php`, `scripts.php`. Chaque page les inclut avec `require_once`, entre un `$titre` défini par la page et son contenu propre.

**Back Office (atelier partie 2)** — structure `partials/` + layout unique :

| Atelier | BloodLink |
|---|---|
| `app/Views/partials/head.php` (+ preloader) | `Views/back/partials/head.php` |
| `partials/sidebar.php` avec `$currentPage` et petites fonctions | `partials/sidebar.php` + `isActive()`, `isOpen()`, `pageCourante()` (`helpers.php`) |
| `partials/header.php`, `footer.php`, `scripts.php` | idem dans `Views/back/partials/` |
| `Views/layout.php` (`$title`, `$currentPage`, `$content`) | `Views/back/layout.php` (`$titre`, `$currentPage`, `$content`) |
| `Controller::render()` capture la vue puis inclut le layout | `Controllers/Controller.php` → `renderBack()` (utilisé par les pages `utilisateurs/ajouter` et `modifier`) |

Les autres pages du Back Office ouvrent leur contenu avec `partials/debut.php` (`ob_start()`) et le ferment avec `partials/fin.php`, qui place le HTML capturé dans `$content` et inclut le **même** `layout.php` : toutes les pages passent donc par un seul fichier d'assemblage.

## Brancher le template choisi par l'équipe (Bootstrap, PlainAdmin, TailAdmin...)

Le dépôt livre des feuilles de style écrites à la main (`assets/css/style.css`, `admin.css`). Les fichiers d'un template tiers ne sont **pas** inclus (téléchargement à faire par l'équipe depuis le dépôt du template). Pour l'intégrer :

1. Copier les fichiers statiques du template dans `assets/css/`, `assets/js/`, `assets/img/` et `assets/lib/` (bibliothèques tierces).
2. Front : remplacer le contenu de `Views/front/partials/head.php`, `navbar.php`, `footer.php`, `scripts.php` par ceux du template (liens `<link>` / `<script>` vers `assets/...`).
3. Back : idem pour `Views/back/partials/head.php`, `sidebar.php`, `header.php`, `footer.php`, `scripts.php` ; garder `layout.php` tel quel (il fixe l'ordre d'assemblage).
4. Dans les partials, garder `isActive()` pour la classe `active` des liens du menu.
5. **CSP** : `init.php` n'autorise que les ressources du même site (`script-src 'self'`, `style-src 'self' 'unsafe-inline'`). Héberger les fichiers du template dans `assets/` ; si un CDN est inévitable, l'ajouter explicitement à la directive correspondante dans `init.php`.
6. Garder `<script type="module" src=".../assets/js/app.js">` : validation, tableaux et confirmations en dépendent.
