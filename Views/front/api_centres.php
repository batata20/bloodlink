<?php
// API JSON utilisée par assets/js/modules/centres.js (fetch + async/await, Chapitre 5).
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/CentreC.php';
require_once __DIR__ . '/_filtres_centres.php';

header('Content-Type: application/json; charset=utf-8');

[$centres, $message] = rechercheAvecRepli(new CentreC(), lireFiltresCentres($_GET));
$reservation = is_file(__DIR__ . '/reserver.php');

$liste = [];
foreach ($centres as $c) {
    $liste[] = [
        'name' => $c['name'],
        'gouvernorat' => $c['gouvernorat'],
        'address' => $c['address'],
        'phone' => $c['phone'],
        'horaires' => substr($c['opening_time'], 0, 5) . ' – ' . substr($c['closing_time'], 0, 5),
        'ouvert' => $c['ouvert'],
        'distance' => $c['distance'],
        'groupes' => $c['groupes_compatibles'],
        'detail_url' => front('centre.php?id=' . (int) $c['id']),
        'reserve_url' => $reservation ? front('reserver.php?centre=' . (int) $c['id']) : null,
    ];
}
echo json_encode(['message' => $message, 'centres' => $liste], JSON_UNESCAPED_UNICODE);
