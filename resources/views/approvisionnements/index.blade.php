<x-layout.app title="Approvisionnements">

<div x-data="approsSearch()">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Approvisionnements</h1>
            <p>Commandes fournisseurs</p>
        </div>
        <x-ui.button href="{{ route('approvisionnements.create') }}" color="primary">
            <i class="fas fa-plus"></i> Nouvel approvisionnement
        </x-ui.button>
    </div>

    {{-- Filtres centrés --}}
    <div class="filter-bar">
        <div class="field-icon">
            <i class="fas fa-search"></i>
            <input type="search" x-model="filters.search" @input.debounce.300ms="filtrer()"
                   class="form-control" placeholder="Rechercher (n° appro, fournisseur, magasin)...">
        </div>
        <x-ui.select wrapper-class="filter-bar__select" x-model="filters.statut" @change="filtrer()" aria-label="Statut">
            <option value="">Tous les statuts</option>
            <option value="brouillon">Brouillon</option>
            <option value="reçu">Reçu</option>
            <option value="annulé">Annulé</option>
        </x-ui.select>
    </div>

    <div class="table-wrapper" :class="{ 'is-fetching': loading }">
        <table class="table">
            <thead>
                <tr>
                    <th>N° Appro</th>
                    <th>Date commande</th>
                    <th>Fournisseur</th>
                    <th>Magasin</th>
                    <th class="cell-num">Montant</th>
                    <th>Statut</th>
                    <th class="cell-num">Actions</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="a in items" :key="a.id">
                    <tr>
                        <td><strong x-text="a.numero"></strong></td>
                        <td x-text="a.date_commande"></td>
                        <td x-text="a.fournisseur"></td>
                        <td x-text="a.magasin"></td>
                        <td class="cell-num" x-text="formatMontant(a.montant_total) + ' FCFA'"></td>
                        <td>
                            <span :class="{
                                'badge badge--info':    a.statut === 'brouillon',
                                'badge badge--success': a.statut === 'reçu',
                                'badge badge--danger':  a.statut === 'annulé',
                            }" x-text="a.statut.charAt(0).toUpperCase() + a.statut.slice(1)"></span>
                        </td>
                        <td class="cell-actions">
                            <a :href="'/approvisionnements/' + a.id" class="btn btn--outline btn--sm" title="Voir le détail">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                </template>
                <tr x-show="loading">
                    <td colspan="7" class="text-center p-6">
                        <i class="fas fa-spinner fa-spin"></i> Chargement...
                    </td>
                </tr>
                <tr x-show="!loading && items.length === 0">
                    <td colspan="7" class="table-empty">
                        <i class="fas fa-truck"></i>
                        <p>Aucun approvisionnement trouvé.</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <x-ui.pagination label="approvisionnements" />

</div>

</x-layout.app>
