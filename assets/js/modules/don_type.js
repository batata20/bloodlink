/* Formulaire de don : affiche les champs « sang » ou « argent » selon le type choisi.
 * Les champs du groupe masqué sont désactivés et ne sont plus obligatoires (validation.js
 * lit l'attribut required au moment de la vérification). */
export function initTypeDon() {
    document.querySelectorAll('[data-kind-select]').forEach((select) => {
        const form = select.form;
        const groupes = form.querySelectorAll('[data-kind-group]');

        const appliquer = () => {
            groupes.forEach((groupe) => {
                const actif = groupe.dataset.kindGroup === select.value;
                groupe.hidden = !actif;
                groupe.querySelectorAll('input, select, textarea').forEach((champ) => {
                    if (champ.dataset.wasRequired === undefined) {
                        champ.dataset.wasRequired = champ.required ? '1' : '0';
                    }
                    champ.disabled = !actif;
                    champ.required = actif && champ.dataset.wasRequired === '1';
                    if (!actif) {
                        champ.classList.remove('is-invalid');
                        champ.removeAttribute('aria-invalid');
                        groupe.querySelectorAll('.field-error').forEach((m) => m.remove());
                    }
                });
            });
        };

        select.addEventListener('change', appliquer);
        appliquer();
    });
}
