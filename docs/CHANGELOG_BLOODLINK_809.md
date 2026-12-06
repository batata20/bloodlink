# BloodLink 809 — correction de la relation Centre–Adresse

Cette version conserve l'architecture MVC, les modèles, les contrôleurs, les vues, les fonctionnalités Front Office et Back Office ainsi que les autres modules de BloodLink 808.

## Modifications ciblées

- Création d'une adresse physique automatiquement avec chaque nouveau centre, dans une seule transaction PDO.
- Annulation de toute la transaction si l'insertion de l'adresse ou du centre échoue.
- Désactivation de la création autonome d'une adresse.
- Modification de l'adresse physique depuis le formulaire de modification du centre, dans une transaction.
- Suppression de l'adresse dépendante avec son centre, uniquement si les règles métiers autorisent la suppression du centre.
- Conservation des contraintes SQL `centres.adresse_id NOT NULL`, `UNIQUE (centres.adresse_id)` et de la clé étrangère vers `adresses.id`.
- Ajout d'un script SQL de vérification des centres sans adresse, des adresses sans centre et des adresses partagées.

## Installation / mise à jour

1. Faire une sauvegarde de la base de données avant toute opération.
2. Pour une installation neuve, importer `database/adresse et centre11.sql`.
3. Pour une base déjà utilisée, ne pas réimporter directement le fichier SQL. Vérifier la structure et les données existantes, puis appliquer une migration contrôlée.
4. Après installation, exécuter `docs/verification_relation_centre_adresse.sql`. Les trois contrôles doivent retourner zéro ligne / zéro occurrence comme indiqué dans le fichier.

## Portée de la cardinalité

La base garantit qu'un centre référence une adresse existante et qu'une adresse ne peut être partagée par plusieurs centres. La participation obligatoire de chaque adresse à un centre est maintenue par les opérations applicatives transactionnelles : une adresse est créée avec son centre et supprimée avec lui. Le script de vérification permet de détecter toute insertion manuelle qui contournerait ce flux.


## Correctifs de préparation à l'installation locale

- Migration SQL rendue réimportable : seuls les centres encore liés à une ancienne ligne de ville sont migrés.
- Ajout conditionnel des contraintes SQL pour éviter les erreurs de contrainte déjà existante.
- Ajout de triggers qui bloquent les insertions d'adresses autonomes, les suppressions directes de centres et les changements directs de `adresse_id`.
- Synchronisation du contrôleur `CentreC` avec les triggers au moyen d'une variable de session réinitialisée avant validation ou annulation de la transaction.
- Retrait du fichier local des identifiants administrateur de l'archive ; le compte est créé localement avec `config/definir-admin.php`.
