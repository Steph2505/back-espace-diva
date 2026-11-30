import axios from 'axios';

export function historiqueVentes(opts = {}) {
    return {
        clientId: opts.clientId || null,
        ventes: [],
        loading: false,
        numeroFilter: '',
        dateDebut: '',
        dateFin: '',
        currentPage: 1,
        lastPage: 1,
        perPage: 10,
        total: 0,

        init() {
            this.charger();
        },

        async filtrer() {
            this.currentPage = 1;
            await this.charger();
        },

        async reinitialiser() {
            this.numeroFilter = '';
            this.dateDebut    = '';
            this.dateFin      = '';
            this.currentPage  = 1;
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
                if (this.clientId)     params.client_id  = this.clientId;
                if (this.numeroFilter) params.numero     = this.numeroFilter;
                if (this.dateDebut)    params.date_debut = this.dateDebut;
                if (this.dateFin)      params.date_fin   = this.dateFin;

                const res = await axios.get('/api/ajax/ventes', { params });
                this.ventes      = res.data.data || [];
                this.currentPage = res.data.meta.current_page;
                this.lastPage    = res.data.meta.last_page;
                this.total       = res.data.meta.total;
                this.perPage     = res.data.meta.per_page;
            } catch (e) {
                console.error('Erreur historique ventes:', e);
                this.ventes = [];
            } finally {
                this.loading = false;
            }
        },

        /** Ristourne par paliers sur montant_total */
        calcRistourne(montant) {
            const paliers = [
                { min: 500000, taux: 10 },
                { min: 150000, taux:  5 },
                { min:  50000, taux:  2 },
                { min:      0, taux:  0 },
            ];
            const palier = paliers.find(p => montant >= p.min);
            const taux   = palier ? palier.taux : 0;
            return { taux, montant: Math.round(montant * taux / 100) };
        },

        formatDate(d) {
            return d ? new Date(d).toLocaleDateString('fr-FR') : '—';
        },

        formatMontant(m) {
            return new Intl.NumberFormat('fr-FR').format(Math.round(m || 0));
        },
    };
}