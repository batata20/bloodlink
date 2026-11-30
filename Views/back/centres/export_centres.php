<?php
// Une autre « vue » du même contrôleur : export CSV (Chapitre 6 : réutilisabilité du MVC).
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/CentreC.php';

AuthC::requireRole('admin');

$gov = (int) ($_GET['gouvernorat'] ?? 0) ?: null;
$statut = (string) ($_GET['statut'] ?? '');
$statut = array_key_exists($statut, labels()['centre']) ? $statut : null;
$centres = (new CentreC())->listeCentres($gov, $statut);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="centres_' . date('Y-m-d') . '.csv"');

// Neutralise les formules : une cellule commençant par = + - @ serait exécutée par un tableur.
$sur = fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;

$sortie = fopen('php://output', 'w');
fwrite($sortie, "\xEF\xBB\xBF"); // BOM : accents corrects dans Excel
fputcsv($sortie, ['Nom', 'Gouvernorat', 'Adresse', 'Téléphone', 'E-mail', 'Capacité/jour', 'Ouverture', 'Fermeture', 'Statut'], ';', '"', '');
foreach ($centres as $c) {
    fputcsv($sortie, array_map($sur, [
        $c['name'], $c['gouvernorat'], $c['address'], $c['phone'], $c['email'], $c['capacity'],
        substr($c['opening_time'], 0, 5), substr($c['closing_time'], 0, 5), labels()['centre'][$c['status']] ?? $c['status'],
    ]), ';', '"', '');
}
fclose($sortie);
