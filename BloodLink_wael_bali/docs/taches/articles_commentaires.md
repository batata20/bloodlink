# Module 4 : Articles et commentaires

**Jointure : Article 1 --- N Commentaire** (tables `articles` et `comments`, clé étrangère `comments.article_id`, `ON DELETE CASCADE`).
Chaque article est aussi relié à sa catégorie (`articles.category_id`) et à son auteur (`articles.author_id`).

## CRUD

| Entité | Create | Read | Update | Delete |
|---|---|---|---|---|
| **Article** (Back Office, admin) | `ajouter_article.php` | `liste_articles.php` (recherche, tri, pagination, nombre de commentaires) | `modifier_article.php` | `supprimer_article.php` (POST + CSRF, supprime aussi les commentaires) |
| **Article** (Front Office) | | `actualites.php` (recherche, catégorie, tri, pagination), `article.php` | | |
| **Commentaire** (Back Office, admin) | `ajouter_commentaire.php` | `liste_commentaires.php` | `modifier_commentaire.php` (texte + modération) | `supprimer_commentaire.php` |
| **Commentaire** (Front Office, connecté) | formulaire de `article.php` | liste sous l'article | `modifier_commentaire.php` (son propre commentaire) | `supprimer_commentaire.php` (son propre commentaire) |

## Fichiers

- Modèle : `Models/Article.php` (`Comment.php` existe déjà)
- Contrôleurs : `Controllers/ArticleC.php`, `Controllers/CommentC.php` (version complète, compatible avec l'ancienne)
- Back Office : `Views/back/articles/*`, `Views/back/commentaires/*`
- Front Office : `Views/front/actualites.php`, `article.php`, `modifier_commentaire.php`, `supprimer_commentaire.php`, `partials/carte_article.php`
- `ArticleC::derniersArticles()` est déjà appelée par `Views/front/accueil.php`.

## Fonctionnalité ajoutée : signalement des commentaires

**Jointure : Commentaire 1 --- N Signalement** (table `comment_reports`, `docs/sql/signalements.sql`, à exécuter une fois).
Les utilisateurs aident l'administrateur à modérer : ils signalent un commentaire inapproprié, et l'admin tranche.

| Rôle | Page | Action |
|---|---|---|
| Utilisateur connecté | `Views/front/signaler_commentaire.php` | Create (motif + précision) |
| Administrateur | `Views/back/signalements/liste_signalements.php` | Read (classés du plus au moins signalé) |
| Administrateur | `Views/back/signalements/detail_signalement.php` | Read (qui, pourquoi, quand) |
| Administrateur | `Views/back/signalements/traiter_signalement.php` | Update (conserver / masquer, POST + CSRF) |

Contrôleur : `Controllers/SignalementC.php`. Fichiers modifiés : `CommentC.php` (colonnes `nb_signalements` et `deja_signale`),
`Views/front/article.php` (lien « Signaler »), `Views/back/commentaires/liste_commentaires.php` (colonne Signalements).

Règles métiers du signalement :
1. Motif obligatoire parmi : spam, offensant, désinformation médicale, autre ; « Autre » exige une précision de 5 à 255 caractères.
2. Seul un utilisateur connecté signale ; jamais son propre commentaire ; jamais un commentaire déjà masqué.
3. Un seul signalement par utilisateur et par commentaire (contrôle PHP + clé unique SQL).
4. Anti-abus : 5 signalements maximum par heure et par utilisateur.
5. **Masquage automatique** : à 3 signalements en attente (utilisateurs différents), le commentaire passe en `hidden` (transaction SQL).
6. Décision de l'admin : « Conserver » (redevient visible) ou « Masquer » ; les signalements sont classés (`traite = 1`), gardés en historique, et le compteur repart à zéro.

Tests du signalement :
1. Connecté, signaler le commentaire d'un autre → message de confirmation, le lien devient « Signalé par vous ».
2. Signaler son propre commentaire (URL directe `signaler_commentaire.php?id=…`) → refusé.
3. Signaler deux fois le même commentaire → refusé. Motif « Autre » sans précision → erreur sous le champ (JS) puis message PHP.
4. Avec 3 comptes différents, signaler le même commentaire → au 3e il disparaît pour les visiteurs.
5. Back Office : `liste_signalements.php` affiche 3 signalements ; « Conserver » le remet visible, « Masquer » le garde caché ; la ligne quitte la liste.
6. Faire 6 signalements en moins d'une heure avec le même compte → le 6e est refusé.
7. Supprimer le commentaire (ou l'article) depuis le Back Office → ses signalements disparaissent (`ON DELETE CASCADE`).

## Validation des formulaires

- **JavaScript** : `assets/js/modules/validation.js` (attributs `required`, `minlength`, `maxlength`, `data-label`, compteur de caractères `data-counter`), message sous chaque champ.
- **PHP** : `ArticleC::valider()`, `CommentC::valider()`, `validerAjout()`, `validerContenu()`, `validerPublication()` (le serveur revalide toujours).

## Règles métiers simples

- Titre : obligatoire, 5 à 200 caractères, au moins une lettre, **unique** (contrôle aussi à la modification).
- Contenu d'article : 50 à 10 000 caractères. Catégorie obligatoire et existante.
- Commentaire : 3 à 1000 caractères, au moins une lettre, article existant.
- Seul un utilisateur **connecté** peut commenter (un compte banni est déconnecté par `AuthC`).
- Chacun ne modifie / supprime que **ses propres** commentaires ; l'administrateur modère depuis le Back Office.
- Supprimer un article supprime ses commentaires (la liste affiche combien dans la confirmation).

## Règles métiers avancées

1. **Anti-spam** : 3 commentaires maximum par utilisateur toutes les 10 minutes.
2. **Anti-doublon** : le même texte ne peut pas être publié deux fois sur le même article en 24 h.
3. **Modération automatique** : un commentaire contenant un lien (`http://`, `https://`, `www.`) ou un mot interdit est enregistré avec le statut `hidden` ; l'auteur le voit avec le badge « En attente de modération », les autres visiteurs non, jusqu'à la décision de l'administrateur.
4. **Fenêtre de modification** : l'auteur modifie son commentaire pendant 15 minutes, et seulement s'il est encore visible. Après modification, le texte repasse par la modération automatique.
5. **Temps de lecture** estimé de chaque article (200 mots/minute) et tri « les plus commentés » (comptage des commentaires visibles).

## Tests à faire

1. Admin : ajouter un article avec un titre de 3 lettres → message d'erreur sous le champ (JS) puis, JS désactivé, message PHP.
2. Ajouter un second article avec le même titre → « un article porte déjà ce titre ».
3. Front : `actualites.php`, filtrer par catégorie, chercher un mot, trier par « plus commentés », changer de page.
4. Connecté en donneur : commenter `article.php?id=1` → commentaire visible. Poster `<script>alert(1)</script>` → affiché en texte, sans popup.
5. Poster un commentaire contenant `https://exemple.tn` → « en attente de modération » ; vérifier qu'il est masqué pour un visiteur déconnecté, puis le passer en « Visible » depuis le Back Office.
6. Poster 4 commentaires de suite → le 4e est refusé (anti-spam). Reposter le même texte → refusé (doublon).
7. Modifier son commentaire dans les 15 minutes, puis après (le lien « Modifier » disparaît et l'URL directe est refusée).
8. Supprimer un article depuis le Back Office → ses commentaires disparaissent aussi.

## Intégration au dépôt

`Controllers/CommentC.php` et `Views/back/commentaires/*` existent déjà dans le dossier de Mohamed Kassas : les versions fournies ici sont des **sur-ensembles** (rien n'est retiré). En cas de conflit lors du merge, garder cette version-ci. Les autres fichiers sont nouveaux.
