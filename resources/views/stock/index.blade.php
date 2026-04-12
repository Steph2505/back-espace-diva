<x-layout.app title="Stock">

<div x-data="{
    ...stockSearch(),
    magasinsData: @json($magasins->map(fn($m) => ['id' => $m->id, 'entitled' => $m->entitled])),
    ajustItem: null,
    ajustQty: 0,
    ajustNotes: '',

    initStock() {
        this.filters.magasin_id = '{{ $magasinId }}';
        this.init();
    },

    ouvrirAjust(item) {
        this.ajustItem = item;
        this.ajustQty  = item.qty_stock;
        this.ajustNotes = '';
        this.$dispatch('open-modal', 'modal-ajustement');
    },
}" x-init="initStock()">

    <div class="page-header">
        <div class="page-header__title">
            <h1>État du stock</h1>
            <p>Inventaire par magasin</p>
        </div>
        <div style="display:flex;gap:.5rem">
            <x-ui.button href="{{ route('stock.mouvements') }}" color="ghost">
                <i class="fas fa-exchange-alt"></i> Mouvements
            </x-ui.button>
            <x-ui.button href="{{ route('stock.print', ['magasin_id' => $magasinId]) }}" color="ghost" target="_blank">
                <i class="fas fa-print"></i> Imprimer
            </x-ui.button>
            <x-ui.button href="{{ route('approvisionnements.create') }}" color="primary">
                <i class="fas fa-truck"></i> Approvisionner
            </x-ui.button>
        </div>
    </div>

    @if($alertes->count())
    <x-ui.alert type="warning">
        <strong>{{ $alertes->count() }} article(s)</strong> en alerte ou rupture de stock.
    </x-ui.alert>
    @endif

    {{-- Filtres --}}
    <div style="display:flex;gap:.75rem;margin-bottom:1.5rem;flex-wrap:wrap;align-items:center">
        <select class="form-control" style="max-width:220px"
                x-model="filters.magasin_id" @change="filtrer()">
            <option value="">Tous les magasins</option>
            <template x-for="m in magasinsData" :key="m.id">
                <option :value="m.id" x-text="m.entitled"></option>
            </template>
        </select>
        <input type="text" x-model="filters.search" @input.debounce.300ms="filtrer()"
               class="form-control" style="max-width:260px" placeholder="Rechercher un article...">
        <span style="font-size:.82rem;color:#888" x-show="total > 0" x-text="total + ' article(s)'"></span>
    </div>

    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>Article</th>
                    <th>Catégorie</th>
                    <th>Stock actuel</th>
                    <th>Seuil min.</th>
                    <th>Statut</th>
                    <th>Ajuster</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="s in items" :key="s.id">
                    <tr>
                        <td>
                            <div style="font-weight:500" x-text="s.article"></div>
                            <div style="font-size:.75rem;color:#888" x-text="s.code"></div>
                        </td>
                        <td x-text="s.categorie"></td>
                        <td>
                            <strong x-text="s.qty_stock"></strong>
                            <span style="color:#888;font-size:.82rem" x-text="' ' + s.unite"></span>
                        </td>
                        <td x-text="s.qty_min"></td>
                        <td>
                            <span :class="{
                                'badge badge--danger':  s.statut === 'rupture',
                                'badge badge--warning': s.statut === 'alerte',
                                'badge badge--success': s.statut === 'ok',
                            }" x-text="s.statut === 'rupture' ? 'Rupture' : s.statut === 'alerte' ? 'Alerte' : 'OK'"></span>
                        </td>
                        <td>
                            <button class="btn btn--ghost btn--sm" @click="ouvrirAjust(s)" title="Ajuster">
                                <i class="fas fa-edit"></i>
                            </button>
                        </td>
                    </tr>
                </template>
                <tr x-show="loading">
                    <td colspan="6" class="text-center" style="padding:2rem">
                        <i class="fas fa-spinner fa-spin"></i> Chargement...
                    </td>
                </tr>
                <tr x-show="!loading && items.length === 0">
                    <td colspan="6" class="table-empty">
                        <i class="fas fa-boxes"></i>
                        <p>Aucun stock enregistré pour ce magasin.</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem" x-show="total > 0">
        <span style="font-size:.875rem;color:#888"
              x-text="'Affichage de ' + ((currentPage-1)*perPage+1) + ' à ' + Math.min(currentPage*perPage,total) + ' sur ' + total + ' lignes'">
        </span>
        <div style="display:flex;align-items:center;gap:.5rem">
            <button @click="changePage(currentPage-1)" :disabled="currentPage<=1" class="btn btn--outline btn--sm">
                <i class="fas fa-chevron-left"></i> Précédent
            </button>
            <span style="font-size:.875rem;padding:0 .5rem">
                Page <span x-text="currentPage"></span> / <span x-text="lastPage"></span>
            </span>
            <button @click="changePage(currentPage+1)" :disabled="currentPage>=lastPage" class="btn btn--outline btn--sm">
                Suivant <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </div>

    {{-- Modal ajustement partagé --}}
    <x-ui.modal id="modal-ajustement" title="Ajuster le stock">
        <template x-if="ajustItem">
            <form method="POST" action="{{ route('stock.ajustement') }}">
                @csrf
                <input type="hidden" name="article_id" :value="ajustItem.article_id">
                <input type="hidden" name="magasin_id" :value="ajustItem.magasin_id">
                <div class="form-group">
                    <label>Article</label>
                    <input type="text" class="form-control" :value="ajustItem.article" readonly>
                </div>
                <div class="form-group">
                    <label>Nouvelle quantité</label>
                    <input type="number" name="qty_nouveau" class="form-control"
                           x-model="ajustQty" min="0" required>
                </div>
                <div class="form-group">
                    <label>Notes (facultatif)</label>
                    <input type="text" name="notes" class="form-control"
                           x-model="ajustNotes" placeholder="Raison de l'ajustement...">
                </div>
                <button type="submit" class="btn btn--primary">Confirmer</button>
            </form>
        </template>
    </x-ui.modal>

</div>

</x-layout.app>
