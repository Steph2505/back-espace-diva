<x-layout.app title="Catégories">

<div x-data="categoriesSearch()">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Catégories</h1>
            <p>Catégories des produits capillaires</p>
        </div>
        <button class="btn btn--primary" @click="$dispatch('open-modal', 'modal-categorie')">
            <i class="fas fa-plus"></i> Nouvelle catégorie
        </button>
    </div>

    {{-- Suppression réussie --}}
    <div x-show="flash" x-cloak x-transition>
        <x-ui.alert type="success"><span x-text="flash"></span></x-ui.alert>
    </div>

    {{-- Recherche centrée --}}
    <div class="search-bar field-icon">
        <i class="fas fa-search"></i>
        <input type="search" x-model="filters.search" @input.debounce.300ms="filtrer()"
               class="form-control" placeholder="Rechercher une catégorie (nom ou code)...">
    </div>

    <div class="table-wrapper" :class="{ 'is-fetching': loading }">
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
                            <button class="btn btn--outline-danger btn--sm" :class="{ 'is-blocked': c.delete_blocker }"
                                    :title="c.delete_blocker || 'Supprimer'" @click="supprimerCategorie(c)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                </template>
                <tr x-show="loading">
                    <td colspan="4" class="text-center p-6">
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
    <x-ui.pagination label="catégorie(s)" compact />

    {{-- Modal édition partagée --}}
    <x-ui.modal id="modal-edit-categorie" title="Modifier la catégorie">
        <template x-if="editCat">
            <form method="POST" :action="'/categories/' + editCat.id" data-confirm="Voulez-vous enregistrer les modifications de cette catégorie ?">
                @csrf @method('PUT')
                <x-ui.input label="Nom" name="entitled" x-model="editCat.entitled" required />
                <x-ui.input label="Code" name="code" x-model="editCat.code" required />
                <button type="submit" class="btn btn--primary">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
            </form>
        </template>
    </x-ui.modal>

</div>{{-- fin categoriesSearch --}}

{{-- Modal nouvelle catégorie --}}
<x-ui.modal id="modal-categorie" title="Nouvelle catégorie">
    <form method="POST" action="{{ route('categories.store') }}" data-confirm="Voulez-vous enregistrer cette nouvelle catégorie ?">
        @csrf
        <x-ui.input label="Nom" name="entitled" placeholder="ex: Mèches, Huiles..." required />
        <x-ui.input label="Code" name="code" placeholder="ex: MECHE, HUILE..." required />
        <x-ui.button type="submit" icon="fas fa-save">Enregistrer</x-ui.button>
    </form>
</x-ui.modal>

</x-layout.app>
