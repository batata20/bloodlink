<?php
/**
 * Lecture et validation des filtres de recherche (partagée par centres.php et api_centres.php).
 * Toute valeur inconnue est ignorée : le serveur ne fait jamais confiance à l'URL.
 */
function lireFiltresCentres(array $get)
{
    $texte = fn($cle) => isset($get[$cle]) && is_scalar($get[$cle]) ? trim((string) $get[$cle]) : '';

    $filtres = [
        'adresse' => filter_var($texte('adresse'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null,
        'region' => array_key_exists($texte('region'), labels()['region']) ? $texte('region') : null,
        'q' => mb_substr($texte('q'), 0, 60),
        'groupe' => array_key_exists($texte('groupe'), labels()['blood']) ? $texte('groupe') : null,
        'postal_code' => preg_match('/^[0-9]{4}$/', $texte('cp')) ? $texte('cp') : null,
    ];
    $lat = $texte('lat');
    $lng = $texte('lng');
    if (is_numeric($lat) && is_numeric($lng) && abs($lat) <= 90 && abs($lng) <= 180) {
        $filtres['lat'] = (float) $lat;
        $filtres['lng'] = (float) $lng;
    }
    // limite : nombre maximal de centres renvoyés (3 = les 3 plus proches, 1 = le plus proche), 1 à 100
    $limite = filter_var($texte('limite'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
    if ($limite) {
        $filtres['limite'] = $limite;
    }
    return $filtres;
}

/**
 * Résultats de la recherche. Renvoie [centres, message, reference].
 * - Sans position GPS/adresse mais avec une limite, la zone choisie (adresse, code postal, région)
 *   sert de point de référence : on obtient quand même « les N centres les plus proches ».
 * - Si l'adresse choisie n'a aucun centre validé, on propose les 3 centres les plus proches de son chef-lieu.
 */
function rechercheAvecRepli(CentreC $cc, array $filtres)
{
    $reference = null;
    if (!empty($filtres['limite'])) {
        if (isset($filtres['lat'], $filtres['lng'])) {
            $reference = ['lat' => $filtres['lat'], 'lng' => $filtres['lng'], 'label' => 'votre position'];
        } elseif ($reference = $cc->pointReference($filtres)) {
            $filtres['lat'] = $reference['lat'];
            $filtres['lng'] = $reference['lng'];
        }
    }
    $selection = $filtres;
    if (!empty($filtres['limite'])) {
        // Mode « les plus proches » : adresse, code postal et région servent de point de départ
        // (voir pointReference) et non de restriction, pour toujours proposer les centres les plus proches.
        $selection['adresse'] = $selection['region'] = $selection['postal_code'] = null;
    }
    $centres = $cc->rechercherCentres($selection);
    if ($centres) {
        $n = count($centres);
        if (!empty($filtres['limite'])) {
            $message = $reference
                ? ($n === 1 ? 'Le centre le plus proche' : 'Les ' . $n . ' centres les plus proches') . ' (distance à vol d’oiseau depuis : ' . $reference['label'] . ')'
                : 'Les ' . $n . ' centres les mieux adaptés à vos informations';
        } else {
            $message = $n . ' centre(s) trouvé(s)';
        }
        return [$centres, $message, $reference];
    }
    $seulAdresse = $filtres['adresse'] && !$filtres['region'] && !$filtres['postal_code']
        && $filtres['q'] === '' && !isset($filtres['lat']);
    if ($seulAdresse) {
        $adresseId = (new AdresseC())->getAdresse($filtres['adresse']);
        if ($adresseId && $adresseId['latitude'] !== null && $adresseId['longitude'] !== null) {
            $proches = $cc->centresProches($adresseId['latitude'], $adresseId['longitude'], 3, $filtres['groupe']);
            if ($proches) {
                return [$proches, 'Aucun centre ne correspond à ' . $adresseId['name'] . '. Voici les centres les plus proches de cette adresse :', $reference];
            }
        }
    }
    return [[], 'Aucun centre ne correspond à votre recherche.', $reference];
}
