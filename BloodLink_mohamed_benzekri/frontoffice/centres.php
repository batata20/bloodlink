<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../controllers/CentreC.php';
require_once __DIR__ . '/_filtres_centres.php';

$filtres = lireFiltresCentres($_GET);
// Filtre rempli (adresse, code postal, région, groupe sanguin, texte) : on n'affiche que les 3 centres
// les plus proches sous la carte. Sans filtre : la carte montre tous les centres, la liste reste vide.
$filtreActif = $filtres['q'] !== '' || $filtres['postal_code'] || $filtres['region'] || $filtres['groupe'] || $filtres['adresse'];
if ($filtreActif) {
    $filtres['limite'] = 3;
}
[$centres, $message] = rechercheAvecRepli(new CentreC(), $filtres);

$titre = 'Centres de collecte | BloodLink';
require_once __DIR__ . '/partials/head.php';
?>
<?php
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <section class="wrap section">
        <h1 data-i18n="centres_title">Centres de collecte</h1>
        <p data-i18n="centres_intro">Recherchez un centre par nom, adresse ou code postal, puis localisez-le sur la carte.</p>

        <form class="filters" id="form-centres" method="GET" action="centres.php" data-api="api_centres.php" novalidate>
            <input type="search" name="q" value="<?= e($filtres['q']) ?>" maxlength="60" placeholder="Nom ou adresse" aria-label="Nom ou adresse" data-i18n-placeholder="search_placeholder">
            <input type="text" name="cp" value="<?= e($filtres['postal_code'] ?? '') ?>" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" placeholder="Code postal" aria-label="Code postal" data-i18n-placeholder="postal_placeholder">
            <select name="region" aria-label="Région" data-i18n-aria="region">
                <option value="" data-i18n="all_regions">Toutes les régions</option>
                <?php foreach (labels()['region'] as $k => $texte): ?>
                    <option value="<?= e($k) ?>" <?= $filtres['region'] === $k ? 'selected' : '' ?>><?= e($texte) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="groupe" aria-label="Mon groupe sanguin" data-i18n-aria="blood_group">
                <option value="" data-i18n="blood_group">Mon groupe sanguin</option>
                <option value="unknown" <?= ($_GET['groupe'] ?? '') === 'unknown' ? 'selected' : '' ?> data-i18n="unknown_blood">Je ne sais pas</option>
                <?php foreach (labels()['blood'] as $k => $texte): ?>
                    <option value="<?= e($k) ?>" <?= $filtres['groupe'] === $k ? 'selected' : '' ?>><?= e($texte) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-secondary" type="submit" data-i18n="filter">Filtrer</button>
            <button class="btn btn-primary" type="button" id="btn-proximite" hidden data-i18n="near_me">Près de moi</button>
        </form>
        <div class="address-distance">
            <label for="adresse-distance" data-i18n="address_distance_label">Votre adresse pour calculer les distances</label>
            <div class="address-distance-row">
                <input type="search" id="adresse-distance" placeholder="Ex. : Avenue Habib Bourguiba, Tunis" data-i18n-placeholder="address_distance_placeholder" autocomplete="street-address">
                <button class="btn btn-secondary" type="button" id="btn-distance-adresse" data-i18n="calculate_distance">Calculer les distances</button>
            </div>
            <p class="muted" data-i18n="address_distance_help">Saisissez votre adresse puis cliquez sur le bouton. Votre adresse est localisée pour calculer la distance à vol d'oiseau vers chaque centre.</p>
        </div>

        <h2 class="map-heading" data-i18n="map_title">Carte des centres de collecte</h2>
        <p class="muted" data-i18n="map_help">Les marqueurs indiquent les centres. Cliquez sur un marqueur pour voir ses informations et sa distance.</p>
        <p id="info-centres" class="muted" role="status" aria-live="polite"><?= e($message) ?></p>
        <p id="map-error" class="map-error" role="status" aria-live="polite"></p>
        <div id="carte-centres" class="centres-map" role="application" aria-label="Carte interactive des centres de collecte">
            <div class="map-loading" data-i18n="map_loading">Chargement de la carte…</div>
        </div>

        <!-- Résultats SOUS la carte : 3 centres les plus proches (Filtrer) ou le plus proche (Près de moi) -->
        <div id="bloc-proches" class="nearest-box" <?= $filtreActif ? '' : 'hidden' ?>>
            <h2 id="titre-proches" data-i18n="nearest_filter_title">Les 3 centres les plus proches selon vos informations</h2>
            <button class="btn btn-secondary" type="button" id="btn-voir-tous" data-i18n="show_all">Afficher tous les centres</button>
        </div>
        <p id="aide-resultats" class="muted" <?= $filtreActif ? 'hidden' : '' ?> data-i18n="results_hint">Remplissez vos informations puis cliquez sur « Filtrer », ou cliquez sur « Près de moi » : les centres les plus proches s’afficheront ici, sous la carte.</p>
        <div class="grid" id="liste-centres">
            <?php if ($filtreActif) { foreach ($centres as $c) { require __DIR__ . '/partials/carte_centre.php'; } } ?>
        </div>
    </section>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin="anonymous"></script>
<script type="application/json" id="centres-initiaux"><?= json_encode(array_map(function ($c) {
    return [
        'id' => (int) $c['id'],
        'name' => $c['name'],
        'address' => $c['address'],
        'postal_code' => $c['postal_code'] ?? '',
        'phone' => $c['phone'] ?? '',
        'latitude' => $c['latitude'],
        'longitude' => $c['longitude'],
        'distance' => $c['distance'] ?? null,
        'position_approx' => (bool) ($c['position_approx'] ?? false),
    ];
}, $centres), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
<?php require_once __DIR__ . '/partials/scripts.php';
