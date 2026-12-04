import { initMenu } from './modules/menu.js';
import { initConfirmation } from './modules/confirmation.js';
import { initValidation } from './modules/validation.js';
import { initTableaux } from './modules/tableau.js';
import { initValidationCentres } from './modules/validationCentres.js';

initMenu();
initConfirmation();
initValidation();
initTableaux();
initValidationCentres(); // après initValidation() : complète ses contrôles

window.addEventListener('load', () => document.getElementById('spinner')?.classList.add('hide'));
if (document.readyState === 'complete') {
    document.getElementById('spinner')?.classList.add('hide');
}

import { initLanguage } from './modules/language.js';
initLanguage();
