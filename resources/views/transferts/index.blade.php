<x-layout.app title="Transferts inter-magasins">

<div x-data="transfertsSearch()" x-init="init()">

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
    <div style="display:flex;gap:.75rem;margin-bottom:1.5rem">
        <select class="form-control" style="max-width:200px"
                x-model="filters.statut" @change="filtrer()">
            <option value="">Tous les statuts</option>
            <option value="en_attente">En attente</option>
            <option value="confirmé">Confirmés</option>
            <option value="annulé">Annulés</option>
        </select>
    </div>

    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Article</th>
                    <th>Source</th>
                    <th>Destination</th>
                    <th>Qté</th>
                    <th>Statut</th>
                    <th>Initié par</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="t in items" :key="t.id">
                    <tr>
                        <td><code style="font-size:.75rem" x-text="t.numero"></code></td>
                        <td>
                            <div style="font-weight:500" x-text="t.article"></div>
                            <div style="font-size:.75rem;color:#888" x-text="t.code"></div>
                        </td>
                        <td x-text="t.source"></td>
                        <td x-text="t.destination"></td>
                        <td>
                            <strong x-text="t.quantite"></strong>
                            <span style="color:#888;font-size:.82rem" x-text="' ' + t.unite"></span>
                        </td>
                        <td>
                            <span :class="{
                                'badge badge--warning': t.statut === 'en_attente',
                                'badge badge--success': t.statut === 'confirmé',
                                'badge badge--danger':  t.statut === 'annulé',
                            }" x-text="t.statut === 'en_attente' ? 'En attente' : t.statut.charAt(0).toUpperCase() + t.statut.slice(1)"></span>
                        </td>
                        <td style="font-size:.82rem" x-text="t.user"></td>
                        <td style="font-size:.82rem" x-text="t.date"></td>
                        <td>
                            <a :href="'/transferts/' + t.id" class="btn btn--outline btn--sm">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                </template>
                <tr x-show="loading">
                    <td colspan="9" class="text-center" style="padding:2rem">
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
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem" x-show="total > 0">
        <span style="font-size:.875rem;color:#888"
              x-text="'Affichage de ' + ((currentPage-1)*perPage+1) + ' à ' + Math.min(currentPage*perPage,total) + ' sur ' + total + ' transferts'">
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

</div>

</x-layout.app>
