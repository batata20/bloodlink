<?php
// API JSON utilisée par assets/js/modules/centres.js (fetch + async/await, Chapitre 5).
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../controllers/CentreC.php';
require_once __DIR__ . '/_filtres_centres.php';

header('Content-Type: application/json; charset=utf-8');

[$centres, $message, $reference] = rechercheAvecRepli(new CentreC(), lireFiltresCentres($_GET));

$liste = [];
foreach ($centres as $c) {
    $liste[] = [
        'id' => (int) $c['id'],
        'name' => $c['name'],
        'address' => $c['address'],
        'postal_code' => $c['postal_code'] ?? null,
        'latitude' => $c['latitude'],
        'longitude' => $c['longitude'],
        'phone' => $c['phone'],
        'horaires' => substr($c['opening_time'], 0, 5) . ' – ' . substr($c['closing_time'], 0, 5),
        'ouvert' => $c['ouvert'],
        'ville' => $c['adresse'],
        'distance' => $c['distance'],
        'position_approx' => (bool) $c['position_approx'],
        'groupes' => $c['groupes_compatibles'],
        'detail_url' => front('centre.php?id=' . (int) $c['id']),
        'reserve_url' => null,
    ];
}
echo json_encode(['message' => $message, 'reference' => $reference, 'centres' => $liste], JSON_UNESCAPED_UNICODE);
