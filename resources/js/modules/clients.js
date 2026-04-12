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

        async supprimerClient(id) {
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            await fetch(`/clients/${id}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '_method=DELETE&_token=' + encodeURIComponent(token),
            });
            await this.charger();
        },

        formatMontant(m) {
            return new Intl.NumberFormat('fr-FR').format(Math.round(m || 0));
        },
    };
}
