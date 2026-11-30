# Module 2 : Centres et gouvernorats

Jointure : **Centre N --- 1 Gouvernorat** (`centres.gouvernorat_id` → `gouvernorats.id`).

## 1. CRUD des deux entités

| Opération | Gouvernorat (`GouvernoratC`) | Centre (`CentreC`) |
|---|---|---|
| Create | `addGouvernorat()` | `addCentre()` |
| Read | `listeGouvernorats()`, `getGouvernorat()` | `listeCentres()`, `getCentre()` |
| Update | `updateGouvernorat()` | `updateCentre()`, `changerStatut()` |
| Delete | `deleteGouvernorat()` | `deleteCentre()` |
| Contrôle de saisie | `valider()` | `valider()` |

La table `needs` (besoins en sang), attribuée au module 2 dans le README, garde son CRUD d'origine. Elle alimente les fonctions avancées.

## 2. Les jointures

| Méthode | Jointure | Rôle |
|---|---|---|
| `listeCentres()` | INNER JOIN | chaque centre avec le nom de son gouvernorat |
| `afficherCentres($id)` | INNER JOIN | atelier du chapitre 7 (Genre/Album devient Gouvernorat/Centre) |
| `listeGouvernorats()` | LEFT JOIN + COUNT | affiche aussi les gouvernorats sans centre |
| `tableauCouverture()` | 2 LEFT JOIN + sous-requête | statistiques par gouvernorat |
| `rechercherCentres()` | INNER JOIN | recherche du Front Office |
| `besoinsCompatibles()` | INNER JOIN needs/centres | recommandation selon le groupe sanguin |

**Choix à justifier : `ON DELETE RESTRICT`.** Le cours montre `ON DELETE CASCADE`. Ici, supprimer un gouvernorat
avec CASCADE effacerait ses centres, puis leurs besoins, campagnes et réservations. On garde `ON UPDATE CASCADE`,
et la suppression est refusée (en PHP avec un message clair, et par la base). `needs` utilise bien `ON DELETE CASCADE` :
un besoin n'a aucun sens sans son centre.

## 3. Règles métiers simples (implémentées)

### Gouvernorat
1. Nom : 3 à 80 caractères (lettres, espaces, apostrophes, tirets), unique.
2. Code : 3 lettres, unique, mis en majuscules (codes internes au projet).
3. Région : une des 7 régions de la liste.
4. 24 gouvernorats au maximum.
5. GPS : latitude et longitude ensemble (ou aucune), en Tunisie (contrôle par rectangle approximatif).
6. Suppression interdite si des centres y sont rattachés.

### Centre
1. Nom : 5 à 120 caractères, avec des lettres, unique.
2. Adresse obligatoire.
3. Téléphone tunisien à 8 chiffres, unique ; `+216 22.333.444` est enregistré `22 333 444`.
4. E-mail valide et unique.
5. Capacité : 1 à 500 donneurs par jour.
6. Au moins 2 heures entre l'ouverture et la fermeture (même journée).
7. Gouvernorat existant.
8. Un nouveau centre est toujours « En attente », même si la requête est falsifiée.
9. Le statut ne se modifie pas par le formulaire : seulement par `changerStatut()`.

### Cycle de vie
`En attente → Validé ⇄ Suspendu`

- **Valider** exige un dossier complet : adresse, téléphone, e-mail, GPS.
- Un centre validé ne peut pas redevenir incomplet.
- **Suspendre** est refusé s'il reste des réservations à venir (en attente ou confirmées).
- **Supprimer** est refusé si le centre a des réservations, des campagnes ou des comptes du personnel.

## 4. Règles métiers avancées (valeur ajoutée)

| Fonction | Principe | Où la voir | Utile ensuite pour |
|---|---|---|---|
| Indice de tension | ratio = poches demandées / capacité par jour. Critique : urgent ET ratio ≥ 1 ; Tendu : l'un des deux ; Non couvert : aucun centre validé | `couverture.php`, liste des gouvernorats | campagnes (où organiser une collecte), notifications |
| Compatibilité sanguine | à partir du groupe du donneur ; score = somme (poids d'urgence 3/2/1 × poches) | `centres.php` | utilisateurs (`blood_group`), notifications ciblées |
| Centres les plus proches | formule de Haversine (vol d'oiseau, pas la route) | bouton « Près de moi » | réservations |
| Repli automatique | gouvernorat sans centre : 3 centres les plus proches de son chef-lieu | `centres.php?gov=4` | réservations |
| Ouvert à cette heure | heure de Tunis comparée aux horaires | cartes et fiche | réservations |
| Capacité restante | `placesRestantes($idCentre, $date)` | méthode prête, pas encore branchée | **réservations (module 5)** |
| Export CSV | même contrôleur, autre vue | liste des centres | rapports |
| Recherche instantanée | `fetch` + `async/await`, API JSON ; le formulaire marche aussi sans JavaScript | `centres.php` | — |

### Proposition pour le responsable du module 5
Dans `Views/front/reserver.php`, après `$erreurs = $rc->validerDemande($choisi, $date);` :

```php
if (!$erreurs && $cc->placesRestantes($choisi, $date) <= 0) {
    $erreurs[] = 'Ce centre est complet à cette date.';
}
```
Je ne l'ai pas ajouté : ce fichier appartient à un autre membre. Limite : deux réservations envoyées au même instant
peuvent dépasser la capacité (il faudrait une transaction avec verrou).

### Limites à connaître
- La compatibilité concerne les globules rouges et reste indicative ; elle ne remplace pas l'avis médical.
- Les jours de fermeture et les jours fériés ne sont pas gérés.
- Les coordonnées de démonstration sont approximatives et les e-mails (`@example.com`) sont fictifs.
- « Près de moi » demande l'autorisation du navigateur et fonctionne sur `localhost` ou en HTTPS.
- La position (arrondie) est envoyée à l'API ; elle n'est pas enregistrée en base ni écrite dans l'adresse de la page,
  mais elle peut apparaître dans les journaux du serveur web.

## 5. Validation des formulaires : deux niveaux
- **JavaScript** : `validation.js` (champs obligatoires, e-mail, longueurs) et `validationCentres.js`
  (expressions régulières, horaires, GPS). `addEventListener` et `preventDefault()`. Les formulaires sont en
  `novalidate` : le contrôle n'est pas laissé au HTML5.
- **PHP** : `valider()` refait tous les contrôles et vérifie en plus l'unicité en base. Le JavaScript peut être désactivé.

## 6. Correspondance avec le cours

| Cours | Dans le module |
|---|---|
| Chap. 6 PHP : `config::getConnexion()`, Singleton | `config.php` |
| MVC : Modèle sans SQL, Vue sans PDO, Contrôleur sans affichage | `Models/`, `Controllers/`, `Views/` |
| `prepare` / `execute` / `bindValue` / `fetch` / `fetchAll` / `rowCount` | `CentreC`, `GouvernoratC` |
| `try / catch`, `error_log` | méthodes qui interrogent la base |
| Chap. 7 PHP : INNER JOIN, LEFT JOIN, atelier | section 2 |
| JS : DOM, `createElement`, `classList`, `textContent` | `centres.js` |
| JS : événements `submit`, `input`, `blur`, `change` | `validationCentres.js` |
| JS : `fetch`, `async/await`, `try/catch/finally` | `centres.js` |
| JS : modules ES6 | `app.js` |

**Au-delà des chapitres fournis** (à relire avant la séance) : jeton CSRF et rôles (déjà dans le projet), `usort`,
géolocalisation du navigateur, formule de Haversine, export CSV avec `fputcsv`.

## 7. Questions probables du professeur
1. **Pourquoi une sous-requête dans `tableauCouverture()` ?** Joindre directement `needs` répète la ligne d'un centre
   pour chacun de ses besoins : `SUM(capacity)` serait multipliée.
2. **Pourquoi LEFT JOIN, et pourquoi `status = 'validated'` dans le `ON` ?** Dans un `WHERE`, la condition éliminerait
   les gouvernorats sans centre validé.
3. **Pourquoi valider en PHP si le JavaScript le fait ?** La requête peut être envoyée sans passer par la page.
4. **Comment évitez-vous l'injection SQL ?** Requêtes préparées ; le seul nom de colonne concaténé vient d'une liste blanche.
5. **Pourquoi `textContent` et pas `innerHTML` ?** Les données de la base ne sont jamais interprétées comme du HTML.

## 8. Scénario de démonstration (5 minutes)
1. Back Office > Gouvernorats : montrer la tension, essayer de supprimer Tunis (refus).
2. « Centres par gouvernorat » : choisir Sfax (jointure).
3. Ajouter un centre avec des erreurs (JavaScript), puis correctement : il est « En attente ».
4. Cliquer « Valider » sans e-mail ni GPS (refus), compléter, valider.
5. Essayer de supprimer Charles Nicolle (refus dans le projet complet).
6. Front : choisir le gouvernorat Ariana (centres proches), puis le groupe O-, puis « Près de moi ».
7. Ouvrir la page de tension.
