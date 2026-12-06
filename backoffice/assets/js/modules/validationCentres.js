// Règles métiers de saisie du module « Centres et adresses ».
// validation.js contrôle déjà les champs obligatoires, l'e-mail et les longueurs ;
// ce module ajoute les règles propres aux centres. Le serveur (PHP) revérifie tout.

import { afficher } from './validation.js';

const REGEX_NOM_ADRESSE = /^\p{L}[\p{L} '\-]{2,79}$/u;
const REGEX_CODE = /^[0-9]{4}$/;
const REGEX_TELEPHONE = /^[234579]\d{7}$/;
const REGEX_DECIMAL = /^-?\d+([.,]\d+)?$/;

function minutes(heure) {
    const [h, m] = heure.split(':').map(Number);
    return h * 60 + m;
}

function coordonnee(form, champ, autreNom, min, max, nom) {
    const valeur = champ.value.trim();
    const autre = form.elements[autreNom].value.trim();
    if (valeur === '') {
        return autre === '' ? '' : `${nom} : saisissez la latitude ET la longitude (ou aucune des deux).`;
    }
    const nombre = Number(valeur.replace(',', '.'));
    if (!REGEX_DECIMAL.test(valeur) || nombre < min || nombre > max) {
        return `${nom} : valeur entre ${min} et ${max} (territoire tunisien).`;
    }
    return '';
}

// Une règle par nom de champ. Elle renvoie le message d'erreur, ou '' si la valeur est correcte.
const REGLES = {
    centre: {
        name: (v) => (v && (v.length < 5 || !/\p{L}/u.test(v)) ? 'Nom : 5 caractères minimum, dont des lettres.' : ''),
        address: (v) => (v && v.length < 5 ? 'Adresse : 5 caractères minimum.' : ''),
        phone: (v) => {
            const chiffres = v.replace(/[\s.\-()]/g, '').replace(/^(\+216|00216)/, '');
            return v && !REGEX_TELEPHONE.test(chiffres) ? 'Téléphone : numéro tunisien à 8 chiffres (ex. 71 234 567).' : '';
        },
        capacity: (v) => (v && (!/^\d+$/.test(v) || Number(v) < 1 || Number(v) > 500)
            ? 'Capacité : nombre entier entre 1 et 500.' : ''),
        closing_time: (v, champ, form) => {
            const ouverture = form.elements.opening_time.value;
            return v && ouverture && minutes(v) - minutes(ouverture) < 120
                ? "Fermeture : au moins 2 heures après l'ouverture." : '';
        },
        latitude: (v, champ, form) => coordonnee(form, champ, 'longitude', 30.2, 37.6, 'Latitude du centre'),
        longitude: (v, champ, form) => coordonnee(form, champ, 'latitude', 7.5, 11.6, 'Longitude du centre'),
        adresse_name: (v) => (v && (v.length < 5 || v.length > 80) ? 'Adresse physique : 5 à 80 caractères.' : ''),
        code: (v) => (v && !REGEX_CODE.test(v) ? 'Code postal : exactement 4 chiffres.' : ''),
        adresse_latitude: (v, champ, form) => coordonnee(form, champ, 'adresse_longitude', 30.2, 37.6, 'Latitude de l’adresse'),
        adresse_longitude: (v, champ, form) => coordonnee(form, champ, 'adresse_latitude', 7.5, 11.6, 'Longitude de l’adresse'),
    },
    adresse: {
        name: (v) => (v && (v.length < 5 || v.length > 80)
            ? 'Adresse physique : 5 à 80 caractères.' : ''),
        code: (v) => (v && !REGEX_CODE.test(v) ? 'Code postal : exactement 4 chiffres (ex. 1008).' : ''),
        latitude: (v, champ, form) => coordonnee(form, champ, 'longitude', 30.2, 37.6, 'Latitude'),
        longitude: (v, champ, form) => coordonnee(form, champ, 'latitude', 7.5, 11.6, 'Longitude'),
    },
};

// Champs liés : modifier le premier oblige à revérifier le second.
const LIES = { opening_time: 'closing_time', latitude: 'longitude', longitude: 'latitude', adresse_latitude: 'adresse_longitude', adresse_longitude: 'adresse_latitude' };

export function initValidationCentres() {
    document.querySelectorAll('form[data-metier]').forEach((form) => {
        const regles = REGLES[form.dataset.metier];
        if (!regles) return;

        function verifier(champ) {
            const texte = regles[champ.name](champ.value.trim(), champ, form);
            if (texte) {
                afficher(champ, texte);
                champ.dataset.erreurMetier = '1';
                return false;
            }
            // on n'efface que nos propres messages, pas ceux de validation.js (« obligatoire »)
            if (champ.dataset.erreurMetier) {
                delete champ.dataset.erreurMetier;
                if (!(champ.required && champ.value.trim() === '')) afficher(champ, '');
            }
            return true;
        }

        const champs = Object.keys(regles).map((nom) => form.elements[nom]).filter(Boolean);
        champs.forEach((champ) => {
            champ.addEventListener('blur', () => verifier(champ));
            champ.addEventListener('input', () => {
                if (champ.dataset.erreurMetier || champ.classList.contains('is-invalid')) verifier(champ);
            });
        });

        Object.entries(LIES).forEach(([source, cible]) => {
            const a = form.elements[source];
            const b = form.elements[cible];
            if (a && b && regles[cible]) {
                a.addEventListener('input', () => { if (b.value !== '' || b.dataset.erreurMetier) verifier(b); });
            }
        });

        form.addEventListener('submit', (event) => {
            const resultats = champs.map(verifier);
            if (resultats.includes(false)) {
                if (!event.defaultPrevented) champs[resultats.indexOf(false)].focus();
                event.preventDefault();
            }
        });
    });
}
