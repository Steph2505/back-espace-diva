import axios from 'axios';

/**
 * Factory générique pour un listing AJAX paginé.
 * @param {string} url      - URL de l'endpoint AJAX
 * @param {object} defaults - Filtres par défaut
 */
function makeListing(url, defaults = {}) {
    return {
        items:       [],
        loading:     false,
        currentPage: 1,
        lastPage:    1,
        perPage:     defaults.perPage || 15,
        total:       0,
        filters:     { search: '', ...defaults },

        init() { this.charger(); },

        async filtrer() { this.currentPage = 1; await this.charger(); },

        async changePage(page) {
            if (page < 1 || page > this.lastPage) return;
            this.currentPage = page;
            await this.charger();
        },

        async charger() {
            this.loading = true;
            try {
                const params = { page: this.currentPage, per_page: this.perPage, ...this.filters };
                // Retirer les filtres vides
                Object.keys(params).forEach(k => { if (params[k] === '' || params[k] === null) delete params[k]; });
                const res = await axios.get(url, { params });
                this.items       = res.data.data || [];
                this.currentPage = res.data.meta.current_page;
                this.lastPage    = res.data.meta.last_page;
                this.total       = res.data.meta.total;
                this.perPage     = res.data.meta.per_page;
            } catch (e) {
                console.error('Erreur listing:', e);
                this.items = [];
            } finally {
                this.loading = false;
            }
        },

        formatMontant(m) {
            return new Intl.NumberFormat('fr-FR').format(Math.round(m || 0));
        },
    };
}

// ─── Articles ─────────────────────────────────────────────────────────────────
export function articlesSearch() {
    return {
        ...makeListing('/api/ajax/articles/index', { perPage: 20 }),
        editArticle: null,

        ouvrirEdit(a) {
            this.editArticle = { ...a };
            this.$dispatch('open-modal', 'modal-edit-article');
        },

        async supprimerArticle(id) {
            if (!confirm('Supprimer cet article ?')) return;
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            await fetch(`/articles/${id}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '_method=DELETE&_token=' + encodeURIComponent(token),
            });
            await this.charger();
        },
    };
}

// ─── Catégories ───────────────────────────────────────────────────────────────
export function categoriesSearch() {
    return {
        ...makeListing('/api/ajax/categories/index', { perPage: 50 }),
        editCat: null,

        ouvrirEdit(c) {
            this.editCat = { ...c };
            this.$dispatch('open-modal', 'modal-edit-categorie');
        },

        async supprimerCategorie(id) {
            if (!confirm('Supprimer cette catégorie ?')) return;
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            await fetch(`/categories/${id}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '_method=DELETE&_token=' + encodeURIComponent(token),
            });
            await this.charger();
        },
    };
}

// ─── Magasins ─────────────────────────────────────────────────────────────────
export function magasinsSearch() {
    return {
        ...makeListing('/api/ajax/magasins/index', { perPage: 20 }),
        editMag: null,

        ouvrirEdit(m) {
            this.editMag = { ...m };
            this.$dispatch('open-modal', 'modal-edit-magasin');
        },

        async supprimerMagasin(id) {
            if (!confirm('Supprimer ce magasin ?')) return;
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            await fetch(`/magasins/${id}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '_method=DELETE&_token=' + encodeURIComponent(token),
            });
            await this.charger();
        },
    };
}

// ─── Fournisseurs ─────────────────────────────────────────────────────────────
export function fournisseursSearch() {
    return {
        ...makeListing('/api/ajax/fournisseurs/index', { perPage: 15 }),
        editFourn: null,

        ouvrirEdit(f) {
            this.editFourn = { ...f };
            this.$dispatch('open-modal', 'modal-edit-fournisseur');
        },

        async supprimerFournisseur(id) {
            if (!confirm('Supprimer ce fournisseur ?')) return;
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            await fetch(`/fournisseurs/${id}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '_method=DELETE&_token=' + encodeURIComponent(token),
            });
            await this.charger();
        },
    };
}

// ─── Utilisateurs ─────────────────────────────────────────────────────────────
export function usersSearch() {
    return {
        ...makeListing('/api/ajax/users/index', { perPage: 15 }),
        editUser:    null,
        magasins:    window.__magasins    || [],
        profils:     window.__profils     || [],
        accessRights:window.__accessRights|| [],

        ouvrirEdit(u) {
            this.editUser = {
                ...u,
                magasin_ids:       u.magasin_ids       ? [...u.magasin_ids]       : [],
                access_right_ids:  u.access_right_ids  ? [...u.access_right_ids]  : [],
            };
            this.$dispatch('open-modal', 'modal-edit-user');
        },

        toggleMagasin(id) {
            const idx = this.editUser.magasin_ids.indexOf(id);
            if (idx === -1) this.editUser.magasin_ids.push(id);
            else            this.editUser.magasin_ids.splice(idx, 1);
        },

        hasMagasin(id) {
            return this.editUser?.magasin_ids?.includes(id) || false;
        },

        toggleRight(id) {
            const idx = this.editUser.access_right_ids.indexOf(id);
            if (idx === -1) this.editUser.access_right_ids.push(id);
            else            this.editUser.access_right_ids.splice(idx, 1);
        },

        hasRight(id) {
            return this.editUser?.access_right_ids?.includes(id) || false;
        },

        async changerStatut(id) {
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            await fetch(`/users/${id}/status`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '_method=PATCH&_token=' + encodeURIComponent(token),
            });
            await this.charger();
        },

        async supprimerUser(id) {
            if (!confirm('Supprimer cet utilisateur ?')) return;
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            await fetch(`/users/${id}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '_method=DELETE&_token=' + encodeURIComponent(token),
            });
            await this.charger();
        },
    };
}

// ─── Stock ────────────────────────────────────────────────────────────────────
export function stockSearch() {
    return {
        ...makeListing('/api/ajax/stock/index', { perPage: 20, magasin_id: '' }),

        get magasinId() { return this.filters.magasin_id; },
        set magasinId(v) { this.filters.magasin_id = v; this.filtrer(); },
    };
}

// ─── Mouvements de stock ──────────────────────────────────────────────────────
export function mouvementsSearch() {
    return {
        ...makeListing('/api/ajax/stock/mouvements', { perPage: 20, magasin_id: '', type: '' }),
    };
}

// ─── Approvisionnements ───────────────────────────────────────────────────────
export function approsSearch() {
    return {
        ...makeListing('/api/ajax/approvisionnements', { perPage: 15, statut: '' }),
    };
}

// ─── Transferts ───────────────────────────────────────────────────────────────
export function transfertsSearch() {
    return {
        ...makeListing('/api/ajax/transferts', { perPage: 15, statut: '' }),
    };
}
