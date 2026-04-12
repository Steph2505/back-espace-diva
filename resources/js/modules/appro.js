export function approForm() {
    return {
        magasinId:     '',
        fournisseurId: '',
        notes:         '',
        articleSelect: '',
        articleQte:    1,
        articlePrix:   0,
        lignes:        [],
        total:         0,

        formatMontant(val) {
            return new Intl.NumberFormat('fr-FR').format(Math.round(val));
        },

        ajouterArticle() {
            if (!this.articleSelect) return;

            const select = document.querySelector(`select[x-model="articleSelect"] option[value="${this.articleSelect}"]`);
            const nom    = select?.dataset.nom || 'Article';
            const prix   = select?.dataset.prix || 0;

            const existing = this.lignes.find(l => l.article_id == this.articleSelect);
            if (existing) {
                existing.quantite += this.articleQte;
            } else {
                this.lignes.push({
                    article_id: this.articleSelect,
                    nom:        nom,
                    quantite:   this.articleQte,
                    prix_achat: this.articlePrix || parseFloat(prix),
                });
            }

            this.articleSelect = '';
            this.articleQte    = 1;
            this.articlePrix   = 0;
            this.recalculer();
        },

        recalculer() {
            this.total = this.lignes.reduce((sum, l) => sum + (l.quantite * l.prix_achat), 0);
        },

        soumettre() {
            if (!this.magasinId || !this.lignes.length) return;
            // Injecter les valeurs dans le formulaire caché et soumettre
            const form = document.getElementById('appro-form');
            if (form) {
                Alpine.nextTick(() => form.submit());
            }
        },
    };
}
