# Plan de tests Suivi 2

Statut de livraison : syntaxe PHP vérifiée ; tests fonctionnels MySQL à réaliser localement. Utiliser une base de test isolée.

| Test | Action | Résultat attendu |
|---|---|---|
| Sponsor C/R | Ajouter « Sponsor Démo 3 », e-mail valide | Sponsor visible dans la liste |
| Sponsor U | Modifier téléphone | Nouvelle valeur enregistrée |
| Sponsor validation | Nom vide, e-mail invalide, nom dupliqué | Refus et message |
| Contrat C/R | Créer un contrat actif couvrant aujourd'hui pour Sponsor Démo 3, référence unique et montant 1200.50 | Contrat visible avec nom du sponsor |
| Contrat U | Modifier le montant | Valeur modifiée dans la liste |
| Contrat unique | Tenter un deuxième contrat pour ce sponsor | Sponsor absent des choix, refus côté PHP si POST forcé |
| Référence unique | Tenter la même référence avec un autre sponsor | Refus |
| Dates | Fin avant début ou actif avec début futur | Refus |
| Montant | -1, 10.123, 100000000 | Refus |
| Front Office | Chercher Sponsor Démo 3 | Visible uniquement durant un contrat actif, sans montant/e-mail/téléphone |
| Expiration | Créer un contrat de test ancien avec statut active directement dans la base de test | Affiché expiré, absent du Front Office ; le bouton enregistre expired |
| Alerte | Contrat actif dont la fin est dans 10 jours | Indication et compteur d'échéances |
| Suppression liée | Tenter de supprimer Sponsor Démo 3 alors que le contrat existe | Refus, les deux lignes subsistent |
| Contrat D | Supprimer le contrat après confirmation | Contrat absent |
| Sponsor D | Supprimer Sponsor Démo 3 | Sponsor absent |
| Permissions | Ouvrir une page admin en donneur, envoyer POST sans CSRF | Accès refusé ou opération non réalisée |

Ne cocher un test comme réussi dans le Project Board qu'après l'avoir exécuté. Ne pas utiliser de données personnelles réelles pour les tests.
