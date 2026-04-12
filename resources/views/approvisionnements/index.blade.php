<x-layout.app title="Approvisionnements">

<div x-data="approsSearch()" x-init="init()">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Approvisionnements</h1>
            <p>Commandes fournisseurs</p>
        </div>
        <x-ui.button href="{{ route('approvisionnements.create') }}" color="primary">
            <i class="fas fa-plus"></i> Nouvel approvisionnement
        </x-ui.button>
    </div>

    {{-- Filtres --}}
    <div style="display:flex;gap:.75rem;margin-bottom:1.5rem;flex-wrap:wrap">
        <input type="text" x-model="filters.search" @input.debounce.300ms="filtrer()"
               class="form-control" style="max-width:220px" placeholder="N° appro, fournisseur...">
        <select class="form-control" style="max-width:160px"
                x-model="filters.statut" @change="filtrer()">
            <option value="">Tous les statuts</option>
            <option value="brouillon">Brouillon</option>
            <option value="reçu">Reçu</option>
            <option value="annulé">Annulé</option>
        </select>
    </div>

    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>N° Appro</th>
                    <th>Date commande</th>
                    <th>Fournisseur</th>
                    <th>Magasin</th>
                    <th>Montant</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="a in items" :key="a.id">
                    <tr>
                        <td><strong x-text="a.numero"></strong></td>
                        <td x-text="a.date_commande"></td>
                        <td x-text="a.fournisseur"></td>
                        <td x-text="a.magasin"></td>
                        <td x-text="formatMontant(a.montant_total) + ' FCFA'"></td>
                        <td>
                            <span :class="{
                                'badge badge--info':    a.statut === 'brouillon',
                                'badge badge--success': a.statut === 'reçu',
                                'badge badge--danger':  a.statut === 'annulé',
                            }" x-text="a.statut.charAt(0).toUpperCase() + a.statut.slice(1)"></span>
                        </td>
                        <td>
                            <a :href="'/approvisionnements/' + a.id" class="btn btn--outline btn--sm">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                </template>
                <tr x-show="loading">
                    <td colspan="7" class="text-center" style="padding:2rem">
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
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem" x-show="total > 0">
        <span style="font-size:.875rem;color:#888"
              x-text="'Affichage de ' + ((currentPage-1)*perPage+1) + ' à ' + Math.min(currentPage*perPage,total) + ' sur ' + total + ' approvisionnements'">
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
