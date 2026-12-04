// Carte Leaflet des centres : marqueurs, 3 centres les plus proches (numérotés + lignes + distances),
// zoom automatique sur ces centres et sur la position de l'utilisateur.
import { translate } from './language.js';

function safe(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, ch =>
        ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
}
function km(value) {
    return Number(value).toLocaleString('fr-FR', {minimumFractionDigits:1, maximumFractionDigits:1}) + ' km';
}
function coordonnees(c) {
    if (c.latitude === null || c.longitude === null || c.latitude === '' || c.longitude === '') return null;
    const lat = Number(c.latitude), lng = Number(c.longitude);
    if (!Number.isFinite(lat) || !Number.isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) return null;
    return [lat, lng];
}

export function initCarte() {
    const container = document.getElementById('carte-centres');
    const errorBox = document.getElementById('map-error');
    if (!container) return;
    if (!window.L) {
        if (errorBox) errorBox.textContent = 'La bibliothèque cartographique ne s’est pas chargée. Vérifiez votre connexion Internet puis actualisez la page.';
        container.innerHTML = '<div class="map-fallback">Carte indisponible : vérifiez la connexion Internet et rechargez la page.</div>';
        return;
    }

    const map = L.map(container, {scrollWheelZoom: true}).setView([34.0, 9.5], 6);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>'
    }).addTo(map);

    const centreLayer = L.featureGroup().addTo(map);
    const markers = new Map();           // id du centre -> marqueur
    let userMarker = null;
    let userPosition = null;
    let userLabel = '';
    let lastRows = [];
    let lastOptions = {};

    function popupHtml(c, rang) {
        let html = '<strong>' + (rang ? rang + '. ' : '') + safe(c.name) + '</strong><br>' + safe(c.address) +
            (c.postal_code ? ' · ' + safe(c.postal_code) : '') + (c.phone ? '<br>' + safe(c.phone) : '');
        if (c.distance !== null && c.distance !== undefined && c.distance !== '') {
            html += '<br><strong>' + safe(translate('straight_line')) + ' :</strong> ' + safe(km(c.distance));
        }
        if (c.route) {
            html += '<br><strong>' + safe(translate('by_road')) + ' :</strong> ' + safe(km(c.route.km)) + ' · ' + safe(c.route.min) + ' min';
        }
        if (c.position_approx) html += '<br><em>' + safe(translate('approx_position')) + '</em>';
        return html;
    }

    function render(rows, options) {
        lastRows = rows || [];
        lastOptions = options || {};
        const nearest = !!lastOptions.nearest && !!userPosition;
        centreLayer.clearLayers();
        markers.clear();
        const bounds = [];

        lastRows.forEach(function (c, i) {
            const pos = coordonnees(c);
            if (!pos) return;
            const rang = nearest ? i + 1 : 0;
            const opts = {title: c.name};
            if (nearest) {
                opts.icon = L.divIcon({
                    className: 'rank-marker',
                    html: '<span>' + rang + '</span>',
                    iconSize: [34, 34], iconAnchor: [17, 17], popupAnchor: [0, -18]
                });
                opts.zIndexOffset = 1000 - i;
            }
            const marker = L.marker(pos, opts).addTo(centreLayer).bindPopup(popupHtml(c, rang));
            if (nearest) {
                const label = safe(c.name) + (c.distance != null ? ' — <b>' + safe(km(c.distance)) + '</b>' : '');
                marker.bindTooltip(label, {permanent: true, direction: 'right', offset: [18, 0], className: 'rank-label'});
                L.polyline([[userPosition.lat, userPosition.lng], pos], {
                    color: '#B5333F', weight: 3, opacity: .75, dashArray: '8 8'
                }).addTo(centreLayer);
            }
            markers.set(Number(c.id), marker);
            bounds.push(pos);
        });

        if (userMarker) { map.removeLayer(userMarker); userMarker = null; }
        if (userPosition) {
            userMarker = L.marker([userPosition.lat, userPosition.lng], {
                title: userLabel || translate('your_position'),
                icon: L.divIcon({className: 'user-map-marker', html: '<span></span>', iconSize: [22, 22], iconAnchor: [11, 11]}),
                zIndexOffset: 2000
            }).addTo(map).bindPopup('<strong>' + safe(userLabel || translate('your_position')) + '</strong>');
            bounds.push([userPosition.lat, userPosition.lng]);
        }

        // Zoom automatique : les 3 centres + la position de l'utilisateur remplissent la carte.
        if (bounds.length > 1) map.fitBounds(bounds, {padding: [60, 60], maxZoom: nearest ? 14 : 12});
        else if (bounds.length === 1) map.setView(bounds[0], 13);
        else map.setView([34.0, 9.5], 6);
        setTimeout(function () { map.invalidateSize(); }, 200);

        if (nearest && lastRows.length) {
            const first = markers.get(Number(lastRows[0].id));
            if (first) setTimeout(function () { first.openPopup(); }, 450);
        }
    }

    // --- API globale utilisée par centres.js ---
    window.updateBloodlinkMap = render;
    // Définit le point de départ (GPS, adresse saisie ou zone choisie). Pas de rendu : updateBloodlinkMap suit.
    window.setBloodlinkUserPosition = function (lat, lng, label) {
        userPosition = {lat: Number(lat), lng: Number(lng)};
        userLabel = label || '';
    };
    window.clearBloodlinkUserPosition = function () {
        userPosition = null;
        userLabel = '';
    };
    // Agrandit la carte sur un centre (bouton « Voir sur la carte »).
    window.focusBloodlinkCentre = function (id) {
        const marker = markers.get(Number(id));
        if (!marker) return;
        container.scrollIntoView({behavior: 'smooth', block: 'center'});
        map.flyTo(marker.getLatLng(), 16, {duration: .8});
        setTimeout(function () { marker.openPopup(); }, 900);
    };

    let initial = [];
    try { initial = JSON.parse(document.getElementById('centres-initiaux')?.textContent || '[]'); } catch (e) { initial = []; }
    render(initial, {});
    setTimeout(function () { map.invalidateSize(); }, 500);
    window.addEventListener('resize', function () { map.invalidateSize(); });
}
