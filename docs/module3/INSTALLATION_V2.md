# BloodLink — Module 3 : Sponsors & Contrats, version 2

Adapté aux fichiers de la branche main du dépôt batata20/bloodlink, consultés le 18 décembre 2026.
L'archive contient exclusivement les fichiers ajoutés ou modifiés pour ce module.
Aucun identifiant, fichier de configuration, modèle d'un autre module ni dossier Git n'est fourni.

## 1. Mettre sa branche à jour

Ouvrir PowerShell :

```powershell
cd C:\xampp\htdocs\bloodlink_final
git status
git switch Aymen-Neffati
git pull --ff-only origin Aymen-Neffati
git fetch origin
git merge origin/main
```

Si git status signale des modifications locales, ou si une commande signale un conflit, s'arrêter et les faire vérifier avant de continuer. Ne pas écraser le travail local.

## 2. Sauvegarder la base et vérifier les doublons AVANT la migration

- Démarrer Apache et MySQL dans XAMPP.
- Ouvrir http://localhost/phpmyadmin/.
- Sélectionner la base réellement utilisée par le projet (bloodlink par défaut).
- Exporter la base actuelle au format SQL pour disposer d'une sauvegarde.
- Dans SQL, exécuter :

```sql
SELECT CONVERT(LOWER(TRIM(email)) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS adresse,
       COUNT(*) AS nombre, GROUP_CONCAT(id ORDER BY id) AS ids
FROM sponsors
WHERE email IS NOT NULL AND TRIM(email) <> ''
GROUP BY adresse
HAVING COUNT(*) > 1;
```

Si des lignes apparaissent, elles indiquent les sponsors partageant une adresse.
Attribuer manuellement une adresse professionnelle différente à chacun des sponsors concernés dans l'ancien Back Office ou phpMyAdmin. Ne pas supprimer de sponsor ni de contrat. Relancer la vérification jusqu'à obtenir zéro ligne.

Les adresses historiquement vides peuvent rester manquantes : la migration les convertit en NULL. Elles devront être complétées lors d'une prochaine modification du sponsor. Les nouveaux sponsors doivent avoir un e-mail valide.

## 3. Installer la mise à jour

Extraire l'archive dans un dossier temporaire.
Copier **son contenu** (Controllers, Models, Views, assets, database, docs) dans le dossier existant `C:\xampp\htdocs\bloodlink_final`, et accepter le remplacement des fichiers portant les mêmes noms.
Ne pas supprimer les dossiers du projet et ne pas copier un ZIP à l'intérieur du dépôt.

Dans phpMyAdmin, sélectionner la base actuelle, onglet Importer, sélectionner le nouveau fichier `database/migration_module3_v2.sql` et exécuter.
La migration doit être appliquée **une seule fois** sur une base possédant déjà sponsors et contracts.
Pour une nouvelle base : exécuter les scripts de création utilisés par le groupe, puis `database/migration_module3_sponsors_contrats.sql` si les deux tables n'existent pas, puis V2.

Attention : la présence de sponsors avec le même e-mail empêche la création de l'index unique. Ne pas ignorer une erreur SQL ; vérifier le doublon et l'état des colonnes avant toute nouvelle tentative.
Ne pas réimporter bloodlink.sql sur une base existante.

## 4. Ouvrir et tester

- Se connecter avec son compte administrateur.
- Liste sponsors : http://localhost/bloodlink_final/Views/back/sponsors/liste_sponsors.php
- Ajouter sponsor : http://localhost/bloodlink_final/Views/back/sponsors/ajouter_sponsor.php
- Contrats : http://localhost/bloodlink_final/Views/back/contrats/liste_contrats.php
- Front Office : http://localhost/bloodlink_final/Views/front/partenaires.php

Le logo est optionnel ; formats PNG, JPEG ou WebP authentiques, 2 Mio maximum, dimensions ≤ 2000 × 2000 pixels.
Il est conservé dans la base SQL, jamais sous un nom d'utilisateur dans un dossier exécutable.
La fiche publique ne montre que les entreprises ayant un contrat actif couvrant aujourd'hui. Les e-mails et téléphones restent privés ; l'adresse professionnelle, le site, la description et le secteur sont publics pour ces partenaires.

PHP doit disposer de PDO MySQL, mbstring et fileinfo. Ces extensions sont généralement disponibles dans XAMPP.
Si les envois de 2 Mo échouent, vérifier dans php.ini la limite upload_max_filesize (2M ou plus) et post_max_size (8M ou plus), puis redémarrer Apache. Le serveur MySQL doit accepter un paquet dépassant 2 Mio.

## 5. Contrôle de syntaxe PHP sur Windows

Depuis la racine du projet :

```powershell
Get-ChildItem Controllers\SponsorC.php, Controllers\ContractC.php, Models\Sponsor.php, Views\back\sponsors\*.php, Views\back\contrats\liste_contrats.php, Views\front\partenaires.php, Views\front\logo_sponsor.php | ForEach-Object { & C:\xampp\php\php.exe -l $_.FullName }
```

Tous les fichiers doivent afficher « No syntax errors detected ». Puis suivre les scénarios dans SUIVI_V2.md.

## 6. Git : enregistrer uniquement ce module après les tests

```powershell
git status
git add Controllers/SponsorC.php Controllers/ContractC.php Models/Sponsor.php Views/back/sponsors/_form_sponsor.php Views/back/sponsors/ajouter_sponsor.php Views/back/sponsors/modifier_sponsor.php Views/back/sponsors/liste_sponsors.php Views/back/sponsors/fiche_sponsor.php Views/back/sponsors/logo_sponsor.php Views/back/contrats/liste_contrats.php Views/front/partenaires.php Views/front/logo_sponsor.php assets/css/module3-sponsors.css database/migration_module3_v2.sql docs/module3/INSTALLATION_V2.md docs/module3/SUIVI_V2.md
git diff --cached --stat
git commit -m "Ameliorer fiches sponsors et unicite des emails"
git push origin Aymen-Neffati
```

Sur GitHub, créer une Pull Request de Aymen-Neffati vers main. Après revue et validation du groupe, fusionner.
Chaque collègue devra appliquer la migration V2 une fois sur sa base locale : git pull ne met pas à jour la base SQL.

