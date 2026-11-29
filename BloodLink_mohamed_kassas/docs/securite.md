# Sessions et sécurité PHP (workshop UP WEB 2026-2027)

| Exigence | Où dans BloodLink |
|---|---|
| Table `users` (username, email, password, role ENUM) | `database/bloodlink.sql` (rôles `user`, `centre`, `admin`) |
| Connexion PDO Singleton, `ERRMODE_EXCEPTION`, vraies requêtes préparées | `config.php` |
| MVC : logique dans les contrôleurs, HTML dans les vues | `Controllers/`, `Models/`, `Views/` |
| Inscription : validation serveur, `password_hash()`, rôle forcé à `user` | `AuthC::register()` |
| Connexion : `password_verify()`, message générique, `session_regenerate_id(true)` | `AuthC::login()` |
| Déconnexion : vider `$_SESSION`, supprimer le cookie, `session_destroy()` | `AuthC::logout()` (appelée par POST + CSRF) |
| `requireAuth()` / `requireRole()` → 403 sur chaque page sensible | gardiens `AuthC::require*()` en tête de chaque vue protégée |
| Cookie `HttpOnly` + `SameSite=Lax`, expiration après 30 min | `init.php` |
| Injection SQL | requêtes préparées partout (`prepare` / `execute`) |
| XSS | `e()` (htmlspecialchars) sur toute valeur affichée ; JS : `textContent` |
| CSRF | `csrf_field()` + `AuthC::validCsrf()` (`hash_equals`) sur tous les formulaires POST |
| En-têtes `X-Frame-Options`, `nosniff`, `Referrer-Policy`, CSP | `init.php` |
| `session.cookie_secure` | activé automatiquement par `init.php` dès que la requête est en HTTPS |
| Rôle et statut re-vérifiés (pas seulement à la connexion) | `AuthC::synchroniserSession()`, appelée par `requireAuth()` / `requireRole()` / `requireStaff()` : compte supprimé ou désactivé = déconnexion, rôle relu en base |
| Force brute | `login_attempts` : 5 échecs en 15 min (même e-mail et IP) bloquent la connexion ; mot de passe factice vérifié si l'e-mail est inconnu |
| Mot de passe oublié | jeton aléatoire 256 bits, hachage SHA-256 en base, validité 1 h, usage unique, réponse identique que l'e-mail existe ou non |
| Auto-verrouillage admin | `UserC::erreurGarde()` : pas de rétrogradation / désactivation / suppression de soi-même ni du dernier admin actif |
| Dossiers `Controllers`, `Models`, `database`, `storage` | `.htaccess` « Require all denied » (Apache) |

## Tests à faire chez vous

1. Connexion `donneur@bloodlink.tn` / `Donneur@1234` → `Views/front/mon_compte.php`.
2. Connexion `admin@bloodlink.tn` / `Admin@1234` → `Views/back/tableau_de_bord.php`.
3. Connecté en donneur, ouvrir `Views/back/tableau_de_bord.php` → **403**. Déconnecté → redirection vers la connexion.
4. Compte `centre` : `Views/back/centres/liste_centres.php` → **403** (réservé à l'admin) ; ses besoins, campagnes et réservations sont limités à son centre.
5. Connexion avec `' OR '1'='1` dans l'e-mail → échec (requête préparée).
6. Supprimer le champ caché `csrf_token` (F12) puis envoyer un formulaire → « Jeton de sécurité invalide ».
7. Poster un commentaire `<script>alert(1)</script>` → affiché en texte brut, sans popup.
8. Désactiver un compte depuis l'admin pendant qu'il est connecté : sa prochaine page protégée le renvoie à la connexion.
9. Six mots de passe faux de suite pour le même e-mail : « Trop de tentatives échouées ».
10. Mot de passe oublié : le lien fonctionne une seule fois et expire après 1 h.

## Limites connues

- Les autres sessions d'un compte ne sont pas coupées explicitement après un changement de mot de passe (le stockage de session par défaut de PHP ne le permet pas) ; la désactivation du compte, elle, coupe l'accès à la requête suivante.
- En démonstration, `show_reset_link` affiche le lien de réinitialisation à l'écran (il révèle donc l'existence du compte) : mettre `false` en production et configurer `send_mail`.
