/**
 * Formulaire « Nouveau transfert » (resources/views/transferts/create.blade.php)
 *
 * - un transfert peut contenir plusieurs articles (lignes) ;
 * - le magasin source et le magasin destination sont toujours différents :
 *   chaque liste exclut le choix de l'autre ;
 * - les articles proposés sont ceux en stock dans le magasin source, et chaque quantité
 *   est limitée au stock disponible ;
 * - changer de magasin source vide les lignes (le stock n'est plus le même).
 */
export function transfertForm({ sources = [], destinations = [], source = '', destination = '', lignes = [] } = {}) {
    return {
        sources,
        destinations,
        source:      source      ? String(source)      : '',
        destination: destination ? String(destination) : '',

        articles:      [],      // stock du magasin source : [{ article_id, qty_stock, article: { entitled, code, unite } }]
        lignes:        [],      // lignes du transfert : [{ article_id, nom, code, unite, stock, quantite }]
        articleSelect: '',
        articleQte:    1,
        ajoutErreur:   '',
        avertissement: '',
        chargement:    false,

        init() {
            this.$watch('source', (id) => {
                if (id && id === this.destination) this.destination = '';
                if (this.lignes.length) {
                    this.lignes = [];
                    this.avertissement = 'Les articles ont été retirés car le magasin source a changé.';
                }
                this.chargerArticles(id);
            });
            this.$watch('destination', (id) => {
                if (id && id === this.source) this.source = '';
            });
            this.$watch('articleSelect', () => { this.ajoutErreur = ''; this.avertissement = ''; this.articleQte = 1; });

            // Rechargement après une erreur du serveur : on reconstruit les lignes saisies
            if (this.source) this.chargerArticles(this.source, lignes);
        },

        // ── Listes de magasins : le choix de l'une retire ce magasin de l'autre ──
        get sourcesDispo()      { return this.sources.filter((m) => String(m.id) !== this.destination); },
        get destinationsDispo() { return this.destinations.filter((m) => String(m.id) !== this.source); },
        nomMagasin(liste, id)   { return liste.find((m) => String(m.id) === String(id))?.nom || ''; },

        // ── Article en cours d'ajout ──
        get articlesDispo() {   // articles du stock source pas encore dans le transfert
            return this.articles.filter((a) => !this.lignes.some((l) => String(l.article_id) === String(a.article_id)));
        },
        get articleChoisi() { return this.articles.find((a) => String(a.article_id) === this.articleSelect) || null; },
        get stockDispo()    { return this.articleChoisi ? Number(this.articleChoisi.qty_stock) : 0; },

        get placeholderArticle() {
            if (!this.source)    return "-- Choisir d'abord le magasin source --";
            if (this.chargement) return 'Chargement...';
            if (!this.articles.length)     return 'Aucun article en stock dans ce magasin';
            if (!this.articlesDispo.length) return 'Tous les articles du stock sont déjà ajoutés';
            return '-- Choisir un article --';
        },

        ajouterLigne() {
            this.ajoutErreur = '';
            const a = this.articleChoisi;
            if (!a) { this.ajoutErreur = 'Choisissez un article.'; return; }

            const q = Number(this.articleQte);
            if (!Number.isInteger(q) || q < 1) { this.ajoutErreur = "La quantité doit être un entier d'au moins 1."; return; }
            if (q > this.stockDispo)           { this.ajoutErreur = `Quantité supérieure au stock disponible (${this.stockDispo}).`; return; }

            this.lignes.push(this.versLigne(a, q));
            this.articleSelect = '';
            this.articleQte = 1;
        },

        retirerLigne(index) { this.lignes.splice(index, 1); },

        versLigne(a, quantite) {
            return {
                article_id: a.article_id,
                nom:        a.article?.entitled || 'Article',
                code:       a.article?.code || '',
                unite:      a.article?.unite || '',
                stock:      Number(a.qty_stock),
                quantite:   Number(quantite),
            };
        },

        // ── Validation des lignes (quantité modifiable dans le tableau) ──
        ligneInvalide(l) {
            const q = Number(l.quantite);
            return l.quantite === '' || !Number.isInteger(q) || q < 1 || q > l.stock;
        },
        get lignesInvalides() { return this.lignes.some((l) => this.ligneInvalide(l)); },
        get quantiteTotale()  { return this.lignes.reduce((s, l) => s + (Number(l.quantite) || 0), 0); },
        get peutEnvoyer()     { return this.lignes.length > 0 && !this.lignesInvalides && !!this.source && !!this.destination; },

        // Message de la boîte de confirmation (lu par data-confirm au moment de l'envoi)
        get messageConfirmation() {
            const n = this.lignes.length;
            return `Voulez-vous transférer ${n} article${n > 1 ? 's' : ''} (${this.quantiteTotale} unité${this.quantiteTotale > 1 ? 's' : ''}) de ${this.nomMagasin(this.sources, this.source)} vers ${this.nomMagasin(this.destinations, this.destination)} ? Le stock du magasin source est diminué tout de suite ; la destination devra confirmer la réception.`;
        },

        async chargerArticles(magasinId, aRestaurer = []) {
            this.articles = [];
            this.articleSelect = '';
            if (!magasinId) return;

            this.chargement = true;
            try {
                const res  = await fetch(`/api/ajax/stock/${magasinId}`, { headers: { Accept: 'application/json' } });
                const data = res.ok ? await res.json() : [];
                if (this.source !== String(magasinId)) return;      // réponse périmée
                this.articles = data;

                if (aRestaurer?.length) {
                    this.lignes = aRestaurer
                        .map((l) => {
                            const a = data.find((x) => String(x.article_id) === String(l.article_id));
                            return a ? this.versLigne(a, l.quantite) : null;
                        })
                        .filter(Boolean);
                }
            } catch (e) {
                console.error('Erreur chargement des articles :', e);
            } finally {
                this.chargement = false;
            }
        },
    };
}
