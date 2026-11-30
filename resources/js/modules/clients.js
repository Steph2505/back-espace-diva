import axios from 'axios';

export function clientsSearch() {
    return {
        clients: [],
        loading: false,
        searchQuery: '',
        currentPage: 1,
        lastPage: 1,
        perPage: 15,
        total: 0,

        // Modal édition
        editClient: null,

        init() {
            this.charger();
        },

        async rechercher() {
            this.currentPage = 1;
            await this.charger();
        },

        async changePage(page) {
            if (page < 1 || page > this.lastPage) return;
            this.currentPage = page;
            await this.charger();
        },

        async charger() {
            this.loading = true;
            try {
                const params = { page: this.currentPage, per_page: this.perPage };
                if (this.searchQuery) params.search = this.searchQuery;

                const res = await axios.get('/api/ajax/clients/index', { params });
                this.clients     = res.data.data || [];
                this.currentPage = res.data.meta.current_page;
                this.lastPage    = res.data.meta.last_page;
                this.total       = res.data.meta.total;
                this.perPage     = res.data.meta.per_page;
            } catch (e) {
                console.error('Erreur chargement clients:', e);
                this.clients = [];
            } finally {
                this.loading = false;
            }
        },

        ouvrirEdit(client) {
            this.editClient = { ...client };
            this.$dispatch('open-modal', 'modal-edit-client');
        },

        flash: '',

        async supprimerClient(c) {
            const nom = ((c.nom || '') + ' ' + (c.prenom || '')).trim();

            // Client avec des ventes : on explique tout de suite, sans demander de confirmation
            if (c.delete_blocker) {
                await this.$alert({ title: 'Suppression impossible', message: c.delete_blocker, icon: 'fas fa-ban' });
                return;
            }

            const ok = await this.$confirm({
                title: 'Supprimer le client',
                message: `Voulez-vous supprimer « ${nom} » ? Cette action est irréversible.`,
                confirmLabel: 'Supprimer', color: 'danger', icon: 'fas fa-trash',
            });
            if (!ok) return;

            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const res = await fetch(`/clients/${c.id}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '_method=DELETE&_token=' + encodeURIComponent(token),
            });

            if (res.ok) {
                this.flash = `Client « ${nom} » supprimé.`;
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

        formatMontant(m) {
            return new Intl.NumberFormat('fr-FR').format(Math.round(m || 0));
        },

        // Montants avec décimales (ristourne) : 49,6 plutôt que 49.600000000000001
        formatDecimal(m) {
            return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(m || 0);
        },
    };
}
