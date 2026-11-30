<?php
/**
 * Lecture et validation des filtres de recherche (partagée par centres.php et api_centres.php).
 * Toute valeur inconnue est ignorée : le serveur ne fait jamais confiance à l'URL.
 */
function lireFiltresCentres(array $get)
{
    $texte = fn($cle) => isset($get[$cle]) && is_scalar($get[$cle]) ? trim((string) $get[$cle]) : '';

    $filtres = [
        'gouvernorat' => (int) $texte('gov') ?: null,
        'region' => array_key_exists($texte('region'), labels()['region']) ? $texte('region') : null,
        'q' => mb_substr($texte('q'), 0, 60),
        'groupe' => array_key_exists($texte('groupe'), labels()['blood']) ? $texte('groupe') : null,
    ];
    $lat = $texte('lat');
    $lng = $texte('lng');
    if (is_numeric($lat) && is_numeric($lng) && abs($lat) <= 90 && abs($lng) <= 180) {
        $filtres['lat'] = (float) $lat;
        $filtres['lng'] = (float) $lng;
    }
    return $filtres;
}

/**
 * Résultats de la recherche. Si le gouvernorat choisi n'a aucun centre validé, on propose les
 * 3 centres les plus proches de son chef-lieu. Renvoie [centres, message].
 */
function rechercheAvecRepli(CentreC $cc, array $filtres)
{
    $centres = $cc->rechercherCentres($filtres);
    if ($centres) {
        return [$centres, count($centres) . ' centre(s) trouvé(s)'];
    }
    $seulGouvernorat = $filtres['gouvernorat'] && !$filtres['region'] && $filtres['q'] === '';
    if ($seulGouvernorat) {
        $gov = (new GouvernoratC())->getGouvernorat($filtres['gouvernorat']);
        if ($gov && $gov['latitude'] !== null && $gov['longitude'] !== null) {
            $proches = $cc->centresProches($gov['latitude'], $gov['longitude'], 3, $filtres['groupe']);
            if ($proches) {
                return [$proches, 'Aucun centre ne correspond à ' . $gov['name'] . '. Voici les plus proches de ce gouvernorat :'];
            }
        }
    }
    return [[], 'Aucun centre ne correspond à votre recherche.'];
}
