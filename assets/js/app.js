import { initMenu } from './modules/menu.js';
import { initConfirmation } from './modules/confirmation.js';
import { initValidation } from './modules/validation.js';
import { initTableaux } from './modules/tableau.js';
import { initTypeDon } from './modules/don_type.js';

initMenu();
initConfirmation();
initValidation();
initTableaux();
initTypeDon();

window.addEventListener('load', () => document.getElementById('spinner')?.classList.add('hide'));
if (document.readyState === 'complete') {
    document.getElementById('spinner')?.classList.add('hide');
}
