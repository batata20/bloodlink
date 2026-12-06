-- Vérification en lecture seule de la relation Centre (1,1) Adresse.
USE adresse_et_centre11;

-- Résultat attendu : 0 centre sans adresse.
SELECT COUNT(*) AS centres_sans_adresse
FROM centres c
LEFT JOIN adresses a ON a.id = c.adresse_id
WHERE a.id IS NULL;

-- Résultat attendu : 0 adresse sans centre.
SELECT COUNT(*) AS adresses_sans_centre
FROM adresses a
LEFT JOIN centres c ON c.adresse_id = a.id
WHERE c.id IS NULL;

-- Résultat attendu : aucune ligne (une adresse ne peut pas être partagée).
SELECT adresse_id, COUNT(*) AS nombre_centres
FROM centres
GROUP BY adresse_id
HAVING COUNT(*) > 1;

-- Vérifier que les garde-fous SQL sont installés. Résultat attendu : 3 triggers.
SELECT TRIGGER_NAME
FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA = DATABASE()
  AND TRIGGER_NAME IN (
    'trg_adresses_insert_liee',
    'trg_centres_delete_lie',
    'trg_centres_update_adresse'
  )
ORDER BY TRIGGER_NAME;
