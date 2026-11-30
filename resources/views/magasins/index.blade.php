<x-layout.app title="Magasins">

<div x-data="magasinsSearch()">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Magasins</h1>
        </div>
        <button class="btn btn--primary" @click="$dispatch('open-modal', 'modal-magasin')">
            <i class="fas fa-plus"></i> Nouveau magasin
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
               class="form-control" placeholder="Rechercher un magasin (nom ou localisation)...">
    </div>

    <div class="table-wrapper" :class="{ 'is-fetching': loading }">
        <table class="table">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Localisation</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="m in items" :key="m.id">
                    <tr>
                        <td><strong x-text="m.entitled"></strong></td>
                        <td x-text="m.localisation"></td>
                        <td x-text="m.description || '—'"></td>
                        <td>
                            <button class="btn btn--outline btn--sm" @click="ouvrirEdit(m)" title="Modifier">
                                <i class="fas fa-pen"></i>
                            </button>
<button class="btn btn--outline-danger btn--sm" :class="{ 'is-blocked': m.delete_blocker }"
                                    :title="m.delete_blocker || 'Supprimer'" @click="supprimerMagasin(m)">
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
                        <i class="fas fa-store"></i>
                        <p>Aucun magasin enregistré.</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <x-ui.pagination label="magasin(s)" compact />

    {{-- Modal édition partagée --}}
    <x-ui.modal id="modal-edit-magasin" title="Modifier le magasin">
        <template x-if="editMag">
            <form method="POST" :action="'/magasins/' + editMag.id" data-confirm="Voulez-vous enregistrer les modifications de ce magasin ?">
                @csrf @method('PUT')
                <x-ui.input label="Nom" name="entitled" required x-model="editMag.entitled" />
                <x-ui.input label="Localisation" name="localisation" required x-model="editMag.localisation" />
                <x-ui.textarea label="Description" name="description" rows="2" x-model="editMag.description" />
                <button type="submit" class="btn btn--primary">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
            </form>
        </template>
    </x-ui.modal>

</div>{{-- fin magasinsSearch --}}

{{-- Modal nouveau magasin --}}
<x-ui.modal id="modal-magasin" title="Nouveau magasin">
    <form method="POST" action="{{ route('magasins.store') }}" data-confirm="Voulez-vous enregistrer ce nouveau magasin ?">
        @csrf
        <x-ui.input label="Nom" name="entitled" required />
        <x-ui.input label="Localisation" name="localisation" required />
        <x-ui.textarea label="Description" name="description" rows="2" />
        <button type="submit" class="btn btn--primary">
            <i class="fas fa-save"></i> Enregistrer
        </button>
    </form>
</x-ui.modal>

</x-layout.app>
