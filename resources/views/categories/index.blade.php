<x-layout.app title="Catégories">

<div x-data="categoriesSearch()" x-init="init()">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Catégories</h1>
            <p>Catégories des produits capillaires</p>
        </div>
        <button class="btn btn--primary" @click="$dispatch('open-modal', 'modal-categorie')">
            <i class="fas fa-plus"></i> Nouvelle catégorie
        </button>
    </div>

    <div style="margin-bottom:1.5rem;max-width:320px">
        <input type="text" x-model="filters.search" @input.debounce.300ms="filtrer()"
               class="form-control" placeholder="Rechercher une catégorie...">
    </div>

    <div class="table-wrapper" style="max-width:700px">
        <table class="table">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Code</th>
                    <th>Nb articles</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="c in items" :key="c.id">
                    <tr>
                        <td><strong x-text="c.entitled"></strong></td>
                        <td><code x-text="c.code"></code></td>
                        <td x-text="c.articles_count"></td>
                        <td>
                            <button class="btn btn--outline btn--sm" @click="ouvrirEdit(c)" title="Modifier">
                                <i class="fas fa-pen"></i>
                            </button>
                            <button class="btn btn--outline-danger btn--sm" @click="supprimerCategorie(c.id)" title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                </template>
                <tr x-show="loading">
                    <td colspan="4" class="text-center" style="padding:2rem">
                        <i class="fas fa-spinner fa-spin"></i> Chargement...
                    </td>
                </tr>
                <tr x-show="!loading && items.length === 0">
                    <td colspan="4" class="table-empty">
                        <i class="fas fa-folder-open"></i>
                        <p>Aucune catégorie trouvée.</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem" x-show="total > 0">
        <span style="font-size:.875rem;color:#888"
              x-text="'Page ' + currentPage + ' / ' + lastPage + ' — ' + total + ' catégorie(s)'">
        </span>
        <div style="display:flex;align-items:center;gap:.5rem">
            <button @click="changePage(currentPage-1)" :disabled="currentPage<=1" class="btn btn--outline btn--sm">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button @click="changePage(currentPage+1)" :disabled="currentPage>=lastPage" class="btn btn--outline btn--sm">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </div>

    {{-- Modal édition partagée --}}
    <x-ui.modal id="modal-edit-categorie" title="Modifier la catégorie">
        <template x-if="editCat">
            <form method="POST" :action="'/categories/' + editCat.id">
                @csrf @method('PUT')
                <div class="form-group">
                    <label>Nom *</label>
                    <input type="text" name="entitled" class="form-control" x-model="editCat.entitled" required>
                </div>
                <div class="form-group">
                    <label>Code *</label>
                    <input type="text" name="code" class="form-control" x-model="editCat.code" required>
                </div>
                <button type="submit" class="btn btn--primary">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
            </form>
        </template>
    </x-ui.modal>

</div>{{-- fin categoriesSearch --}}

{{-- Modal nouvelle catégorie --}}
<x-ui.modal id="modal-categorie" title="Nouvelle catégorie">
    <form method="POST" action="{{ route('categories.store') }}">
        @csrf
        <div class="form-group">
            <label>Nom *</label>
            <input type="text" name="entitled" class="form-control" placeholder="ex: Mèches, Huiles..." required>
        </div>
        <div class="form-group">
            <label>Code *</label>
            <input type="text" name="code" class="form-control" placeholder="ex: MECHE, HUILE..." required>
        </div>
        <button type="submit" class="btn btn--primary">
            <i class="fas fa-save"></i> Enregistrer
        </button>
    </form>
</x-ui.modal>

</x-layout.app>
