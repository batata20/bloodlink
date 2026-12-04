const REGEX_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function message(champ) {
    const nom = champ.dataset.label || champ.name || 'Ce champ';
    const valeur = champ.value.trim();

    if (champ.required && valeur === '') {
        return `${nom} est obligatoire.`;
    }
    if (valeur === '') return '';

    if (champ.type === 'email' && !REGEX_EMAIL.test(valeur)) {
        return `${nom} : adresse e-mail invalide.`;
    }
    if (champ.minLength > 0 && valeur.length < champ.minLength) {
        return `${nom} : ${champ.minLength} caractères minimum.`;
    }
    if (champ.maxLength > 0 && valeur.length > champ.maxLength) {
        return `${nom} : ${champ.maxLength} caractères maximum.`;
    }
    if (champ.pattern && !new RegExp(`^(?:${champ.pattern})$`).test(valeur)) {
        return `${nom} : ${champ.dataset.patternMessage || 'format invalide'}.`;
    }
    if (champ.type === 'date' && champ.min && valeur < champ.min) {
        return `${nom} : la date est trop proche.`;
    }
    if (champ.type === 'date' && champ.max && valeur > champ.max) {
        return `${nom} : la date est trop lointaine.`;
    }
    if (champ.type === 'number' && champ.min !== '' && Number(valeur) < Number(champ.min)) {
        return `${nom} : valeur minimale ${champ.min}.`;
    }
    if (champ.dataset.match) {
        const autre = champ.form.querySelector(champ.dataset.match);
        if (autre && autre.value !== champ.value) {
            return 'Les mots de passe ne correspondent pas.';
        }
    }
    return '';
}

export function afficher(champ, texte) {
    let zone = champ.parentElement.querySelector(`.field-error[data-for="${champ.id}"]`);
    if (!texte) {
        zone?.remove();
        champ.classList.remove('is-invalid');
        champ.removeAttribute('aria-invalid');
        return;
    }
    if (!zone) {
        zone = document.createElement('small');
        zone.className = 'field-error';
        zone.dataset.for = champ.id;
        zone.setAttribute('role', 'alert');
        champ.insertAdjacentElement('afterend', zone);
    }
    zone.textContent = texte;
    champ.classList.add('is-invalid');
    champ.setAttribute('aria-invalid', 'true');
}

function verifier(champ) {
    const texte = message(champ);
    afficher(champ, texte);
    return texte === '';
}

function compteur(champ) {
    const cible = document.querySelector(champ.dataset.counter);
    if (!cible) return;
    const maj = () => { cible.textContent = `${champ.value.length} / ${champ.maxLength}`; };
    champ.addEventListener('input', maj);
    maj();
}

/* ------------------------------------------------------------------
 * Messages renvoyés par le serveur (mot de passe incorrect, e-mail déjà
 * utilisé, trop de tentatives...). Le PHP ne produit plus de HTML d'erreur :
 * il transmet les messages dans data-server-errors / data-server-success,
 * et c'est ce module qui les affiche, sous le champ concerné ou en bandeau.
 * ------------------------------------------------------------------ */

// Associe un message serveur au champ concerné (ordre = priorité).
const REGLES_SERVEUR = [
    { motif: /téléphone invalide/i, champs: ['phone'] },
    { motif: /groupe sanguin/i, champs: ['blood_group'] },
    { motif: /mot de passe actuel/i, champs: ['current_password'] },
    { motif: /e-mail ou mot de passe incorrect/i, champs: ['password'], aussiMarquer: ['email'] },
    { motif: /ne correspondent pas/i, champs: ['password_confirm'] },
    { motif: /e-mail ou ce nom est déjà utilisé/i, champs: ['email'], aussiMarquer: ['username'] },
    { motif: /adresse e-mail|e-mail/i, champs: ['email'] },
    { motif: /^le nom |nom d'utilisateur/i, champs: ['username'] },
    { motif: /mot de passe/i, champs: ['password'] },
];

function bandeau(form, texte, type) {
    const zone = document.createElement('div');
    zone.className = `alert alert-${type} js-alert`;
    zone.setAttribute('role', type === 'error' ? 'alert' : 'status');
    zone.textContent = texte;
    form.insertAdjacentElement('afterbegin', zone);
    return zone;
}

function champsDe(form, ids) {
    return ids.map((id) => form.querySelector(`#${id}`)).filter(Boolean);
}

function afficherMessagesServeur(form) {
    let premier = null;

    if (form.dataset.serverSuccess) {
        bandeau(form, form.dataset.serverSuccess, 'success');
    }

    let erreurs = [];
    try {
        erreurs = JSON.parse(form.dataset.serverErrors || '[]');
    } catch (e) {
        erreurs = [];
    }

    erreurs.forEach((texte) => {
        const regle = REGLES_SERVEUR.find((r) => r.motif.test(texte));
        const cibles = regle ? champsDe(form, regle.champs) : [];

        if (!cibles.length) {
            // Erreur générale (jeton, trop de tentatives, compte désactivé...)
            bandeau(form, texte, 'error');
            return;
        }
        const champ = cibles[0];
        const existant = form.querySelector(`.field-error[data-for="${champ.id}"]`);
        // plusieurs erreurs sur un même champ : on les met à la suite
        afficher(champ, existant ? `${existant.textContent} ${texte}` : texte);
        champ.dataset.serveur = '1';
        champ.dataset.valeurServeur = champ.value;
        premier = premier || champ;

        (regle.aussiMarquer ? champsDe(form, regle.aussiMarquer) : []).forEach((autre) => {
            autre.classList.add('is-invalid');
            autre.setAttribute('aria-invalid', 'true');
        });
    });

    if (premier) premier.focus();
}

export function initValidation() {
    document.querySelectorAll('form[data-validate]').forEach((form) => {
        const champs = Array.from(form.querySelectorAll('input, select, textarea'))
            .filter((c) => c.type !== 'hidden' && c.type !== 'search');

        champs.forEach((champ) => {
            champ.addEventListener('blur', () => {
                // une erreur venue du serveur reste affichée tant que la valeur n'a pas changé
                if (champ.dataset.serveur && champ.value === champ.dataset.valeurServeur) return;
                verifier(champ);
            });

            champ.addEventListener('input', () => {
                if (champ.classList.contains('is-invalid')) {
                    delete champ.dataset.serveur;
                    verifier(champ);
                }
                // dès que l'utilisateur corrige, le bandeau d'erreur serveur n'a plus lieu d'être
                form.querySelectorAll('.js-alert.alert-error').forEach((b) => b.remove());
            });
            if (champ.dataset.counter) compteur(champ);
        });

        afficherMessagesServeur(form);

        form.addEventListener('submit', (event) => {
            const valides = champs.map(verifier);
            if (valides.includes(false)) {
                event.preventDefault();
                champs[valides.indexOf(false)].focus();
            }
        });
    });
}
