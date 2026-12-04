import { initMenu } from './modules/menu.js';
import { initConfirmation } from './modules/confirmation.js';
import { initValidation } from './modules/validation.js';
import { initTableaux } from './modules/tableau.js';
import { initBesoins } from './modules/besoins.js';
import { initCentres } from './modules/centres.js';
import { initCarte } from './modules/carte.js';
import { initValidationCentres } from './modules/validationCentres.js';

initMenu();
initConfirmation();
initValidation();
initTableaux();
initBesoins();
initCarte();   // carte Leaflet (doit exister avant initCentres)
initCentres();
initValidationCentres(); // après initValidation() : complète ses contrôles

window.addEventListener('load', () => document.getElementById('spinner')?.classList.add('hide'));
if (document.readyState === 'complete') {
    document.getElementById('spinner')?.classList.add('hide');
}

import { initLanguage } from './modules/language.js';
initLanguage();
