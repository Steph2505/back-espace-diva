export function approForm(opts = {}) {
    return {
        magasinId:     opts.magasinId     ? String(opts.magasinId)     : '',
        fournisseurId: opts.fournisseurId ? String(opts.fournisseurId) : '',
        notes:         '',
        articleSelect: '',
        articleQte:    1,
        articlePrix:   '',
        ajoutErreur:   '',
        lignes:        [],

        init() {
            // Le choix d'un article préremplit son prix d'achat (modifiable)
            this.$watch('articleSelect', (id) => {
                this.ajoutErreur = '';
                const prix = id ? parseFloat(this.optionArticle(id)?.dataset.prix) : NaN;
                this.articlePrix = prix > 0 ? Math.round(prix) : '';
            });
        },

        // Total toujours à jour (les quantités et prix des lignes sont modifiables)
        get total() {
            return this.lignes.reduce((sum, l) => sum + (Number(l.quantite) || 0) * (Number(l.prix_achat) || 0), 0);
        },

        // Règles d'une ligne : quantité entière ≥ 1, prix ≥ 1
        quantiteInvalide(l) { const q = Number(l.quantite); return l.quantite === '' || !Number.isInteger(q) || q < 1; },
        prixInvalide(l)     { return !(Number(l.prix_achat) >= 1); },
        get lignesInvalides() { return this.lignes.some(l => this.quantiteInvalide(l) || this.prixInvalide(l)); },

        formatMontant(val) {
            return new Intl.NumberFormat('fr-FR').format(Math.round(val));
        },

        // <option> de l'article dans la liste (porte data-nom et data-prix)
        optionArticle(id) {
            return document.querySelector(`[x-model="articleSelect"] option[value="${id}"]`);
        },

        ajouterArticle() {
            this.ajoutErreur = '';

            if (!this.articleSelect) { this.ajoutErreur = 'Choisissez un article.'; return; }

            const quantite = Number(this.articleQte);
            const prix     = Number(this.articlePrix);
            if (!Number.isInteger(quantite) || quantite < 1) { this.ajoutErreur = 'La quantité doit être un entier d\'au moins 1.'; return; }
            if (!(prix >= 1))                                 { this.ajoutErreur = 'Le prix d\'achat minimum est 1.'; return; }

            const nom      = this.optionArticle(this.articleSelect)?.dataset.nom || 'Article';
            const existing = this.lignes.find(l => String(l.article_id) === String(this.articleSelect));

            if (existing) {
                existing.quantite  += quantite;
                existing.prix_achat = prix;           // le dernier prix saisi fait foi
            } else {
                this.lignes.push({ article_id: this.articleSelect, nom, quantite, prix_achat: prix });
            }

            this.articleSelect = '';
            this.articleQte    = 1;
            this.articlePrix   = '';
        },

        retirerLigne(index) {
            this.lignes.splice(index, 1);
        },

        soumettre() {
            if (!this.magasinId || !this.lignes.length || this.lignesInvalides) return;
            // Les champs du formulaire caché sont liés à l'état Alpine : on attend le rendu avant d'envoyer
            const form = document.getElementById('appro-form');
            if (form) {
                window.Loader?.overlay("Enregistrement de l'approvisionnement…");
                Alpine.nextTick(() => form.submit());
            }
        },
    };
}
