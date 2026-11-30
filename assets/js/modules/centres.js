// Recherche dynamique des centres : fetch + async/await (Chap. 5), DOM (Chap. 3), événements (Chap. 4).

function element(balise, classe, texte) {
    const noeud = document.createElement(balise);
    if (classe) noeud.className = classe;
    if (texte !== undefined) noeud.textContent = texte; // textContent : aucune injection HTML possible
    return noeud;
}

function lien(classe, url, texte) {
    const a = element('a', classe, texte);
    a.href = url;
    return a;
}

function creerCarte(c) {
    const carte = element('article', 'card need-card');

    const titre = element('h3');
    titre.append(lien('', c.detail_url, c.name));

    const detail = element('p', 'muted');
    detail.append(`${c.gouvernorat} · ${c.address}`, element('br'), `Tél. ${c.phone}`, element('br'), `Horaires : ${c.horaires}`);

    const etats = element('p');
    etats.append(element('span', `badge ${c.ouvert ? 'badge-validated' : 'badge-suspended'}`,
        c.ouvert ? 'Ouvert à cette heure' : 'Fermé à cette heure'));
    if (c.distance !== null) {
        etats.append(' ', element('span', 'badge badge-user', `${c.distance.toLocaleString('fr-FR', { minimumFractionDigits: 1 })} km`));
    }

    carte.append(element('div', 'badge-blood', '+'), titre, detail, etats);
    if (c.groupes.length) {
        carte.append(element('p', 'muted', `Vous pouvez aider : ${c.groupes.join(', ')}`));
    }

    const actions = element('p');
    actions.append(lien('btn btn-secondary', c.detail_url, 'Voir le centre'));
    if (c.reserve_url) {
        actions.append(' ', lien('btn btn-primary', c.reserve_url, 'Réserver'));
    }
    carte.append(actions);
    return carte;
}

export function initCentres() {
    const formulaire = document.getElementById('form-centres');
    const liste = document.getElementById('liste-centres');
    const info = document.getElementById('info-centres');
    if (!formulaire || !liste || !info) return;

    let position = null;      // gardée en mémoire seulement, jamais écrite dans l'adresse de la page
    let numeroRequete = 0;
    let attente = null;

    async function charger() {
        const numero = ++numeroRequete;
        const parametres = new URLSearchParams(new FormData(formulaire));
        const adresse = parametres.toString();
        if (position) {
            parametres.set('lat', position.lat);
            parametres.set('lng', position.lng);
        }
        liste.classList.add('loading');
        try {
            const reponse = await fetch(`${formulaire.dataset.api}?${parametres}`, { headers: { Accept: 'application/json' } });
            if (!reponse.ok) throw new Error(`HTTP ${reponse.status}`);
            const donnees = await reponse.json();
            if (numero !== numeroRequete) return; // une recherche plus récente est partie

            liste.replaceChildren(...donnees.centres.map(creerCarte));
            info.textContent = donnees.message;
            history.replaceState(null, '', `?${adresse}`);
        } catch (erreur) {
            if (numero === numeroRequete) info.textContent = 'Chargement impossible, réessayez.';
            console.error(erreur);
        } finally {
            if (numero === numeroRequete) liste.classList.remove('loading');
        }
    }

    formulaire.addEventListener('submit', (event) => {
        event.preventDefault();
        charger();
    });
    formulaire.querySelectorAll('select').forEach((s) => s.addEventListener('change', charger));

    // On attend 300 ms après la dernière frappe avant de lancer la recherche
    formulaire.elements.q.addEventListener('input', () => {
        clearTimeout(attente);
        attente = setTimeout(charger, 300);
    });

    const bouton = document.getElementById('btn-proximite');
    if (bouton && 'geolocation' in navigator) {
        bouton.hidden = false;
        bouton.addEventListener('click', () => {
            info.textContent = 'Recherche de votre position…';
            navigator.geolocation.getCurrentPosition(
                (resultat) => {
                    // 3 décimales (environ 100 m) suffisent
                    position = { lat: resultat.coords.latitude.toFixed(3), lng: resultat.coords.longitude.toFixed(3) };
                    bouton.textContent = 'Près de moi ✓';
                    charger();
                },
                () => { info.textContent = 'Position indisponible : choisissez votre gouvernorat.'; },
                { timeout: 10000 }
            );
        });
    }
}
