# Module 7 – Gestion des utilisateurs

Architecture MVC du cours : `Models/User.php` (données) · `Controllers/UserC.php` (SQL PDO, validation, règles métier) · `Controllers/AuthC.php` (sessions, rôles, CSRF) · `Views/back/utilisateurs/` et `Views/front/` (HTML).

## Fonctionnalités et fichiers

| Fonctionnalité | Fichier(s) |
|---|---|
| Consulter, rechercher, trier, paginer, **filtrer par rôle / statut** | `Views/back/utilisateurs/liste_utilisateurs.php` |
| **Ajouter** un compte (admin) | `ajouter_utilisateur.php` + `_form_utilisateur.php` |
| **Modifier** nom, e-mail, mot de passe (optionnel), rôle, centre, statut | `modifier_utilisateur.php` + `_form_utilisateur.php` |
| **Activer / désactiver** un compte | `statut_utilisateur.php` |
| Supprimer | `supprimer_utilisateur.php` |
| Inscription (rôle forcé à `user`) | `Views/front/inscription.php`, `AuthC::register()` |
| Connexion (message générique, statut vérifié, anti force brute) | `Views/front/connexion.php`, `AuthC::login()` |
| Modifier son profil (mot de passe actuel exigé) | `Views/front/modifier_profil.php`, `AuthC::modifierProfil()` |
| Changer son mot de passe | `Views/front/changer_mot_de_passe.php`, `AuthC::changerMotDePasse()` |
| Mot de passe oublié → lien à usage unique (1 h) | `mot_de_passe_oublie.php`, `reinitialiser_mot_de_passe.php`, `AuthC::demanderReinitialisation()` / `reinitialiserMotDePasse()` |

## Rôles et autorisations

| Rôle | Accès |
|---|---|
| `user` (donneur) | Front Office, son compte, ses réservations |
| `centre` | Back Office limité à son centre : besoins, campagnes, réservations |
| `admin` | Tout le Back Office, dont les comptes |

Chaque page sensible commence par `AuthC::requireRole()` / `requireStaff()` / `requireAuth()`. Ces gardiens **relisent le compte en base** (`AuthC::synchroniserSession()`, une fois par requête) : un compte supprimé ou désactivé est déconnecté immédiatement, un changement de rôle s'applique à la requête suivante.

## Règles métier

- Mot de passe : 8 à 72 caractères, au moins une lettre et un chiffre (inscription, changement, réinitialisation, création par l'admin).
- Nom d'utilisateur : 3 à 50 caractères (`A-Z a-z 0-9 _ -`) ; e-mail valide ; les deux sont uniques.
- Un compte `centre` doit être rattaché à un centre existant ; pour les autres rôles `centre_id` est remis à `NULL` (pas de rattachement périmé).
- Un administrateur ne peut pas se rétrograder, se désactiver ; le dernier administrateur actif ne peut être ni rétrogradé, ni désactivé (`UserC::erreurGarde()`). L'administrateur peut bannir ou supprimer n'importe quel compte, sauf le sien.
- Mot de passe oublié : la réponse est identique que l'e-mail existe ou non ; 3 demandes maximum par 15 minutes ; seul le hachage SHA-256 du jeton est stocké ; le jeton est supprimé après usage.
- Connexion : 5 échecs en 15 minutes (même e-mail, même IP) bloquent les tentatives suivantes (`login_attempts`).

## Tests manuels conseillés

1. Admin : *Comptes utilisateurs* → **+ Ajouter** un donneur, puis un compte `centre` sans centre (refusé) puis avec un centre.
2. Filtrer par rôle `Centre` et par statut `Désactivés`.
3. Désactiver le donneur, essayer de se connecter avec : message « compte désactivé ». Le réactiver.
4. Connecté en donneur dans un onglet, rétrograder / désactiver ce compte depuis l'admin, recharger *Mon compte* : déconnexion immédiate.
5. Admin : tenter de modifier son propre rôle ou de se désactiver : refusé. Son propre compte n'a ni bouton Bannir ni Supprimer ; une requête forgée est refusée.
6. Donneur : *Modifier mon profil* (avec mauvais puis bon mot de passe actuel), *Changer mon mot de passe*.
7. *Mot de passe oublié ?* → ouvrir le lien affiché, choisir un nouveau mot de passe, rouvrir le même lien : « invalide ou expiré ».
8. 6 mauvais mots de passe de suite pour un même e-mail : « Trop de tentatives échouées ».
