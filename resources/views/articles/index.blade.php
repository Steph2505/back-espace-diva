<x-layout.app title="Articles">

<div x-data="articlesSearch()">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Articles</h1>
            <p>Catalogue des produits capillaires</p>
        </div>
        <x-ui.button href="{{ route('articles.create') }}" color="primary">
            <i class="fas fa-plus"></i> Nouvel article
        </x-ui.button>
    </div>

    {{-- Suppression réussie --}}
    <div x-show="flash" x-cloak x-transition>
        <x-ui.alert type="success"><span x-text="flash"></span></x-ui.alert>
    </div>

    {{-- Recherche centrée --}}
    <div class="search-bar field-icon">
        <i class="fas fa-search"></i>
        <input type="search" x-model="filters.search" @input.debounce.300ms="filtrer()"
               class="form-control" placeholder="Rechercher un article (désignation ou code)...">
    </div>

    <div class="table-wrapper" :class="{ 'is-fetching': loading }">
        <table class="table">
            <thead>
                <tr>
                    <th>Article</th>
                    <th>Catégorie</th>
                    <th>Code</th>
                    <th>Prix vente</th>
                    <th>Prix achat</th>
                    <th>Unité</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="a in items" :key="a.id">
                    <tr>
                        <td>
                            <div style="font-weight:500" x-text="a.entitled"></div>
                        </td>
                        <td x-text="a.categorie"></td>
                        <td><code style="font-size:.8rem" x-text="a.code"></code></td>
                        <td x-text="formatMontant(a.prix_vente_detail) + ' FCFA'"></td>
                        <td x-text="formatMontant(a.prix_achat) + ' FCFA'"></td>
                        <td x-text="a.unite"></td>
                        <td>
                            <div style="display:flex;gap:.4rem">
                                <a :href="'/articles/' + a.id + '/edit'" class="btn btn--outline btn--sm">
                                    <i class="fas fa-pen"></i>
                                </a>
                                <button class="btn btn--outline-danger btn--sm" :class="{ 'is-blocked': a.delete_blocker }"
                                        :title="a.delete_blocker || 'Supprimer'" @click="supprimerArticle(a)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                </template>
                <tr x-show="loading">
                    <td colspan="9" class="text-center p-6" >
                        <i class="fas fa-spinner fa-spin"></i> Chargement...
                    </td>
                </tr>
                <tr x-show="!loading && items.length === 0">
                    <td colspan="9" class="table-empty">
                        <i class="fas fa-box-open"></i>
                        <p>Aucun article trouvé.</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <x-ui.pagination label="articles" />

</div>

</x-layout.app>
