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

// ─── Article Create Form ──────────────────────────────────────────────────────
export function articleCreateForm(opts = {}) {
    return {
        unites: [],
        newUnite: '',
        savingUnite: false,
        successMsg: '',

        // Types de stock (la liste initiale est rendue côté serveur ; seuls les ajouts passent par Alpine)
        categorieId: opts.categorieId ? String(opts.categorieId) : '',
        categoriesAdded: [],
        newCat: { entitled: '', code: '' },

        // Code article : proposé à partir de la désignation tant qu'il n'a pas été saisi à la main
        designation: opts.designation || '',
        code: opts.code || '',
        codeModifie: !!opts.code,
        savingCat: false,
        catError: '',

        typeStock: opts.typeStock || '',
        typesAdded: [],
        newType: { nom: '', description: '' },
        savingType: false,
        typeError: '',

        init() {
            this.$watch('designation', (v) => { if (!this.codeModifie) this.code = this.genererCode(v); });

            try {
                const unitData = document.getElementById('unites-data')?.textContent;
                this.unites = unitData ? JSON.parse(unitData) : [];
            } catch (e) {
                console.error('Erreur chargement unités:', e);
                this.unites = [];
            }
        },

        async ajouterUnite() {
            if (!this.newUnite.trim()) return;
            this.savingUnite = true;
            try {
                const token = document.querySelector('meta[name=csrf-token]').content;
                const res = await fetch('/unites', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                    body: JSON.stringify({ nom: this.newUnite.trim() })
                });
                const data = await res.json();
                if (data.nom) {
                    this.unites.push(data);
                    this.successMsg = 'Unité « ' + data.nom + ' » ajoutée.';
                    this.newUnite = '';
                    setTimeout(() => this.successMsg = '', 3000);
                }
            } finally { this.savingUnite = false; }
        },

        // « Mèche crystal 24 » → « MECHE-CRYSTAL-24 »
        genererCode(texte) {
            return String(texte || '')
                .normalize('NFD').replace(/[̀-ͯ]/g, '')
                .toUpperCase().replace(/[^A-Z0-9]+/g, '-').replace(/^-+|-+$/g, '')
                .slice(0, 30).replace(/-+$/, '');
        },

        async ajouterCategorie() {
            const entitled = this.newCat.entitled.trim();
            const code = this.newCat.code.trim();
            if (!entitled || !code) { this.catError = 'Le nom et le code sont obligatoires.'; return; }
            this.savingCat = true;
            this.catError = '';
            try {
                const token = document.querySelector('meta[name=csrf-token]').content;
                const res = await fetch('/categories', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                    body: JSON.stringify({ entitled, code }),
                });
                const data = await res.json();
                if (!res.ok) {
                    const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                    this.catError = first || data.message || 'Erreur lors de la création.';
                    return;
                }
                this.categoriesAdded.push({ id: data.id, entitled: data.entitled });
                this.newCat = { entitled: '', code: '' };
                this.$dispatch('close-modal', 'modal-new-categorie');
                this.successMsg = 'Catégorie « ' + data.entitled + ' » ajoutée.';
                setTimeout(() => this.successMsg = '', 3000);
                // sélectionne la catégorie créée
                await this.$nextTick();
                this.categorieId = String(data.id);
            } catch (e) {
                this.catError = 'Erreur réseau.';
            } finally { this.savingCat = false; }
        },

        async ajouterType() {
            const nom = this.newType.nom.trim();
            if (!nom) { this.typeError = 'Le nom est obligatoire.'; return; }
            this.savingType = true;
            this.typeError = '';
            try {
                const token = document.querySelector('meta[name=csrf-token]').content;
                const res = await fetch('/type-stocks', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                    body: JSON.stringify({ nom, description: this.newType.description.trim() || null }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.typeError = data.errors?.nom?.[0] || data.errors?.description?.[0] || data.message || 'Erreur lors de la création.';
                    return;
                }
                this.typesAdded.push(data);
                this.$nextTick(() => { this.typeStock = data.nom; });
                this.successMsg = 'Type de stock « ' + data.nom + ' » ajouté.';
                this.newType = { nom: '', description: '' };
                this.$dispatch('close-modal', 'modal-new-type');
                setTimeout(() => this.successMsg = '', 3000);
            } catch (e) {
                this.typeError = 'Erreur réseau.';
            } finally { this.savingType = false; }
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

        flash: '',

        async supprimerArticle(a) {
            // Article déjà en stock ou vendu : on explique tout de suite, sans demander de confirmation
            if (a.delete_blocker) {
                await this.$alert({ title: 'Suppression impossible', message: a.delete_blocker, icon: 'fas fa-ban' });
                return;
            }

            const ok = await this.$confirm({
                title: "Supprimer l'article",
                message: `Voulez-vous supprimer « ${a.entitled} » ? Cette action est irréversible.`,
                confirmLabel: 'Supprimer', color: 'danger', icon: 'fas fa-trash',
            });
            if (!ok) return;

            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const res = await fetch(`/articles/${a.id}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '_method=DELETE&_token=' + encodeURIComponent(token),
            });

            if (res.ok) {
                this.flash = `Article « ${a.entitled} » supprimé.`;
                setTimeout(() => this.flash = '', 3500);
            } else {
                const data = await res.json().catch(() => ({}));
                await this.$alert({
                    title: 'Suppression impossible',
                    message: data.message || 'Une erreur est survenue pendant la suppression.',
                    icon: 'fas fa-ban',
                });
            }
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

        flash: '',

        async supprimerCategorie(c) {
            // Catégorie utilisée par des articles : on explique tout de suite
            if (c.delete_blocker) {
                await this.$alert({ title: 'Suppression impossible', message: c.delete_blocker, icon: 'fas fa-ban' });
                return;
            }

            const ok = await this.$confirm({
                title: 'Supprimer la catégorie',
                message: `Voulez-vous supprimer « ${c.entitled} » ? Cette action est irréversible.`,
                confirmLabel: 'Supprimer', color: 'danger', icon: 'fas fa-trash',
            });
            if (!ok) return;

            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const res = await fetch(`/categories/${c.id}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '_method=DELETE&_token=' + encodeURIComponent(token),
            });

            if (res.ok) {
                this.flash = `Catégorie « ${c.entitled} » supprimée.`;
                setTimeout(() => this.flash = '', 3500);
            } else {
                const data = await res.json().catch(() => ({}));
                await this.$alert({
                    title: 'Suppression impossible',
                    message: data.message || 'Une erreur est survenue pendant la suppression.',
                    icon: 'fas fa-ban',
                });
            }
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

        flash: '',

        async supprimerMagasin(m) {
            // Magasin avec une activité (stock, ventes, approvisionnements, transferts) : on explique tout de suite
            if (m.delete_blocker) {
                await this.$alert({ title: 'Suppression impossible', message: m.delete_blocker, icon: 'fas fa-ban' });
                return;
            }

            const ok = await this.$confirm({
                title: 'Supprimer le magasin',
                message: `Voulez-vous supprimer « ${m.entitled} » ? Les utilisateurs qui y sont affectés n'y auront plus accès. Cette action est irréversible.`,
                confirmLabel: 'Supprimer', color: 'danger', icon: 'fas fa-trash',
            });
            if (!ok) return;

            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const res = await fetch(`/magasins/${m.id}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '_method=DELETE&_token=' + encodeURIComponent(token),
            });

            if (res.ok) {
                this.flash = `Magasin « ${m.entitled} » supprimé.`;
                setTimeout(() => this.flash = '', 3500);
            } else {
                const data = await res.json().catch(() => ({}));
                await this.$alert({
                    title: 'Suppression impossible',
                    message: data.message || 'Une erreur est survenue pendant la suppression.',
                    icon: 'fas fa-ban',
                });
            }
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

        flash: '',

        async supprimerFournisseur(f) {
            // Fournisseur lié à des approvisionnements : on explique tout de suite
            if (f.delete_blocker) {
                await this.$alert({ title: 'Suppression impossible', message: f.delete_blocker, icon: 'fas fa-ban' });
                return;
            }

            const ok = await this.$confirm({
                title: 'Supprimer le fournisseur',
                message: `Voulez-vous supprimer « ${f.nom} » ? Cette action est irréversible.`,
                confirmLabel: 'Supprimer', color: 'danger', icon: 'fas fa-trash',
            });
            if (!ok) return;

            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const res = await fetch(`/fournisseurs/${f.id}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '_method=DELETE&_token=' + encodeURIComponent(token),
            });

            if (res.ok) {
                this.flash = `Fournisseur « ${f.nom} » supprimé.`;
                setTimeout(() => this.flash = '', 3500);
            } else {
                const data = await res.json().catch(() => ({}));
                await this.$alert({
                    title: 'Suppression impossible',
                    message: data.message || 'Une erreur est survenue pendant la suppression.',
                    icon: 'fas fa-ban',
                });
            }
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

        async changerStatut(u) {
            const nom = ((u.first_name || '') + ' ' + (u.last_name || '')).trim() || u.email;

            // Son propre compte / dernier super admin actif : on explique tout de suite
            if (u.status_blocker) {
                await this.$alert({ title: 'Action impossible', message: u.status_blocker, icon: 'fas fa-ban' });
                return;
            }

            const bloquer = !!u.status;
            const ok = await this.$confirm(bloquer ? {
                title: "Bloquer l'utilisateur",
                message: `Voulez-vous bloquer « ${nom} » ? Il sera déconnecté et ne pourra plus se connecter tant que son compte n'est pas réactivé.`,
                confirmLabel: 'Bloquer', color: 'warning', icon: 'fas fa-user-lock',
            } : {
                title: "Activer l'utilisateur",
                message: `Voulez-vous réactiver le compte de « ${nom} » ? Il pourra de nouveau se connecter.`,
                confirmLabel: 'Activer', color: 'success', icon: 'fas fa-user-check',
            });
            if (!ok) return;

            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const res = await fetch(`/users/${u.id}/status`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '_method=PATCH&_token=' + encodeURIComponent(token),
            });

            if (res.ok) {
                this.flash = bloquer ? `Compte de « ${nom} » bloqué.` : `Compte de « ${nom} » activé.`;
                setTimeout(() => this.flash = '', 3500);
            } else {
                const data = await res.json().catch(() => ({}));
                await this.$alert({
                    title: 'Action impossible',
                    message: data.message || 'Une erreur est survenue.',
                    icon: 'fas fa-ban',
                });
            }
            await this.charger();
        },

        flash: '',

        async supprimerUser(u) {
            const nom = ((u.first_name || '') + ' ' + (u.last_name || '')).trim() || u.email;

            // Compte lui-même, dernier super admin, ou utilisateur avec activité : on explique tout de suite
            if (u.delete_blocker) {
                await this.$alert({ title: 'Suppression impossible', message: u.delete_blocker, icon: 'fas fa-ban' });
                return;
            }

            const ok = await this.$confirm({
                title: "Supprimer l'utilisateur",
                message: `Voulez-vous supprimer « ${nom} » ? Son compte et ses accès seront supprimés. Cette action est irréversible.`,
                confirmLabel: 'Supprimer', color: 'danger', icon: 'fas fa-trash',
            });
            if (!ok) return;

            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const res = await fetch(`/users/${u.id}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '_method=DELETE&_token=' + encodeURIComponent(token),
            });

            if (res.ok) {
                this.flash = `Utilisateur « ${nom} » supprimé.`;
                setTimeout(() => this.flash = '', 3500);
            } else {
                const data = await res.json().catch(() => ({}));
                await this.$alert({
                    title: 'Suppression impossible',
                    message: data.message || 'Une erreur est survenue pendant la suppression.',
                    icon: 'fas fa-ban',
                });
            }
            await this.charger();
        },
    };
}

// ─── Stock ────────────────────────────────────────────────────────────────────
export function stockSearch(extra = {}) {
    return fusionner({
        ...makeListing('/api/ajax/stock/index', { perPage: 20, magasin_id: '', statut: '', categorie_id: '' }),

        categories: [],

        get magasinId() { return this.filters.magasin_id; },
        set magasinId(v) { this.filters.magasin_id = v; this.filtrer(); },
    }, extra);
}

// ─── Mouvements de stock ──────────────────────────────────────────────────────
/**
 * Fusionne les ajouts d'une page dans un composant de liste SANS copier les valeurs.
 * Un « ...spread » (x-data="{ ...maListe(), ... }") évalue les propriétés calculées (get xxx)
 * une seule fois et les fige : elles ne réagissent plus. Ici les accesseurs sont conservés.
 * Les propriétés de `extra` remplacent celles de `base` (ex. une init() propre à la page).
 */
function fusionner(base, extra = {}) {
    return Object.defineProperties(base, Object.getOwnPropertyDescriptors(extra));
}

// Date locale au format AAAA-MM-JJ (toISOString() renverrait la date UTC, parfois la veille)
const dateIso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

/**
 * Filtre « période » (du … au …) et raccourcis, communs aux listes datées.
 * Les propriétés calculées sont des accesseurs : à fusionner avec fusionner(), jamais avec « ...spread ».
 * Le composant doit avoir filters.date_debut, filters.date_fin et filtrer().
 */
function methodesPeriode() {
    return {
        // Raccourcis de période, calculés au moment de l'appel
        periodes() {
            const auj = new Date();
            const ilYa = (n) => { const d = new Date(auj); d.setDate(d.getDate() - n); return dateIso(d); };
            return {
                jour:   { label: "Aujourd'hui",       debut: dateIso(auj), fin: dateIso(auj) },
                sept:   { label: '7 derniers jours',  debut: ilYa(6),      fin: dateIso(auj) },
                trente: { label: '30 derniers jours', debut: ilYa(29),     fin: dateIso(auj) },
                mois:   { label: 'Ce mois',           debut: dateIso(new Date(auj.getFullYear(), auj.getMonth(), 1)), fin: dateIso(auj) },
            };
        },

        // Raccourci correspondant à la période saisie (ou '' si personnalisée / vide)
        get periodeActive() {
            const { date_debut: d, date_fin: f } = this.filters;
            return Object.entries(this.periodes()).find(([, p]) => p.debut === d && p.fin === f)?.[0] || '';
        },

        get periodeDefinie() { return !!(this.filters.date_debut || this.filters.date_fin); },

        choisirPeriode(cle) {
            // un second clic sur le raccourci actif efface la période
            if (this.periodeActive === cle) return this.effacerPeriode();
            const p = this.periodes()[cle];
            this.filters.date_debut = p.debut;
            this.filters.date_fin   = p.fin;
            this.filtrer();
        },

        effacerPeriode() {
            this.filters.date_debut = '';
            this.filters.date_fin   = '';
            this.filtrer();
        },
    };
}

export function mouvementsSearch(extra = {}) {
    const base = makeListing('/api/ajax/stock/mouvements', { perPage: 20, magasin_id: '', type: '', date_debut: '', date_fin: '' });
    return fusionner(fusionner(base, methodesPeriode()), extra);
}

// ─── Ventes ───────────────────────────────────────────────────────────────────
export function ventesSearch(extra = {}) {
    const base = makeListing('/api/ajax/ventes', { perPage: 15, magasin_id: '', statut: '', date_debut: '', date_fin: '' });
    const methodes = {
        // État de paiement d'une vente validée ; aucun pour un brouillon ou une vente annulée
        paiementLabel(v)  { return { solde: 'Soldé', partiel: 'Partiel', impaye: 'Impayé' }[v.paiement] || '—'; },
        paiementClasse(v) { return { solde: 'badge badge--success', partiel: 'badge badge--warning', impaye: 'badge badge--danger' }[v.paiement] || ''; },
    };
    return fusionner(fusionner(fusionner(base, methodesPeriode()), methodes), extra);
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
