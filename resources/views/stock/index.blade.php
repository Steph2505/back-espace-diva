<x-layout.app title="Stock">

<script>
window.__stockMagasins   = @json($magasins->map(fn($m) => ['id' => $m->id, 'entitled' => $m->entitled]));
window.__stockMagasinId  = @json($magasinId);
window.__stockCategories = @json($categories);
</script>

<div x-data="stockSearch({
    magasinsData: window.__stockMagasins || [],
    ajustItem: null,
    ajustQty: '',
    ajustNotes: '',

    // Remplace init() de stockSearch : une seule requête, avec le magasin présélectionné
    init() {
        this.categories = window.__stockCategories || [];
        this.filters.magasin_id = window.__stockMagasinId || '';
        this.charger();
    },

    // Variation par rapport à la quantité actuelle (propriétés calculées : voir fusion dans stockSearch)
    get variationAjust() { return this.ajustItem ? (Number(this.ajustQty) || 0) - Number(this.ajustItem.qty_stock) : 0; },
    get messageAjustement() {
        if (!this.ajustItem) return '';
        const v = this.variationAjust;
        return `Voulez-vous passer le stock de « ${this.ajustItem.article} » (${this.ajustItem.magasin}) de ${this.ajustItem.qty_stock} à ${Number(this.ajustQty) || 0} (${v > 0 ? '+' : '−'}${Math.abs(v)}) ? Un mouvement de stock « ajustement » sera enregistré.`;
    },

    ouvrirAjust(item) {
        this.ajustItem = item;
        this.ajustQty  = item.qty_stock;
        this.ajustNotes = '';
        this.$dispatch('open-modal', 'modal-ajustement');
    },
})">

    <div class="page-header">
        <div class="page-header__title">
            <h1>État du stock</h1>
            <p>Inventaire par magasin</p>
        </div>
        <div class="d-flex gap-1">
            <x-ui.button href="{{ route('stock.mouvements') }}" color="ghost">
                <i class="fas fa-exchange-alt"></i> Mouvements
            </x-ui.button>
            <a :href="'{{ route('stock.print') }}?' + new URLSearchParams(Object.fromEntries(Object.entries({ magasin_id: filters.magasin_id, categorie_id: filters.categorie_id, statut: filters.statut, search: filters.search }).filter(([,v]) => v !== '')))"
               target="_blank" class="btn btn--ghost">
                <i class="fas fa-print"></i> Imprimer
            </a>
            <x-ui.button href="{{ route('approvisionnements.create') }}" color="primary">
                <i class="fas fa-truck"></i> Approvisionner
            </x-ui.button>
        </div>
    </div>

    @if($alertes->count())
    <x-ui.alert type="warning">
        <strong>{{ $alertes->count() }} ligne{{ $alertes->count() > 1 ? 's' : '' }} de stock</strong> en alerte ou en rupture
        (stock inférieur ou égal au seuil d'alerte de l'article).
    </x-ui.alert>
    @endif

    {{-- Filtres centrés --}}
    <div class="filter-bar filter-bar--wide">
        <x-ui.select wrapper-class="filter-bar__select" x-model="filters.magasin_id" @change="filtrer()" aria-label="Magasin">
            <option value="">Tous les magasins</option>
            <template x-for="m in magasinsData" :key="m.id">
                <option :value="m.id" x-text="m.entitled"></option>
            </template>
        </x-ui.select>
        <x-ui.select wrapper-class="filter-bar__select" x-model="filters.categorie_id" @change="filtrer()" aria-label="Catégorie">
            <option value="">Toutes les catégories</option>
            <template x-for="c in categories" :key="c.id">
                <option :value="c.id" x-text="c.entitled"></option>
            </template>
        </x-ui.select>
        <x-ui.select wrapper-class="filter-bar__select" x-model="filters.statut" @change="filtrer()" aria-label="Statut">
            <option value="">Tous les statuts</option>
            <option value="ok">OK</option>
            <option value="alerte">Alerte</option>
            <option value="rupture">Rupture</option>
        </x-ui.select>
        <div class="field-icon">
            <i class="fas fa-search"></i>
            <input type="search" x-model="filters.search" @input.debounce.300ms="filtrer()"
                   class="form-control" placeholder="Article ou catégorie...">
        </div>
    </div>

    <div class="table-wrapper" :class="{ 'is-fetching': loading }">
        <table class="table">
            <thead>
                <tr>
                    <th>Article</th>
                    <th>Magasin</th>
                    <th>Catégorie</th>
                    <th class="cell-num">Stock actuel</th>
                    <th class="cell-num">Seuil d'alerte</th>
                    <th>Statut</th>
                    <th class="cell-num">Actions</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="s in items" :key="s.id">
                    <tr>
                        <td>
                            <div style="font-weight:500" x-text="s.article"></div>
                            <div class="fs-xs text-muted" x-text="s.code"></div>
                        </td>
                        <td x-text="s.magasin"></td>
                        <td x-text="s.categorie"></td>
                        <td class="cell-num">
                            <strong x-text="s.qty_stock"></strong>
                            <span class="fs-sm text-muted" x-text="' ' + s.unite"></span>
                        </td>
                        <td class="cell-num" x-text="s.qty_min"></td>
                        <td>
                            <span :class="{
                                'badge badge--danger':  s.statut === 'rupture',
                                'badge badge--warning': s.statut === 'alerte',
                                'badge badge--success': s.statut === 'ok',
                            }" x-text="s.statut === 'rupture' ? 'Rupture' : s.statut === 'alerte' ? 'Alerte' : 'OK'"></span>
                        </td>
                        <td class="cell-actions">
                            <button class="btn btn--outline btn--sm" @click="ouvrirAjust(s)" title="Ajuster le stock de cet article">
                                <i class="fas fa-edit"></i>
                            </button>
                        </td>
                    </tr>
                </template>
                <tr x-show="loading">
                    <td colspan="8" class="text-center p-6">
                        <i class="fas fa-spinner fa-spin"></i> Chargement...
                    </td>
                </tr>
                <tr x-show="!loading && items.length === 0">
                    <td colspan="8" class="table-empty">
                        <i class="fas fa-boxes"></i>
                        <p>Aucun stock trouvé.</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <x-ui.pagination label="lignes" />

    {{-- Modal ajustement partagé --}}
    <x-ui.modal id="modal-ajustement" title="Ajuster le stock">
        <template x-if="ajustItem">
            <form method="POST" action="{{ route('stock.ajustement') }}"
                  x-bind:data-confirm="messageAjustement"
                  data-confirm-title="Confirmer l'ajustement" data-confirm-label="Ajuster le stock"
                  data-confirm-color="warning" data-confirm-icon="fas fa-balance-scale">
                @csrf
                <input type="hidden" name="article_id" :value="ajustItem.article_id">
                <input type="hidden" name="magasin_id" :value="ajustItem.magasin_id">

                <dl class="info-grid" style="margin-bottom:1rem">
                    <div><dt>Article</dt><dd x-text="ajustItem.article"></dd></div>
                    <div><dt>Magasin</dt><dd x-text="ajustItem.magasin"></dd></div>
                    <div><dt>Quantité actuelle</dt><dd><span x-text="ajustItem.qty_stock"></span> <span class="text-muted" x-text="ajustItem.unite"></span></dd></div>
                    <div><dt>Variation</dt>
                        <dd :class="variationAjust > 0 ? 'text-success' : (variationAjust < 0 ? 'text-danger' : 'text-muted')"
                            x-text="ajustQty === '' ? '—' : (variationAjust > 0 ? '+' : (variationAjust < 0 ? '−' : '')) + Math.abs(variationAjust)"></dd>
                    </div>
                </dl>

                <x-ui.input label="Nouvelle quantité" name="qty_nouveau" type="number" required x-model="ajustQty" min="0" step="1" />
                <x-ui.input label="Notes (facultatif)" name="notes" x-model="ajustNotes" placeholder="Raison de l'ajustement..." />

                <div class="btn-bar btn-bar--end">
                    <button type="button" class="btn btn--ghost" @click="$dispatch('close-modal', 'modal-ajustement')">Annuler</button>
                    <button type="submit" class="btn btn--primary" :disabled="ajustQty === '' || variationAjust === 0"
                            :title="variationAjust === 0 ? 'Saisissez une quantité différente de la quantité actuelle' : ''">
                        <i class="fas fa-balance-scale"></i> Ajuster le stock
                    </button>
                </div>
            </form>
        </template>
    </x-ui.modal>

</div>

</x-layout.app>
