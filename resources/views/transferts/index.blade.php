<x-layout.app title="Transferts inter-magasins">

<div x-data="transfertsSearch()">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Transferts de stock</h1>
            <p>Mouvements inter-magasins</p>
        </div>
        <x-ui.button href="{{ route('transferts.create') }}" color="primary">
            <i class="fas fa-exchange-alt"></i> Nouveau transfert
        </x-ui.button>
    </div>

    {{-- Filtre statut --}}
    <div class="filter-bar">
        <x-ui.select wrapper-class="filter-bar__select" x-model="filters.statut" @change="filtrer()" aria-label="Statut">
            <option value="">Tous les statuts</option>
            <option value="en_attente">En attente</option>
            <option value="confirmé">Confirmés</option>
            <option value="annulé">Annulés</option>
        </x-ui.select>
    </div>

    <div class="table-wrapper" :class="{ 'is-fetching': loading }">
        <table class="table">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Articles</th>
                    <th>Source</th>
                    <th>Destination</th>
                    <th class="cell-num">Qté totale</th>
                    <th>Statut</th>
                    <th>Initié par</th>
                    <th>Date</th>
                    <th class="cell-num">Actions</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="t in items" :key="t.id">
                    <tr>
                        <td><code style="font-size:.75rem" x-text="t.numero"></code></td>
                        <td :title="t.articles">
                            <span style="font-weight:500" x-text="t.article"></span>
                            <span class="badge badge--sm badge--primary" x-show="t.nb_articles > 1"
                                  x-text="'+' + (t.nb_articles - 1) + (t.nb_articles > 2 ? ' autres' : ' autre')"></span>
                        </td>
                        <td x-text="t.source"></td>
                        <td x-text="t.destination"></td>
                        <td class="cell-num"><strong x-text="t.quantite"></strong></td>
                        <td>
                            <span :class="{
                                'badge badge--warning': t.statut === 'en_attente',
                                'badge badge--success': t.statut === 'confirmé',
                                'badge badge--danger':  t.statut === 'annulé',
                            }" x-text="t.statut === 'en_attente' ? 'En attente' : t.statut.charAt(0).toUpperCase() + t.statut.slice(1)"></span>
                        </td>
                        <td style="font-size:.82rem" x-text="t.user"></td>
                        <td style="font-size:.82rem" x-text="t.date"></td>
                        <td class="cell-actions">
                            <a :href="'/transferts/' + t.id" class="btn btn--outline btn--sm" title="Voir le détail">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                </template>
                <tr x-show="loading">
                    <td colspan="9" class="text-center p-6">
                        <i class="fas fa-spinner fa-spin"></i> Chargement...
                    </td>
                </tr>
                <tr x-show="!loading && items.length === 0">
                    <td colspan="9" class="table-empty">
                        <i class="fas fa-exchange-alt"></i>
                        <p>Aucun transfert enregistré.</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <x-ui.pagination label="transferts" />

</div>

</x-layout.app>
