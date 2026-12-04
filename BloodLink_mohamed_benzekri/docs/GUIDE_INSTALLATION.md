# BloodLink — Guide d'installation (XAMPP + VS Code)

## Structure (Front Office / Back Office séparés)
```
bloodlink/
├── backoffice/            Administration (connexion e-mail + mot de passe) + assets/ (css, js, img)
├── config/                config.php (connexion MySQL), config.local.example.php, definir-admin.php (configuration locale admin)
├── controllers/           Contrôleurs MVC (PDO, POO) : CentreC, AdresseC, NeedC, AuthC...
├── frontoffice/           Site public (centres, carte, besoins, couverture) + assets/ (css, js, img)
├── includes/              init.php (session, sécurité) et helpers.php (fonctions communes)
├── models/                Modèles (entités) : Centre, Adresse, Need...
├── database/              centre et adrese11.sql (UNE seule base : centre_et_adrese11)
└── README.md, LICENSE, .gitignore, CONTRIBUTING.md, GUIDE_INSTALLATION.md, docs/, .github/
```

## Installation
1. Copier le dossier **bloodlink** dans `C:\xampp\htdocs\`  →  `C:\xampp\htdocs\bloodlink`
2. XAMPP Control Panel : démarrer **Apache** et **MySQL**.
3. Base de données : voir ci-dessous.
4. Ouvrir VS Code : *Fichier > Ouvrir le dossier…* > `C:\xampp\htdocs\bloodlink`

## Liens
| Page | URL |
|---|---|
| Front Office (centres + carte) | http://localhost/bloodlink/frontoffice/centres.php |
| Besoins | http://localhost/bloodlink/frontoffice/besoins.php |
| Back Office (connexion) | http://localhost/bloodlink/backoffice/connexion.php |
| phpMyAdmin | http://localhost/phpmyadmin |

## Base de données (une seule : `centre_et_adrese11`)
Un seul fichier SQL : `database/centre et adrese11.sql` (tables `adresses`, `centres`, `needs`, données et coordonnées GPS de tous les centres).
1. http://localhost/phpmyadmin → si `centre_et_adrese11` existe déjà : exportez-la pour sauvegarde, puis *Opérations > Supprimer la base*.
2. Onglet **Importer** → choisir `bloodlink/database/centre et adrese11.sql` → **Importer**.
3. Vérification : la base `centre_et_adrese11` contient 3 tables ; `SELECT COUNT(*) FROM centres WHERE latitude IS NULL;` renvoie 0.

Les paramètres sont dans `config/config.php` (localhost, root, sans mot de passe : réglage par défaut de XAMPP).

## Configuration du compte administrateur
Aucun identifiant administrateur ni mot de passe n'est publié dans ce dépôt. Après avoir installé le projet, créez votre compte administrateur local depuis un terminal Windows, à la racine du projet :

```bat
C:\xampp\php\php.exe config\definir-admin.php
```

Le script demande une adresse e-mail et un mot de passe (12 à 72 caractères), puis crée `config/config.admin.local.php` avec un hash du mot de passe. Ce fichier est ignoré par Git : ne le publiez jamais. Après 5 échecs de connexion : blocage de 60 secondes.

## Tester la page Centres (Front Office)
Résultats toujours affichés **sous la carte**.
1. **Filtrer** : remplir ses informations (adresse dans « Votre adresse… », code postal, région, groupe sanguin, nom) puis cliquer **Filtrer** → les **3 centres/hôpitaux les plus proches** s'affichent sous la carte (numérotés 1-2-3, lignes vers votre point de départ, distance à vol d'oiseau puis par la route).
   - Point de départ : adresse saisie (géocodage OpenStreetMap) > position GPS déjà activée > zone déduite du code postal / de la région.
   - Le groupe sanguin et le nom restreignent les centres (groupes compatibles avec les besoins du centre).
2. **Près de moi** : autoriser la localisation (fonctionne sur `localhost`) → le **centre le plus proche** s'affiche sous la carte.
3. **Afficher tous les centres** : liste complète triée par distance. **Voir sur la carte** agrandit un centre.
4. Sans filtre, la carte montre tous les centres validés et la liste reste vide.

Internet est requis (cartes OpenStreetMap/Leaflet, géocodage Nominatim, itinéraires OSRM).
