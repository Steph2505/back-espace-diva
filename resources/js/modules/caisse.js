import axios from 'axios';

export function caisse({ magasins = [], clients = [] } = {}) {
    return {
        magasinId:      '',
        clientId:       '',
        magasinSearch:  '',
        clientSearch:   '',
        magasinResults: [],
        clientResults:  [],
        magasinsData:   magasins,
        clientsData:    clients,
        remise:         0,
        notes:          '',
        searchQuery:    '',
        resultats:      [],
        lignes:         [],
        sousTotal:      0,
        total:          0,
        erreur:         '',

        formatMontant(val) {
            return new Intl.NumberFormat('fr-FR').format(Math.round(val));
        },

        async rechercherArticle() {
            if (!this.searchQuery || !this.magasinId) {
                this.resultats = [];
                return;
            }
            try {
                const res = await axios.get('/api/ajax/articles', {
                    params: { search: this.searchQuery, magasin: this.magasinId }
                });
                this.resultats = res.data;
            } catch (e) {
                this.resultats = [];
            }
        },

        filterMagasins() {
            const query = this.magasinSearch?.trim().toLowerCase() || '';
            if (!query) {
                this.magasinResults = [];
                this.magasinId = '';
                return;
            }
            this.magasinResults = this.magasinsData.filter(m => m.entitled.toLowerCase().includes(query));
            if (!this.magasinResults.length) {
                this.magasinId = '';
            }
        },

        selectMagasin(magasin) {
            this.magasinId = magasin.id;
            this.magasinSearch = magasin.entitled;
            this.magasinResults = [];
            this.lignes = [];
            this.resultats = [];
        },

        filterClients() {
            const query = this.clientSearch?.trim().toLowerCase() || '';
            if (!query) {
                this.clientResults = [];
                this.clientId = '';
                return;
            }
            this.clientResults = this.clientsData.filter(c => {
                const label = `${c.nom} ${c.prenom}`.toLowerCase();
                return label.includes(query);
            });
            if (!this.clientResults.length) {
                this.clientId = '';
            }
        },

        selectClient(client) {
            this.clientId = client.id;
            this.clientSearch = `${client.nom} ${client.prenom}`;
            this.clientResults = [];
        },

        initData(magasins = [], clients = []) {
            this.magasinsData = magasins;
            this.clientsData = clients;
        },

        ajouterArticle(art) {
            const existing = this.lignes.find(l => l.id === art.id);
            if (existing) {
                existing.quantite++;
            } else {
                this.lignes.push({
                    id:            art.id,
                    entitled:      art.entitled,
                    code:          art.code,
                    prix_unitaire: art.prix_vente_detail || 0,
                    quantite:      1,
                    qty_stock:     art.qty_stock || 9999,
                });
            }
            this.searchQuery = '';
            this.resultats   = [];
            this.recalculer();
        },

        supprimerLigne(index) {
            this.lignes.splice(index, 1);
            this.recalculer();
        },

        recalculer() {
            this.sousTotal = this.lignes.reduce((sum, l) => sum + (l.quantite * l.prix_unitaire), 0);
            this.total     = this.sousTotal * (1 - this.remise / 100);
        },

        async validerVente() {
            if (!this.magasinId) { this.erreur = 'Veuillez choisir un magasin.'; return; }
            if (!this.lignes.length) { this.erreur = 'Aucun article dans la vente.'; return; }
            this.erreur = '';

            try {
                const payload = {
                    magasin_id: this.magasinId,
                    client_id:  this.clientId || null,
                    remise:     this.remise,
                    notes:      this.notes,
                    lignes:     this.lignes.map(l => ({
                        article_id:    l.id,
                        quantite:      l.quantite,
                        prix_unitaire: l.prix_unitaire,
                    })),
                    _token: document.querySelector('meta[name="csrf-token"]').content,
                };

                const res = await axios.post('/ventes', payload);
                if (res.data?.redirect) {
                    window.location.href = res.data.redirect;
                } else {
                    window.location.href = '/ventes';
                }
            } catch (err) {
                if (err.response?.data?.errors) {
                    const msgs = Object.values(err.response.data.errors).flat();
                    this.erreur = msgs[0];
                } else {
                    this.erreur = err.response?.data?.message || 'Une erreur est survenue.';
                }
            }
        },
    };
}
