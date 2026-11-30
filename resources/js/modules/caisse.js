import axios from 'axios';

/**
 * Écran « Nouvelle vente » (resources/views/ventes/create.blade.php)
 *
 * - le stock du magasin alimente la liste d'articles (recherche dans la liste déroulante) ;
 * - le prix proposé suit le type du client (gros → prix de gros, sinon prix de détail) ;
 * - chaque ligne est modifiable (quantité ≤ stock, prix ≥ 1), le total se met à jour en direct ;
 * - la vente est créée en « brouillon » : le stock n'est retiré qu'à la validation.
 */
export function caisse({ magasins = [], clients = [] } = {}) {
    return {
        magasins,
        clients,
        magasinId: magasins.length ? String(magasins[0].id) : '',
        clientId:  '',

        stockMagasin:  [],     // lignes de stock du magasin : [{ article_id, qty_stock, article: {...} }]
        chargement:    false,
        articleSelect: '',
        articleQte:    1,
        articlePrix:   '',
        ajoutErreur:   '',

        lignes:   [],          // [{ article_id, nom, code, unite, stock, quantite, prix_unitaire, prix_detail, prix_gros, prixModifie }]
        remise:   0,
        notes:    '',
        erreur:   '',
        envoi:    false,

        init() {
            this.$watch('magasinId', (id) => {
                // un autre magasin = un autre stock : on repart de zéro
                if (this.lignes.length) this.lignes = [];
                this.chargerStock(id);
            });

            // Le choix d'un article préremplit son prix (selon le client) et remet la quantité à 1
            this.$watch('articleSelect', () => {
                this.ajoutErreur = '';
                this.articleQte  = 1;
                this.articlePrix = this.articleChoisi ? this.prixConseille(this.articleChoisi.article) : '';
            });

            // Le type du client change le prix proposé : on met à jour les lignes dont le prix n'a pas été saisi à la main
            this.$watch('clientId', () => {
                this.lignes.forEach((l) => { if (!l.prixModifie) l.prix_unitaire = this.prixConseilleLigne(l); });
                if (this.articleChoisi) this.articlePrix = this.prixConseille(this.articleChoisi.article);
            });

            if (this.magasinId) this.chargerStock(this.magasinId);
        },

        // ── Utilitaires ──────────────────────────────────────────────────────
        formatMontant(val) {
            return new Intl.NumberFormat('fr-FR').format(Math.round(val || 0));
        },

        get clientChoisi() { return this.clients.find((c) => String(c.id) === String(this.clientId)) || null; },
        get estGros()      { return this.clientChoisi?.type_client === 'gros'; },

        prixConseille(article) {
            const gros   = Number(article?.prix_vente_gros)   || 0;
            const detail = Number(article?.prix_vente_detail) || 0;
            return Math.round((this.estGros && gros > 0 ? gros : detail) || 0) || '';
        },
        prixConseilleLigne(l) {
            const prix = this.estGros && l.prix_gros > 0 ? l.prix_gros : l.prix_detail;
            return Math.round(prix || 0);
        },

        // ── Stock et choix de l'article ──────────────────────────────────────
        async chargerStock(magasinId) {
            this.stockMagasin  = [];
            this.articleSelect = '';
            if (!magasinId) return;

            this.chargement = true;
            try {
                const res = await axios.get(`/api/ajax/stock/${magasinId}`);
                if (String(this.magasinId) !== String(magasinId)) return;      // réponse périmée
                this.stockMagasin = res.data;
            } catch (e) {
                console.error('Erreur chargement du stock :', e);
            } finally {
                this.chargement = false;
            }
        },

        // articles en stock pas encore dans la vente
        get articlesDispo() {
            return this.stockMagasin.filter((s) => !this.lignes.some((l) => String(l.article_id) === String(s.article_id)));
        },
        get articleChoisi() { return this.stockMagasin.find((s) => String(s.article_id) === this.articleSelect) || null; },
        get stockDispo()    { return this.articleChoisi ? Number(this.articleChoisi.qty_stock) : 0; },

        get placeholderArticle() {
            if (!this.magasinId)     return "-- Choisir d'abord le magasin --";
            if (this.chargement)     return 'Chargement...';
            if (!this.stockMagasin.length)  return 'Aucun article en stock dans ce magasin';
            if (!this.articlesDispo.length) return 'Tous les articles en stock sont déjà ajoutés';
            return '-- Choisir un article --';
        },

        // ── Lignes de la vente ───────────────────────────────────────────────
        ajouterArticle() {
            this.ajoutErreur = '';
            const s = this.articleChoisi;
            if (!s) { this.ajoutErreur = 'Choisissez un article.'; return; }

            const quantite = Number(this.articleQte);
            const prix     = Number(this.articlePrix);
            if (!Number.isInteger(quantite) || quantite < 1) { this.ajoutErreur = "La quantité doit être un entier d'au moins 1."; return; }
            if (quantite > this.stockDispo)                  { this.ajoutErreur = `Quantité supérieure au stock disponible (${this.stockDispo}).`; return; }
            if (!(prix >= 1))                                { this.ajoutErreur = 'Le prix unitaire minimum est 1.'; return; }

            const a = s.article || {};
            this.lignes.push({
                article_id:    s.article_id,
                nom:           a.entitled || 'Article',
                code:          a.code || '',
                unite:         a.unite || '',
                stock:         Number(s.qty_stock),
                quantite,
                prix_unitaire: prix,
                prix_detail:   Number(a.prix_vente_detail) || 0,
                prix_gros:     Number(a.prix_vente_gros) || 0,
                // le prix a-t-il été saisi à la main (et non repris du tarif) ?
                prixModifie:   prix !== this.prixConseille(a),
            });

            this.articleSelect = '';
            this.articleQte    = 1;
            this.articlePrix   = '';
        },

        retirerLigne(index) { this.lignes.splice(index, 1); },

        // ── Validation et totaux ─────────────────────────────────────────────
        quantiteInvalide(l) { const q = Number(l.quantite); return l.quantite === '' || !Number.isInteger(q) || q < 1 || q > l.stock; },
        prixInvalide(l)     { return !(Number(l.prix_unitaire) >= 1); },
        get lignesInvalides() { return this.lignes.some((l) => this.quantiteInvalide(l) || this.prixInvalide(l)); },
        get remiseInvalide()  { const r = Number(this.remise); return this.remise === '' || !(r >= 0 && r <= 100); },

        get sousTotal()     { return this.lignes.reduce((s, l) => s + (Number(l.quantite) || 0) * (Number(l.prix_unitaire) || 0), 0); },
        get montantRemise() { return this.remiseInvalide ? 0 : this.sousTotal * Number(this.remise) / 100; },
        get total()         { return this.sousTotal - this.montantRemise; },
        get peutCreer()     { return !!this.magasinId && this.lignes.length > 0 && !this.lignesInvalides && !this.remiseInvalide && !this.envoi; },

        get messageConfirmation() {
            const n = this.lignes.length;
            const client = this.clientChoisi ? ` pour ${this.clientChoisi.nom} ${this.clientChoisi.prenom || ''}`.trimEnd() : '';
            return `Voulez-vous enregistrer cette vente${client} (${n} article${n > 1 ? 's' : ''}, ${this.formatMontant(this.total)} FCFA) ? Elle sera créée en brouillon : le stock ne diminuera qu'à la validation.`;
        },

        // ── Enregistrement ───────────────────────────────────────────────────
        async validerVente() {
            if (!this.peutCreer) return;
            this.erreur = '';
            this.envoi  = true;
            window.Loader?.overlay('Enregistrement de la vente…');

            try {
                const res = await axios.post('/ventes', {
                    magasin_id: this.magasinId,
                    client_id:  this.clientId || null,
                    remise:     Number(this.remise) || 0,
                    notes:      this.notes,
                    lignes:     this.lignes.map((l) => ({
                        article_id:    l.article_id,
                        quantite:      Number(l.quantite),
                        prix_unitaire: Number(l.prix_unitaire),
                    })),
                });
                window.location.href = res.data?.redirect || '/ventes';
            } catch (err) {
                this.envoi = false;
                window.Loader?.hide();
                const erreurs = err.response?.data?.errors;
                this.erreur = erreurs
                    ? Object.values(erreurs).flat().join('\n')
                    : (err.response?.data?.message || 'Une erreur est survenue.');
            }
        },
    };
}
