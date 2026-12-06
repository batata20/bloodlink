# BloodLink 809 — Installation rapide (XAMPP + VS Code)

## 1. Installer le projet

1. Extraire le dossier `nloodlink_809` dans `C:\xampp\htdocs\`.
2. Démarrer **Apache** et **MySQL** dans XAMPP.
3. Ouvrir phpMyAdmin : http://localhost/phpmyadmin.
4. Dans l’onglet **Importer**, sélectionner l’unique fichier SQL du dossier `database` :
   `C:\xampp\htdocs\nloodlink_809\database\adresse et centre11.sql`
5. Lancer l’importation. Le script crée automatiquement la base MySQL `adresse_et_centre11` et ses tables/données.

**Important :** le dossier `database` contient un seul fichier SQL à importer. Le nom technique de la base MySQL utilise des underscores (`adresse_et_centre11`) car c’est un identifiant de base de données ; le fichier d’import porte le nom lisible `adresse et centre11.sql`.

Pour une installation neuve, si une ancienne base `centre_et_adrese11` ou `adresse_et_centre11` existe, sauvegarde-la avant toute suppression. Ne supprime pas une base contenant des données à conserver.

## 2. Configurer le compte administrateur

Depuis CMD :

```bat
cd C:\xampp\htdocs\nloodlink_809
C:\xampp\php\php.exe config\definir-admin.php
```

Saisir une adresse e-mail et un mot de passe de 12 à 72 caractères. La connexion MySQL par défaut est `localhost`, utilisateur `root`, mot de passe vide.

## 3. Ouvrir les interfaces

| Espace | Adresse locale |
|---|---|
| Front Office — Centres | http://localhost/nloodlink_809/frontoffice/centres.php |
| Front Office — Besoins | http://localhost/nloodlink_809/frontoffice/besoins.php |
| Back Office — Connexion | http://localhost/nloodlink_809/backoffice/connexion.php |
| phpMyAdmin | http://localhost/phpmyadmin |

## 4. Vérifier la relation Centre–Adresse

Le script de vérification est fourni séparément dans `docs/verification_relation_centre_adresse.sql`. Il est facultatif et ne fait pas partie des fichiers d’importation. Pour l’utiliser, sélectionner la base `adresse_et_centre11` dans phpMyAdmin puis exécuter son contenu.

## 5. Architecture conservée

Le projet conserve l’architecture MVC/POO : `models/`, `controllers/`, `frontoffice/` et `backoffice/`.
