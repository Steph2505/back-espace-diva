<x-layout.app title="Mouvements de stock">

<div x-data="{
    ...mouvementsSearch(),
    magasinsData: @json($magasins->map(fn($m) => ['id' => $m->id, 'entitled' => $m->entitled])),
}" x-init="init()">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Mouvements de stock</h1>
            <p>Historique des entrées et sorties</p>
        </div>
    </div>

    {{-- Filtres --}}
    <div style="display:flex;gap:.75rem;margin-bottom:1.5rem;flex-wrap:wrap">
        <select class="form-control" style="max-width:200px"
                x-model="filters.magasin_id" @change="filtrer()">
            <option value="">Tous les magasins</option>
            <template x-for="m in magasinsData" :key="m.id">
                <option :value="m.id" x-text="m.entitled"></option>
            </template>
        </select>
        <select class="form-control" style="max-width:160px"
                x-model="filters.type" @change="filtrer()">
            <option value="">Tous les types</option>
            <option value="entree">Entrée</option>
            <option value="sortie">Sortie</option>
            <option value="ajustement">Ajustement</option>
            <option value="retour">Retour</option>
        </select>
        <input type="text" x-model="filters.search" @input.debounce.300ms="filtrer()"
               class="form-control" style="max-width:220px" placeholder="Rechercher un article...">
    </div>

    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Article</th>
                    <th>Magasin</th>
                    <th>Type</th>
                    <th>Quantité</th>
                    <th>Avant</th>
                    <th>Après</th>
                    <th>Référence</th>
                    <th>Utilisateur</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="m in items" :key="m.id">
                    <tr>
                        <td style="font-size:.82rem" x-text="m.date"></td>
                        <td x-text="m.article"></td>
                        <td x-text="m.magasin"></td>
                        <td>
                            <span :class="{
                                'badge badge--success': m.type === 'entree',
                                'badge badge--danger':  m.type === 'sortie',
                                'badge badge--info':    m.type === 'ajustement',
                                'badge badge--warning': m.type === 'retour',
                            }" x-text="m.type.charAt(0).toUpperCase() + m.type.slice(1)"></span>
                        </td>
                        <td>
                            <span :class="m.type === 'entree' ? 'text-success' : 'text-danger'"
                                  style="font-weight:600"
                                  x-text="(m.type === 'entree' ? '+' : '-') + m.quantite"></span>
                        </td>
                        <td x-text="m.qty_avant"></td>
                        <td x-text="m.qty_apres"></td>
                        <td style="font-size:.75rem;color:#888">
                            <span x-show="m.reference_type"
                                  x-text="m.reference_type + ' #' + m.reference_id"></span>
                            <span x-show="!m.reference_type">—</span>
                        </td>
                        <td x-text="m.user"></td>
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
                        <p>Aucun mouvement enregistré.</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem" x-show="total > 0">
        <span style="font-size:.875rem;color:#888"
              x-text="'Affichage de ' + ((currentPage-1)*perPage+1) + ' à ' + Math.min(currentPage*perPage,total) + ' sur ' + total + ' mouvements'">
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
