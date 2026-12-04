# BloodLink – Module 3 : Sponsors et contrats

## Objectif
Gérer les partenaires de BloodLink et les contrats de soutien. La table `contracts` contient `sponsor_id`, clé étrangère UNIQUE vers `sponsors.id` : un sponsor peut avoir zéro ou un contrat, et chaque contrat appartient à un sponsor.

## Architecture et fonctionnalités
- `Models/Sponsor.php`, `Models/Contract.php` : attributs privés, constructeur, getters/setters, conversion tableau/objet.
- `Controllers/SponsorC.php`, `Controllers/ContractC.php` : CRUD, requêtes PDO préparées, validation PHP.
- `Views/back/sponsors/`, `Views/back/contrats/` : formulaires, listes, modifications, suppressions réservées à l'administrateur. Requêtes POST protégées par CSRF.
- `Views/front/partenaires.php` : recherche publique, noms et période de validité des partenaires dont le contrat est actif et en cours. Aucun montant, contact privé ou référence de contrat n'est publié. Le Front Office est en lecture seule pour éviter de permettre aux visiteurs de modifier les contrats.
- Jointures : INNER JOIN pour la liste des contrats et les partenaires publics ; LEFT JOIN pour la liste des sponsors, y compris sans contrat.

## Règles métiers simples
1. Nom de sponsor obligatoire (120 caractères maximum) et unique ; e-mail et téléphone facultatifs mais contrôlés.
2. Référence du contrat obligatoire et unique (40 caractères maximum).
3. Sponsor existant, au maximum un contrat par sponsor ; choix filtrés dans le formulaire, contraintes SQL UNIQUE et FOREIGN KEY.
4. Dates valides, fin au moins égale au début ; montant de 0 à 99 999 999,99 DT, deux décimales maximum, conforme à DECIMAL(10,2).
5. Statut parmi pending, active, expired ; un contrat actif couvre la date du jour ; un contrat expiré a une date de fin dépassée.
6. Suppression d'un sponsor bloquée tant qu'il possède un contrat (évite la cascade dans le flux de l'application). La contrainte SQL d'origine ON DELETE CASCADE est conservée : une suppression SQL directe n'est pas couverte par cette règle applicative.

## Règles métiers avancées implémentées
- Détection automatique des contrats actifs dont la fin est dépassée : CASE SQL à la lecture ; affichage « Expiré » et retrait immédiat de la liste publique. Le bouton administrateur « Enregistrer les expirations » persiste les changements en base via POST et CSRF. Pas de cron ni de changement d'état lors d'une simple consultation GET.
- Suivi des échéances à 30 jours : compteur et indication en jours restants.
- Tableau de suivi : nombre de contrats actifs, échéances proches et somme des montants contractuels actifs (pas des paiements réellement reçus).
- Le public voit seulement les partenaires dont le contrat est actif, déjà commencé et non terminé.

## Installation et test local
Utiliser la copie unifiée `BloodLink_test` fournie séparément, pas le ZIP du module seul. Le ZIP source contenait des dossiers de membres imbriqués ; les fichiers ont été réunis sans collision de contenu (les doublons identiques ont été dédupliqués). Certains modules des collègues ne figurent pas dans cette archive, notamment campagnes, articles, catégories ; leurs liens peuvent ne pas fonctionner. Cette copie ne constitue pas une version finale de tout le site.
1. Extraire dans `C:\xampp\htdocs\BloodLink_test` (le dossier doit contenir init.php).
2. Démarrer Apache et MySQL. Sauvegarder la base existante ; pour isoler les tests, créer une base `bloodlink_module3_test`, importer une copie de `database/bloodlink.sql` en remplaçant dans la copie les instructions CREATE DATABASE et USE `bloodlink` par `bloodlink_module3_test`. Ne pas réimporter sur la base de travail des collègues.
3. Copier `config.local.example.php` en `config.local.php`, régler `name` sur `bloodlink_module3_test` et les identifiants MySQL locaux. Ne jamais publier ce fichier.
4. Ouvrir `http://localhost/BloodLink_test/Views/front/connexion.php`, utiliser le compte admin de démonstration indiqué dans README.md (admin@bloodlink.tn / Admin@1234).
5. Sponsors : `http://localhost/BloodLink_test/Views/back/sponsors/liste_sponsors.php` ; contrats : `http://localhost/BloodLink_test/Views/back/contrats/liste_contrats.php` ; public : `http://localhost/BloodLink_test/Views/front/partenaires.php`.
6. Voir `TESTS.md` pour les scénarios de validation. Aucun test MySQL/XAMPP n'a été effectué dans l'environnement de préparation.

## Intégration GitHub
La documentation initiale du ZIP attribue ce module à Wael : confirmer la nouvelle répartition avant de modifier les fichiers. Ne pas pousser la copie complète de test. Le ZIP du module ne contient que Models, Controllers, Views du module et docs/module3. Vérifier les chemins sur le main actuel : si les fichiers sont déjà à la racine, déposer le contenu du ZIP à la racine de la branche ; s'ils restent sous BloodLink_wael_bali, coordonner d'abord leur déplacement (ne pas créer de doublons). La navbar appartient à un autre membre : demander son accord pour ajouter, dans `Views/front/partials/navbar.php`, le lien suivant (déjà ajouté dans la copie locale de test, volontairement absent du ZIP du module) :

```php
<a class="<?= navActive('partenaires.php') ?>" href="<?= e(front('partenaires.php')) ?>">Partenaires</a>
```

Propositions de commits significatifs (faire réellement les groupes de changements séparément, sans falsifier l'historique) :
1. `feat(module3): renforcer les validations sponsor et contrat` – Models, Controllers et formulaires.
2. `feat(module3): suivre les expirations et les partenaires publics` – listes, page publique, suppression protégée. Les Controllers contiennent déjà les méthodes requises.
3. `docs(module3): documenter les règles métier et les tests` – docs/module3.
Créer une Pull Request vers main, vérifier Files changed, demander une revue si nécessaire, puis fusionner après accord du groupe. Aucun push, merge ou changement de Project Board n'a été effectué ici.

## Présentation orale
« Mon module gère deux entités liées : sponsors et contrats. J'utilise PDO pour les quatre opérations CRUD et les jointures SQL. Le Back Office est réservé aux administrateurs ; le Front Office affiche les partenaires dont le contrat est valide. J'ai ajouté des contrôles de saisie, une règle empêchant les doublons de contrat, la détection des expirations et un suivi des échéances à 30 jours. »
