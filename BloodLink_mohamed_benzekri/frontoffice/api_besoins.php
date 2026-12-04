<?php

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../controllers/NeedC.php';

header('Content-Type: application/json; charset=utf-8');

$groupes = array_keys(labels()['blood']);
$groupe  = in_array($_GET['blood'] ?? '', $groupes, true) ? $_GET['blood'] : null;
$adresseId     = filter_input(INPUT_GET, 'adresse', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

$reponse = [];
foreach ((new NeedC())->besoinsFiltres($groupe, $adresseId) as $n) {
    $reponse[] = [
        'centre'        => $n['centre'],
        'adresse'   => $n['adresse'],
        'blood_group'   => $n['blood_group'],
        'quantity'      => (int) $n['quantity'],
        'urgency'       => $n['urgency'],
        'urgency_label' => labels()['urgency'][$n['urgency']] ?? $n['urgency'],
        'reserve_url'   => front('centre.php?id=' . (int) $n['centre_id']),
    ];
}
echo json_encode($reponse, JSON_UNESCAPED_UNICODE);
