/**
 * Confirmation avant action (enregistrer, créer, mettre à jour…).
 *
 * 1) Formulaire :  <form data-confirm="Voulez-vous enregistrer ce client ?"> … </form>
 *      Options facultatives : data-confirm-title, data-confirm-label, data-confirm-color, data-confirm-icon
 *      Le libellé du bouton de confirmation reprend par défaut celui du bouton de soumission.
 *      La validation HTML5 est faite AVANT d'ouvrir la boîte de dialogue.
 *
 * 2) Alpine (enregistrement en JavaScript) :
 *      @click="$confirm({ message: 'Enregistrer cette vente ?' }).then(ok => ok && valider())"
 *
 * La boîte de dialogue est components/ui/confirm-dialog.blade.php (incluse dans le layout).
 */
const DEFAULTS = {
    title: "Confirmer l'enregistrement",
    message: 'Voulez-vous enregistrer ces informations ?',
    confirmLabel: 'Enregistrer',
    cancelLabel: 'Annuler',
    hideCancel: false,
    color: 'primary',
    icon: 'fas fa-save',
};

export function registerConfirm(Alpine) {
    Alpine.store('confirm', {
        open: false,
        ...DEFAULTS,
        _resolve: null,

        ask(options = {}) {
            if (this._resolve) this._resolve(false);   // une seule demande à la fois
            Object.assign(this, DEFAULTS, options);
            this.open = true;
            return new Promise((resolve) => { this._resolve = resolve; });
        },

        accept() { this._close(true); },
        cancel() { this._close(false); },

        _close(result) {
            this.open = false;
            const resolve = this._resolve;
            this._resolve = null;
            if (resolve) resolve(result);
        },
    });

    // $confirm({...}) dans n'importe quelle expression Alpine → Promise<boolean>
    Alpine.magic('confirm', () => (options) => Alpine.store('confirm').ask(options));

    // $alert({...}) : message d'information avec un seul bouton (« Compris »), ex. action impossible
    Alpine.magic('alert', () => (options) => Alpine.store('confirm').ask({
        title: 'Information', confirmLabel: 'Compris', color: 'danger', icon: 'fas fa-exclamation-circle',
        ...options, hideCancel: true,
    }));

    // Interception des formulaires marqués data-confirm (capture : avant tout autre gestionnaire)
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) return;

        // Soumission relancée après acceptation : on laisse passer
        if (form._confirmed) { form._confirmed = false; return; }

        event.preventDefault();
        event.stopImmediatePropagation();

        if (!form.checkValidity()) { form.reportValidity(); return; }

        const submitter = event.submitter || null;
        const submitterText = submitter?.textContent.replace(/\s+/g, ' ').trim();
        const d = form.dataset;

        Alpine.store('confirm').ask({
            title:        d.confirmTitle || DEFAULTS.title,
            message:      d.confirm || DEFAULTS.message,
            confirmLabel: d.confirmLabel || submitterText || DEFAULTS.confirmLabel,
            color:        d.confirmColor || DEFAULTS.color,
            icon:         d.confirmIcon || DEFAULTS.icon,
        }).then((ok) => {
            if (!ok) return;
            form._confirmed = true;
            form.requestSubmit(submitter || undefined);
        });
    }, true);
}
