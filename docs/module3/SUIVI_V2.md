# Suivi du module 3 — Corrections suivant le coaching

## Règles métier ajoutées

1. L'e-mail professionnel est obligatoire pour créer ou modifier un sponsor. Avant l'écriture, PHP vérifie qu'il est valide et qu'aucun autre sponsor ne le possède.
2. L'index SQL UNIQUE garantit également l'unicité, y compris si deux requêtes arrivent simultanément. On normalise l'e-mail (espaces extérieurs retirés, minuscules). Lors d'une modification, on exclut l'identifiant du sponsor lui-même.
3. Le contrat conserve la clé étrangère sponsor_id : on récupère son adresse e-mail par une jointure, sans créer une deuxième colonne e-mail.
4. Un logo est optionnel et doit respecter le type réel d'image, la taille et les dimensions maximales. Il peut être remplacé ou supprimé.
5. Le site web est facultatif et doit être une URL HTTP/HTTPS valide.
6. Les informations de contact et les montants restent dans l'espace administrateur ; seuls les partenaires avec un contrat actif et en cours de validité sont visibles sur le Front Office.

## Architecture MVC / PDO

- Models/Sponsor.php : attributs et accesseurs, normalisation de l'e-mail et conversion formulaire/objet.
- Controllers/SponsorC.php : validation métier, requêtes préparées PDO, gestion de l'image, sélection des données publiques et jointures.
- Controllers/ContractC.php : jointure de la liste des contrats enrichie par l'e-mail du sponsor.
- Views/back/sponsors : formulaires, liste, fiche détaillée, image protégée par le rôle admin.
- Views/front : fiches des partenaires actifs et image publique contrôlée par les dates du contrat.
- assets/css/module3-sponsors.css : mise en forme dédiée et responsive.
- database/migration_module3_v2.sql : ajout des colonnes et de la contrainte unique.

## Scénarios à vérifier sur XAMPP (avant le push)

| Test | Résultat attendu |
|---|---|
| Ajouter un sponsor avec e-mail valide et un vrai PNG | Sponsor créé, logo visible dans la liste et la fiche |
| Créer un autre sponsor avec le même e-mail (même en majuscules) | Refus, message d'e-mail déjà utilisé |
| Modifier le premier sponsor en gardant son e-mail | Modification acceptée |
| Modifier le deuxième sponsor pour utiliser l'e-mail du premier | Refus |
| Ajouter un e-mail vide ou invalide | Refus |
| Essayer un faux PNG ou un fichier > 2 Mio | Refus, aucune écriture |
| Modifier la description sans envoyer de logo | Logo conservé |
| Remplacer le logo par un nouveau JPEG | Nouveau logo affiché |
| Cocher Supprimer le logo actuel sans joindre de fichier | Logo retiré, initiales affichées |
| Fournir une URL javascript: ou une URL invalide | Refus |
| Ajouter une URL https valide | Lien affiché |
| Créer un contrat actif lié au sponsor et couvrant aujourd'hui | E-mail visible par jointure dans la liste des contrats ; carte sponsor visible en Front Office |
| Passer le contrat en attente ou expiré | Fiche et URL publique du logo non accessibles sur le Front Office |
| Supprimer un sponsor lié à un contrat | Refus, règle existante préservée |
| Accéder à la fiche admin en étant non administrateur | Accès refusé ou redirection connexion |
| Rechercher par nom et secteur | Résultats correspondants |
| Redimensionner la fenêtre | Les cartes et formulaires restent lisibles |

Validation conseillée : garder des preuves de tests (captures d'écran des doublons, du logo, des fiches et du contrat). Ajouter des tâches « Email unique », « Fiche sponsor », « Logo », « Tests » au Project Board et les déplacer en Done après vérification.

## Présentation orale

« J'ai ajouté une règle métier d'unicité des e-mails. Je contrôle d'abord la valeur dans le contrôleur avec PDO, et la base assure une seconde protection avec UNIQUE. Le sponsor peut conserver sa propre adresse quand il modifie sa fiche. Le contrat récupère l'e-mail grâce à la jointure sur sponsor_id, ce qui évite la redondance. Ensuite, j'ai développé la fiche du sponsor avec son logo, son secteur, une description, son adresse et son site web. Les images sont validées avant stockage et les informations publiques sont filtrées en fonction de la validité des contrats. »
