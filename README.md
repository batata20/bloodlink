# BloodLink – Demandes de sang et Dons

Ma partie du projet BloodLink (PHP MVC, Esprit – Projet Technologies Web 2A) : les modules **Demandes de sang** et **Dons** (sang ou argent, avec visibilité anonyme ou publique), plus la connexion nécessaire pour les utiliser.

## Installation (XAMPP)

1. Extraire le dossier dans `C:\xampp\htdocs\` (`init.php` doit être directement dans `BloodLink_mon_travail`).
2. Démarrer Apache et MySQL.
3. phpMyAdmin → Importer `database/bloodlink.sql` (crée la base `bloodlink`).
4. Ouvrir `http://localhost/BloodLink_mon_travail/`.

## Comptes de test

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@bloodlink.tn` | `Admin@1234` |
| Donneur | `donneur@bloodlink.tn` | `Donneur@1234` |

Détails : [docs/demandes_dons.md](docs/demandes_dons.md).
# BloodLink – Blood Donation Platform

> **Relie les donneurs. Sauve des vies.**

## Table des matières

- [Overview](#overview)
- [Features](#features)
- [Tech Stack](#tech-stack)
- [Architecture](#architecture)
- [Contributors](#contributors)
- [Academic Context](#academic-context)
- [Getting Started](#getting-started)
- [Utilisation](#utilisation)
- [Sécurité](#sécurité)
- [Contribution](#contribution)
- [Acknowledgments](#acknowledgments)
- [License](#license)

## Overview

Projet réalisé dans le cadre du **Projet Technologies Web (PW) – 2ème année Ingénieur** à **Esprit School of Engineering** (année universitaire 2026–2027).

BloodLink est une plateforme web nationale de mise en relation entre **donneurs de sang** et **centres de collecte autorisés** en Tunisie : les centres publient leurs besoins et leurs campagnes, les donneurs consultent, réservent un don et reçoivent des notifications.

- **Objectif** : faciliter et accélérer le don de sang.
- **Problème résolu** : les besoins urgents des centres ne sont pas visibles des donneurs au bon moment.
- **Principales fonctionnalités** : besoins en sang, campagnes, réservations, notifications, gestion des comptes et des rôles.

## Features

| Espace | Fonctionnalités |
|---|---|
| **Visiteur / Donneur** (Front Office) | besoins en sang filtrables par groupe et gouvernorat (sans rechargement grâce à `fetch`), campagnes, centres (lien carte), actualités, commentaires, réservation d'un don, espace personnel (réservations, notifications), **modification du profil, changement et réinitialisation du mot de passe** |
| **Centre** (Back Office) | publier les besoins, créer des campagnes, gérer les réservations **de son centre** |
| **Administrateur** (Back Office) | valider les centres, gérer gouvernorats, sponsors et contrats, articles et catégories, modération des commentaires, alertes, **gestion complète des comptes** |

**Gestion des utilisateurs** (module 7, détails dans [docs/utilisateurs.md](docs/utilisateurs.md)) :

- CRUD complet par l'administrateur : **ajouter** un compte, le consulter (recherche, tri, pagination, **filtres par rôle et par statut**), **modifier** nom, e-mail, mot de passe, rôle, centre et statut (**bannir / débannir**), supprimer n'importe quel compte sauf le sien.
- **Rôles** `user` (donneur), `centre`, `admin`, et **activation / désactivation** d'un compte (un compte désactivé ne peut plus se connecter).
- **Contrôle d'accès** par rôle sur chaque page sensible (403) ; le rôle et le statut sont **relus en base à chaque requête protégée**.
- Garde-fous : on ne peut pas se rétrograder ni se désactiver soi-même, ni supprimer son propre compte, ni désactiver le dernier administrateur actif.
- Donneur : modification du profil et du mot de passe (mot de passe actuel exigé), **mot de passe oublié** par lien à usage unique valable 1 heure.
- Protection **anti force brute** à la connexion (5 échecs en 15 minutes).

Back Office : tableau de bord (chiffres clés et graphiques), tables avec **recherche, tri et pagination**, CRUD complet de chaque entité.

## Tech Stack

### Frontend

- **HTML5** sémantique, **CSS3** (Flexbox et Grid)
- **JavaScript ES6** (modules, DOM, événements, `fetch` / `async-await`), validation des formulaires côté client
- Pages assemblées avec des composants réutilisables (`partials/`, `layout.php`) selon l'atelier *Intégration Template* — voir [docs/template.md](docs/template.md)

### Backend

- **PHP 8.1+** orienté objet, architecture **MVC** du cours
- **MySQL / MariaDB** via **PDO** (requêtes préparées, jointures `INNER JOIN` / `LEFT JOIN`)
- Sessions sécurisées, `password_hash`, jetons CSRF

## Architecture

Architecture **MVC** comme dans le cours *PHP – PDO – CRUD* (chapitre 6) : `config.php` + `Models/` + `Controllers/` + `Views/`, une table = un modèle = un contrôleur.

```
Esprit-PW-2A11-2027-BloodLink/
├── config.php                 # classe config : connexion PDO (Singleton) + paramètres
├── init.php                   # amorçage : session sécurisée, en-têtes, chargement du noyau
├── helpers.php                # e(), url(), csrf_field(), flash(), badge(), isActive()...
├── index.php                  # redirige vers Views/front/accueil.php
├── Models/                    # entités : propriétés privées + getters/setters (aucun SQL, aucun HTML)
│   └── Centre.php, Need.php, Campaign.php, Article.php, Reservation.php, User.php ... (12 classes)
├── Controllers/               # classes XxxC : CRUD avec PDO (add / liste / get / update / delete / valider)
│   ├── Controller.php         # contrôleur de base : renderBack() assemble la page dans le layout
│   └── CentreC.php, NeedC.php, ... UserC.php (comptes), AuthC.php (sessions, rôles, CSRF), DashboardC.php
├── Views/
│   ├── front/                 # Front Office : accueil, besoins, campagnes, centres, actualités,
│   │   │                      #   réserver, mon_compte, modifier_profil, changer_mot_de_passe,
│   │   │                      #   mot_de_passe_oublie, reinitialiser_mot_de_passe, connexion, inscription...
│   │   └── partials/          # head, spinner, navbar, footer, scripts, cartes
│   └── back/                  # Back Office
│       ├── layout.php         # assemblage unique : head, sidebar, header, contenu, footer, scripts
│       ├── tableau_de_bord.php
│       ├── partials/          # head, sidebar, header, footer, scripts, debut, fin
│       └── utilisateurs/ centres/ besoins/ ...   # par entité : liste_x, ajouter_x, modifier_x, supprimer_x, _form_x
├── assets/
│   ├── css/  js/  img/  lib/  # styles, scripts (modules ES6), images, bibliothèques tierces
├── database/                  # bloodlink.sql (schéma + démo), migration_utilisateurs_v2.sql
├── storage/                   # journal des liens de réinitialisation (dossier protégé, hors Git)
├── docs/                      # architecture, conception, sécurité, utilisateurs, template, GitHub
└── .github/                   # modèles d'issue et de pull request
```

Le cycle d'une requête suit le cours : la **Vue** reçoit la requête (clic, formulaire) → appelle le **Contrôleur** (`UserC`) → qui exécute le CRUD via **PDO** sur le **Modèle** (`User`) → la Vue affiche le HTML. Le Contrôleur ne fait aucun affichage, la Vue n'appelle jamais PDO.

Détails : [docs/architecture.md](docs/architecture.md) · conception : [docs/conception.md](docs/conception.md) · sécurité : [docs/securite.md](docs/securite.md).

## Contributors

**Équipe Nexora – classe 2A11**

| Membre | GitHub |
|---|---|
| Mohamed Kassas | [Mohamed Kassas](https://github.com/<github-username>) |
| Mohamed Ben Zekri | [Mohamed Ben Zekri](https://github.com/<github-username>) |
| Akrem Jaidane | [akramjaidane123](https://github.com/akramjaidane123) |
| Aziz Riahi | [Aziz Riahi](https://github.com/<github-username>) |
| Aymen Naffeti | [Aymen Naffeti](https://github.com/<github-username>) |
| Wael Bali | [Wael Bali](https://github.com/<github-username>) |

<!-- TODO équipe : remplacer chaque <github-username> par le vrai identifiant GitHub du membre. -->

| Module | Responsable | Dossiers (Back Office) |
|---|---|---|
| 1. Campagnes et sponsors | Mohamed Kassas | `Views/back/campagnes` |
| 2. Centres et gouvernorats | Mohamed Ben Zekri | `Views/back/centres`, `gouvernorats`, `besoins` |
| 3. Sponsors et contrats | Akrem Jaidane | `Views/back/sponsors`, `contrats` |
| 4. Articles et commentaires | Aziz Riahi | `Views/back/articles`, `commentaires` |
| 5. Centres et réservations | Aymen Naffeti | `Views/back/reservations` |
| 6. Notifications et actualités | Wael Bali | `Views/back/notifications`, `categories` |
| 7. Gestion des utilisateurs, rôles, sécurité et sessions | **À compléter : nom du membre responsable** | `Views/back/utilisateurs`, `Views/front` (compte, connexion, inscription), `Controllers/UserC.php`, `AuthC.php` |

Tuteurs : Imen El Hakim · Chedy Bouslema

## Academic Context

Developed at **Esprit School of Engineering – Tunisia**

PW (Projet Technologies Web) – 2A11 | 2026–2027

Projet réalisé en équipe (voir [CONTRIBUTING.md](CONTRIBUTING.md)) : les tâches sont suivies dans le *GitHub Project Board* du dépôt et le travail est intégré avec Git (branches, commits, pull requests).

## Getting Started

### Prérequis
- PHP 8.1 ou plus (extensions `pdo_mysql` et `mbstring`, activées par défaut dans XAMPP / WAMP) et MySQL / MariaDB.

### Installation

1. Cloner le dépôt :
   ```bash
   git clone https://github.com/akramjaidane123/Esprit-PW-2A11-2027-BloodLink.git
   cd Esprit-PW-2A11-2027-BloodLink
   ```
2. Démarrer MySQL et importer `database/bloodlink.sql` (phpMyAdmin > Importer). Si une ancienne base `bloodlink` existe, la supprimer d'abord, ou exécuter `database/migration_utilisateurs_v2.sql` **une seule fois** pour la mettre à jour.
   Base existante (téléphone, groupe sanguin, photo) : exécuter `database/migration_profil.sql`.
3. *(optionnel)* si votre MySQL n'est pas `root` sans mot de passe : copier `config.local.example.php` en `config.local.php` et adapter (fichier ignoré par Git).
4. Si vous utilisez WAMP ou XAMPP :
   * Placez le projet dans le dossier `www` (WAMP) ou `htdocs` (XAMPP).
   * Démarrez Apache et MySQL depuis l'interface de WAMP / XAMPP.
   * Accédez au projet via http://localhost/Esprit-PW-2A11-2027-BloodLink/
5. Sinon, serveur intégré PHP : `php -S localhost:8000` puis http://localhost:8000/

> Le JavaScript utilise des modules ES6 : le site doit être ouvert via `http://` (jamais en double-cliquant sur un fichier `file://`).

### Comptes de démonstration (à changer avant toute mise en ligne)

| Rôle | E-mail | Mot de passe | Arrivée après connexion |
|---|---|---|---|
| Administrateur | `admin@bloodlink.tn` | `Admin@1234` | `Views/back/tableau_de_bord.php` |
| Centre (Tunis) | `centre@bloodlink.tn` | `Centre@1234` | `Views/back/tableau_de_bord.php` |
| Donneur | `donneur@bloodlink.tn` | `Donneur@1234` | `Views/front/mon_compte.php` |

## Utilisation

Pour utiliser ce projet, vous devez installer PHP et MySQL.

### Installation de PHP

1. Téléchargez PHP à partir du site officiel : [PHP – Téléchargement](https://www.php.net/downloads.php).
2. Installez PHP en suivant les instructions spécifiques à votre système d'exploitation :
   - Pour **Windows**, vous pouvez utiliser [XAMPP](https://www.apachefriends.org/fr/index.html) ou [WampServer](https://www.wampserver.com/).
   - Pour **macOS**, vous pouvez utiliser [Homebrew](https://brew.sh/) :
     ```bash
     brew install php
     ```
   - Pour **Linux**, vous pouvez installer PHP via le gestionnaire de paquets. Par exemple, sur Ubuntu :
     ```bash
     sudo apt update
     sudo apt install php php-mysql php-mbstring
     ```
3. Vérifiez l'installation de PHP :
   ```bash
   php -v
   ```

### Utiliser l'application

1. Ouvrir le site, se connecter avec un compte de démonstration (tableau ci-dessus).
2. **Administrateur** : menu *Comptes utilisateurs* pour ajouter, filtrer, modifier, activer / désactiver ou supprimer un compte.
3. **Donneur** : *Mon compte* pour modifier son profil ou son mot de passe ; *Mot de passe oublié ?* sur la page de connexion.
4. En démonstration, le lien de réinitialisation est affiché à l'écran et écrit dans `storage/mails.log` ; en production, mettre `show_reset_link` à `false` et `send_mail` à `true` dans `config.local.php`.

## Sécurité

Requêtes préparées PDO, mots de passe hachés (`password_hash`), jetons CSRF, sessions sécurisées (expiration 30 min, cookie `HttpOnly`, `SameSite=Lax`, `Secure` automatique en HTTPS), **rôle et statut relus en base à chaque requête protégée**, anti force brute, rôles vérifiés côté serveur (403), échappement des sorties (`e()`), en-têtes HTTP et CSP. Détails et tests : [docs/securite.md](docs/securite.md).

## Contribution

Conventions de branches, commits et pull requests : [CONTRIBUTING.md](CONTRIBUTING.md).

### Contributeurs externes : fork et pull request

Si vous souhaitez contribuer, suivez ces étapes pour faire un **fork**, créer une nouvelle branche et soumettre une **pull request**.

1. **Fork le projet** : sur la page GitHub du projet, cliquez sur le bouton **Fork** (coin supérieur droit) pour créer une copie dans votre propre compte GitHub.
2. **Clonez votre fork** :
   ```bash
   git clone https://github.com/votre-utilisateur/Esprit-PW-2A11-2027-BloodLink.git
   cd Esprit-PW-2A11-2027-BloodLink
   ```
3. **Créez une branche** pour votre modification :
   ```bash
   git checkout -b feature/ma-fonctionnalite
   ```
4. **Validez et poussez** vos changements :
   ```bash
   git add .
   git commit -m "feat: description courte de la modification"
   git push origin feature/ma-fonctionnalite
   ```
5. **Ouvrez une pull request** vers la branche `main` du dépôt d'origine, en décrivant votre changement (modèle fourni dans `.github/pull_request_template.md`).

## Acknowledgments

- **Esprit School of Engineering – Tunisia** et les tuteurs **Imen El Hakim** et **Chedy Bouslema** pour l'encadrement du projet.
- Le cours *PHP – PDO – CRUD* et les ateliers *Intégration Template* et *Sessions et Sécurité PHP* du module Projet Technologies Web.

## License

Distribué sous licence [MIT](LICENSE). Voir le fichier [LICENSE](./LICENSE).
