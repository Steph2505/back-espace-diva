/**
 * Select avec recherche (comportement « v-select »).
 *
 * Le <select> natif reste la source de vérité pour la soumission du formulaire ;
 * l'interface (bouton + panneau + recherche) se construit à partir de ses <option>,
 * y compris celles générées dynamiquement par Alpine (x-for).
 *
 * Voir resources/views/components/ui/select.blade.php
 */
const normalize = (s) =>
    String(s ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();

export function uiSelect({ hasModel = false, searchPlaceholder = 'Rechercher…', emptyText = 'Aucun résultat' } = {}) {
    return {
        // État (préfixé pour ne pas entrer en collision avec la portée parente)
        sel: '',            // valeur sélectionnée (liée au x-model parent via x-modelable)
        opts: [],           // [{ value, label, disabled }]
        isOpen: false,
        q: '',              // texte recherché
        act: -1,            // index actif (clavier)
        dis: false,         // select désactivé
        up: false,          // panneau ouvert vers le haut
        searchPlaceholder,
        emptyText,
        _observer: null,

        init() {
            const native = this.$refs.native;

            this.readOptions();
            if (!hasModel) this.sel = native.value;
            else native.value = this.sel ?? '';

            // Options ajoutées / retirées / modifiées dynamiquement (x-for, x-text, disabled…)
            this._observer = new MutationObserver(() => this.readOptions());
            this._observer.observe(native, {
                childList: true, subtree: true, characterData: true,
                attributes: true, attributeFilter: ['disabled', 'value', 'label'],
            });

            // Valeur modifiée depuis l'extérieur (x-model parent) → met à jour le <select> natif
            this.$watch('sel', (v) => {
                if (native.value !== String(v ?? '')) native.value = v ?? '';
            });

            // Validation HTML5 (required) : ouvre le champ visible plutôt que le select caché
            native.addEventListener('invalid', () => this.$refs.control.focus());

        },

        destroy() { this._observer?.disconnect(); },

        // ── Lecture des options du <select> natif ─────────────────────────────
        readOptions() {
            const native = this.$refs.native;
            this.opts = Array.from(native.options).map((o) => ({
                value: o.value,
                label: (o.label || o.textContent || '').replace(/\s+/g, ' ').trim(),
                disabled: o.disabled,
            }));
            this.dis = native.disabled;

            if (hasModel) {
                // le modèle parent fait foi : on le réapplique quand de nouvelles options arrivent
                if (native.value !== String(this.sel ?? '')) native.value = this.sel ?? '';
            } else {
                this.sel = native.value;
            }
        },

        // ── Affichage ─────────────────────────────────────────────────────────
        get emptyOption() { return this.opts.find((o) => o.value === ''); },
        get placeholder() { return this.emptyOption?.label || 'Choisir…'; },
        get selectedLabel() {
            const cur = this.opts.find((o) => o.value !== '' && String(o.value) === String(this.sel ?? ''));
            return cur ? cur.label : '';
        },
        get clearable() { return !!this.emptyOption && String(this.sel ?? '') !== '' && !this.dis; },
        // la liste exclut l'option vide (c'est le placeholder) et applique la recherche
        get filtered() {
            const q = normalize(this.q);
            return this.opts.filter((o) => o.value !== '' && (!q || normalize(o.label).includes(q)));
        },

        // ── Ouverture / fermeture ─────────────────────────────────────────────
        toggle() { this.isOpen ? this.close() : this.open(); },

        open() {
            if (this.dis) return;
            this.readOptions();
            this.q = '';
            this.isOpen = true;
            const idx = this.filtered.findIndex((o) => String(o.value) === String(this.sel ?? ''));
            this.act = idx >= 0 ? idx : 0;

            this.$nextTick(() => {
                // ouvre vers le haut s'il n'y a pas la place en dessous
                const rect = this.$refs.control.getBoundingClientRect();
                const need = 300;
                this.up = (window.innerHeight - rect.bottom) < need && rect.top > (window.innerHeight - rect.bottom);
                this.$refs.search?.focus();
                this.scrollToActive();
            });
        },

        close(refocus = false) {
            if (!this.isOpen) return;
            this.isOpen = false;
            this.q = '';
            if (refocus) this.$refs.control.focus();
        },

        // ── Choix ─────────────────────────────────────────────────────────────
        choose(opt) {
            if (!opt || opt.disabled) return;
            this.commit(opt.value);
            this.close(true);
        },

        clear(event) {
            event?.stopPropagation();
            this.commit('');
        },

        commit(value) {
            const native = this.$refs.native;
            this.sel = value;
            native.value = value;
            // Les @change éventuels posés sur le <select> sont déclenchés APRÈS la propagation du x-model parent
            // (sinon un @change="filtrer()" lirait l'ancienne valeur du modèle)
            this.$nextTick(() => native.dispatchEvent(new Event('change', { bubbles: true })));
        },

        // ── Clavier ───────────────────────────────────────────────────────────
        onControlKey(e) {
            if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) {
                e.preventDefault();
                this.open();
            }
        },

        onSearchKey(e) {
            const n = this.filtered.length;
            if (e.key === 'ArrowDown') { e.preventDefault(); this.act = n ? (this.act + 1) % n : -1; this.scrollToActive(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); this.act = n ? (this.act - 1 + n) % n : -1; this.scrollToActive(); }
            else if (e.key === 'Enter') { e.preventDefault(); this.choose(this.filtered[this.act]); }
            else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); this.close(true); }
            else if (e.key === 'Tab') { this.close(); }
        },

        onSearchInput() { this.act = this.filtered.length ? 0 : -1; },

        scrollToActive() {
            this.$nextTick(() => {
                this.$refs.list?.querySelector('.is-active')?.scrollIntoView({ block: 'nearest' });
            });
        },
    };
}
