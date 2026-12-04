import { translate } from './language.js';

function element(tag, cls, value) {
    const n = document.createElement(tag);
    if (cls) n.className = cls;
    if (value !== undefined) n.textContent = value;
    return n;
}
function link(cls, url, label) {
    const a = element('a', cls, label);
    a.href = url;
    return a;
}
function currentLocale() {
    return ({fr:'fr-FR', en:'en-US', ar:'ar'})[document.documentElement.lang] || 'fr-FR';
}
function creerCarte(c, index, tous, mode) {
    const card = element('article', 'card need-card');
    if (mode && mode.nearest) card.classList.add('nearest-card');
    const title = element('h3');
    if (mode && mode.nearest && mode.numbered) title.append(element('span', 'rank-badge', String(index + 1)), ' ');
    title.append(link('', c.detail_url, c.name));
    const detail = element('p', 'muted');
    detail.append(`${c.address} · ${c.postal_code || ''}`, element('br'),
        `${translate('phone')}: ${c.phone}`, element('br'),
        `${translate('hours')}: ${c.horaires}`);
    const states = element('p');
    states.append(element('span', `badge ${c.ouvert ? 'badge-validated' : 'badge-suspended'}`,
        c.ouvert ? translate('open_now') : translate('closed_now')));
    if (c.distance !== null && c.distance !== undefined) {
        states.append(' ', element('span', 'badge badge-user',
            `${Number(c.distance).toLocaleString(currentLocale(), {minimumFractionDigits:1, maximumFractionDigits:1})} km · ${translate('straight_line')}`));
    }
    if (c.route) {
        states.append(' ', element('span', 'badge badge-route',
            `${Number(c.route.km).toLocaleString(currentLocale(), {minimumFractionDigits:1, maximumFractionDigits:1})} km · ${c.route.min} min · ${translate('by_road')}`));
    }
    if (c.position_approx) states.append(' ', element('span', 'badge badge-suspended', translate('approx_position')));
    card.append(element('div', 'badge-blood', '+'), title, detail, states);
    if (c.groupes && c.groupes.length) card.append(element('p', 'muted', translate('can_help') + c.groupes.join(', ')));
    const actions = element('p');
    actions.append(link('btn btn-secondary', c.detail_url, translate('view_centre')));
    if (c.latitude !== null && c.longitude !== null) {
        const onMap = element('button', 'btn btn-primary', translate('see_on_map'));
        onMap.type = 'button';
        onMap.addEventListener('click', () => { if (window.focusBloodlinkCentre) window.focusBloodlinkCentre(c.id); });
        actions.append(' ', onMap);
    }
    if (c.reserve_url) actions.append(' ', link('btn btn-primary', c.reserve_url, translate('book')));
    card.append(actions);
    return card;
}

/** Distance par la route (trajet voiture) via le service public OSRM ; échec silencieux. */
async function trajetRoutier(from, c) {
    const url = `https://router.project-osrm.org/route/v1/driving/${from.lng},${from.lat};${c.longitude},${c.latitude}?overview=false`;
    const response = await fetch(url, {headers:{Accept:'application/json'}});
    if (!response.ok) throw new Error('OSRM HTTP ' + response.status);
    const data = await response.json();
    if (data.code !== 'Ok' || !data.routes.length) throw new Error('OSRM ' + data.code);
    return {km: data.routes[0].distance / 1000, min: Math.max(1, Math.round(data.routes[0].duration / 60))};
}

/** Géocode une adresse saisie (Nominatim / OpenStreetMap) -> {lat, lng, label} ou null. */
async function geocoder(address) {
    const query = new URLSearchParams({format:'jsonv2', limit:'1', countrycodes:'tn', q:address + ', Tunisia'});
    const response = await fetch(`https://nominatim.openstreetmap.org/search?${query}`, {headers:{'Accept':'application/json'}});
    if (!response.ok) throw new Error('Geocoding HTTP ' + response.status);
    const results = await response.json();
    if (!results.length) return null;
    return {lat:Number(results[0].lat).toFixed(6), lng:Number(results[0].lon).toFixed(6), label:results[0].display_name};
}

/**
 * Page Centres. Trois modes d'affichage sous la carte :
 *  - 'idle'   : aucun filtre -> carte seule (tous les centres), pas de liste ;
 *  - 'filter' : « Filtrer » -> les 3 centres les plus proches selon les informations saisies
 *               (adresse, code postal, région, groupe sanguin, nom) ;
 *  - 'near'   : « Près de moi » (géolocalisation) -> le centre le plus proche.
 */
export function initCentres() {
    const form = document.getElementById('form-centres');
    const list = document.getElementById('liste-centres');
    const info = document.getElementById('info-centres');
    if (!form || !list || !info) return;

    const NEAREST = 3;
    const addressInput = document.getElementById('adresse-distance');
    const addressButton = document.getElementById('btn-distance-adresse');
    const nearButton = document.getElementById('btn-proximite');
    const nearestBox = document.getElementById('bloc-proches');
    const showAllButton = document.getElementById('btn-voir-tous');
    const hint = document.getElementById('aide-resultats');

    let mode = 'idle';
    let gps = null;            // position donnée par la géolocalisation
    let addressPos = null;     // position issue de l'adresse saisie {lat, lng, label}
    let addressText = '';      // texte déjà géocodé (évite de rappeler Nominatim)
    let showAll = false;
    let requestNo = 0;
    let delay = null;

    function filtresRemplis() {
        const f = form.elements;
        return ['q', 'cp', 'region', 'groupe'].some(n => f[n] && f[n].value.trim() !== '' && f[n].value !== 'unknown')
            || (addressInput && addressInput.value.trim().length >= 4);
    }

    function titre() {
        if (showAll) return translate('all_by_distance');
        return mode === 'near' ? translate('nearest_one_title') : translate('nearest_filter_title');
    }

    function afficher(centres, reference) {
        const hasRef = !!reference;
        const view = {nearest: mode !== 'idle' && !showAll, numbered: hasRef};
        if (window.clearBloodlinkUserPosition) window.clearBloodlinkUserPosition();
        if (reference && window.setBloodlinkUserPosition) {
            window.setBloodlinkUserPosition(reference.lat, reference.lng, reference.label);
        }
        list.replaceChildren(...(mode === 'idle' ? [] : centres.map((c, i, all) => creerCarte(c, i, all, view))));
        if (window.updateBloodlinkMap) window.updateBloodlinkMap(centres, {nearest: view.nearest && hasRef});
        if (nearestBox) {
            nearestBox.hidden = mode === 'idle';
            const t = document.getElementById('titre-proches');
            if (t) t.textContent = titre();
        }
        if (hint) hint.hidden = mode !== 'idle';
        if (showAllButton) showAllButton.textContent = showAll ? translate('show_nearest') : translate('show_all');
    }

    // Trajet routier (OSRM) des centres affichés en mode proximité ; mise à jour quand les réponses arrivent.
    async function ajouterTrajets(centres, reference, id) {
        if (!reference || mode === 'idle' || showAll) return;
        const from = {lat: reference.lat, lng: reference.lng};
        await Promise.allSettled(centres.slice(0, NEAREST).map(async c => {
            if (c.latitude === null || c.longitude === null) return;
            c.route = await trajetRoutier(from, c);
        }));
        if (id === requestNo && centres.some(c => c.route)) afficher(centres, reference);
    }

    // Adresse tapée -> position (géocodage une seule fois par texte).
    async function positionDeLAdresse() {
        const text = addressInput ? addressInput.value.trim() : '';
        if (text.length < 4) return null;
        if (text === addressText && addressPos) return addressPos;
        info.textContent = translate('address_searching');
        try {
            const found = await geocoder(text);
            if (!found) { info.textContent = translate('address_not_found'); return null; }
            addressPos = found;
            addressText = text;
            return addressPos;
        } catch (err) {
            console.error(err);
            info.textContent = translate('geocoding_error');
            return null;
        }
    }

    async function load() {
        const id = ++requestNo;
        const params = new URLSearchParams();
        let reference = null;

        if (mode === 'near') {
            // Près de moi : seul le groupe sanguin est conservé, le centre le plus proche est renvoyé.
            if (form.elements.groupe && form.elements.groupe.value) params.set('groupe', form.elements.groupe.value);
            params.set('lat', gps.lat);
            params.set('lng', gps.lng);
            if (!showAll) params.set('limite', 1);
            reference = {lat: Number(gps.lat), lng: Number(gps.lng), label: translate('your_position')};
        } else {
            new FormData(form).forEach((v, k) => { if (String(v).trim() !== '') params.set(k, v); });
            if (!filtresRemplis()) {
                mode = 'idle';
            } else {
                mode = 'filter';
                const pos = (await positionDeLAdresse()) || gps;   // adresse saisie > GPS > zone (serveur)
                if (id !== requestNo) return;
                if (pos) {
                    params.set('lat', pos.lat);
                    params.set('lng', pos.lng);
                    reference = {lat: Number(pos.lat), lng: Number(pos.lng), label: pos.label || translate('your_position')};
                }
                if (!showAll) params.set('limite', NEAREST);
            }
        }

        const urlParams = new URLSearchParams();
        new FormData(form).forEach((v, k) => { if (String(v).trim() !== '') urlParams.set(k, v); });
        list.classList.add('loading');
        try {
            const response = await fetch(`${form.dataset.api}?${params}`, {headers:{Accept:'application/json'}});
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const data = await response.json();
            if (id !== requestNo) return;
            // zone déduite par le serveur (code postal / région) quand aucune position n'est connue
            if (!reference && data.reference && mode !== 'idle') {
                reference = {lat: Number(data.reference.lat), lng: Number(data.reference.lng), label: data.reference.label};
            }
            afficher(data.centres, reference);
            info.textContent = mode === 'idle' ? data.message
                : (data.centres.length ? data.message : translate('no_result'));
            history.replaceState(null, '', urlParams.toString() ? `?${urlParams}` : location.pathname);
            ajouterTrajets(data.centres, reference, id);
        } catch (err) {
            if (id === requestNo) info.textContent = translate('load_error');
            console.error(err);
        } finally {
            if (id === requestNo) list.classList.remove('loading');
        }
    }

    // « Filtrer » (et changement d'un menu) : 3 centres les plus proches selon les informations saisies.
    function filtrer() { if (mode === 'near') { mode = 'filter'; } showAll = false; load(); }
    form.addEventListener('submit', e => { e.preventDefault(); filtrer(); });
    form.querySelectorAll('select').forEach(s => s.addEventListener('change', filtrer));
    ['q', 'cp'].forEach(name => {
        if (form.elements[name]) form.elements[name].addEventListener('input', () => {
            clearTimeout(delay);
            delay = setTimeout(filtrer, 450);
        });
    });
    if (nearButton) nearButton.dataset.label = nearButton.textContent;

    document.addEventListener('bloodlink:languagechange', () => { if (mode !== 'idle') load(); });
    if (showAllButton) showAllButton.addEventListener('click', () => { showAll = !showAll; load(); });

    // « Près de moi » : géolocalisation -> le centre le plus proche.
    if (nearButton) {
        nearButton.hidden = false;
        nearButton.addEventListener('click', () => {
            if (!('geolocation' in navigator)) {
                info.textContent = translate('geo_unsupported');
                return;
            }
            info.textContent = translate('locating');
            nearButton.disabled = true;
            navigator.geolocation.getCurrentPosition(result => {
                gps = {lat: result.coords.latitude.toFixed(6), lng: result.coords.longitude.toFixed(6)};
                mode = 'near';
                showAll = false;
                nearButton.disabled = false;
                nearButton.textContent = translate('near_me_done');
                load();
            }, () => {
                info.textContent = translate('location_error');
                nearButton.disabled = false;
            }, {enableHighAccuracy:true, timeout:12000, maximumAge:60000});
        });
    }

    // « Calculer les distances » : même résultat que « Filtrer », à partir de l'adresse saisie.
    if (addressButton && addressInput) {
        addressButton.addEventListener('click', async () => {
            if (addressInput.value.trim().length < 4) {
                info.textContent = translate('address_required');
                addressInput.focus();
                return;
            }
            addressButton.disabled = true;
            try { filtrer(); await new Promise(r => setTimeout(r, 400)); } finally { addressButton.disabled = false; }
        });
        addressInput.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); filtrer(); } });
    }

    // Page rechargée avec des filtres dans l'URL : on rejoue la recherche pour retrouver l'affichage.
    if (filtresRemplis()) { mode = 'filter'; load(); }
}
