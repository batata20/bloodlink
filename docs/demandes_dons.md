# Modules « Demandes de sang » et « Dons »

Deux nouvelles entités, construites comme les autres modules (MVC du cours PDO – CRUD : une table = un modèle = un contrôleur).

## Demandes de sang (`blood_requests`)
Un utilisateur connecté publie une demande : **sujet**, **type de sang**, **quantité** (poches), **statut** (En attente, En cours, Satisfaite, Annulée) et **situation et informations** (texte libre : patient, hôpital, délai, contact).

## Dons (`donations`)
Un donneur choisit de donner du **sang** (type de sang + quantité en poches) ou de l'**argent** (montant en DT, enregistré comme promesse : aucun paiement en ligne), avec une **description** et la **visibilité** de ses informations (le formulaire affiche les champs correspondant au type choisi, `assets/js/modules/don_type.js`) :
- `public` : son nom et son téléphone sont affichés ;
- `private` : le don est affiché mais le donneur reste **anonyme**. Le filtrage est fait dans la requête SQL de `DonationC::donationsPubliques()` (`CASE WHEN visibility = 'public'`) : nom et téléphone ne sortent jamais de la base pour un don privé.

L'administrateur voit toujours l'identité dans le Back Office (modération).

## Fichiers
| Couche | Fichiers |
|---|---|
| Base | `database/bloodlink.sql` (tables + démo), `database/migration_demandes_dons.sql` puis `migration_dons_argent.sql` (base existante) |
| Modèles | `Models/BloodRequest.php`, `Models/Donation.php` |
| Contrôleurs | `Controllers/BloodRequestC.php`, `Controllers/DonationC.php` |
| Front | `Views/front/demandes.php`, `ajouter_demande.php`, `modifier_demande.php`, `supprimer_demande.php`, `dons.php`, `ajouter_don.php`, `modifier_don.php`, `supprimer_don.php`, `partials/carte_demande.php`, `carte_don.php`, `form_demande.php`, `form_don.php` |
| Back | `Views/back/demandes/*` (staff : admin + centre), `Views/back/dons/*` (admin) |
| Fichiers partagés modifiés | `helpers.php` (labels `request`, `visibility`, `donation_kind`), `assets/js/app.js`, `Views/front/partials/navbar.php`, `Views/back/partials/sidebar.php`, `assets/css/style.css`, `assets/css/admin.css` |

## Droits
| Page | Accès |
|---|---|
| Lire les demandes / dons | tout le monde |
| Ajouter | utilisateur connecté |
| Modifier / supprimer (Front) | **uniquement le propriétaire** (sinon 404) |
| Back Office demandes | admin et centre |
| Back Office dons | admin |

Sécurité : requêtes préparées PDO, jeton CSRF sur chaque formulaire, échappement `e()`, validation serveur (`valider()`) en plus de la validation JavaScript existante (`data-validate`).

## Installation
Nouvelle base : importer `database/bloodlink.sql`. Base existante : exécuter `database/migration_demandes_dons.sql` puis `database/migration_dons_argent.sql`, chacun une seule fois.
