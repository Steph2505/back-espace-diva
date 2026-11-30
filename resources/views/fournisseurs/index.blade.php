<x-layout.app title="Fournisseurs">

<div x-data="fournisseursSearch()">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Fournisseurs</h1>
        </div>
        <button class="btn btn--primary" @click="$dispatch('open-modal', 'modal-fournisseur')">
            <i class="fas fa-plus"></i> Nouveau fournisseur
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
               class="form-control" placeholder="Rechercher un fournisseur (nom, entreprise, téléphone, e-mail)...">
    </div>

    <div class="table-wrapper" :class="{ 'is-fetching': loading }">
        <table class="table">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Entreprise</th>
                    <th>Téléphone</th>
                    <th>Email</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="f in items" :key="f.id">
                    <tr>
                        <td>
                            <strong x-text="f.nom"></strong>
                            <template x-if="f.contact">
                                <span class="fs-sm text-muted"  x-text="' — ' + f.contact"></span>
                            </template>
                        </td>
                        <td x-text="f.entreprise || '—'"></td>
                        <td x-text="f.telephone || '—'"></td>
                        <td x-text="f.email || '—'"></td>
                        <td>
                            <button class="btn btn--outline btn--sm" @click="ouvrirEdit(f)" title="Modifier">
                                <i class="fas fa-pen"></i>
                            </button>
                            <button class="btn btn--outline-danger btn--sm" :class="{ 'is-blocked': f.delete_blocker }"
                                    :title="f.delete_blocker || 'Supprimer'" @click="supprimerFournisseur(f)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                </template>
                <tr x-show="loading">
                    <td colspan="5" class="text-center p-6">
                        <i class="fas fa-spinner fa-spin"></i> Chargement...
                    </td>
                </tr>
                <tr x-show="!loading && items.length === 0">
                    <td colspan="5" class="table-empty">
                        <i class="fas fa-building"></i>
                        <p>Aucun fournisseur enregistré.</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <x-ui.pagination label="fournisseurs" />

    {{-- Modal édition partagée --}}
    <x-ui.modal id="modal-edit-fournisseur" title="Modifier le fournisseur">
        <template x-if="editFourn">
            <form method="POST" :action="'/fournisseurs/' + editFourn.id" data-confirm="Voulez-vous enregistrer les modifications de ce fournisseur ?">
                @csrf @method('PUT')
                <x-ui.input label="Nom" name="nom" required x-model="editFourn.nom" />
                <div class="form-row form-row--2">
                    <x-ui.input label="Téléphone" name="telephone" x-model="editFourn.telephone" />
                    <x-ui.input label="Email" name="email" type="email" x-model="editFourn.email" />
                </div>
                <x-ui.input label="Entreprise" name="entreprise" x-model="editFourn.entreprise" />
                <button type="submit" class="btn btn--primary">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
            </form>
        </template>
    </x-ui.modal>

</div>{{-- fin fournisseursSearch --}}

{{-- Modal nouveau fournisseur --}}
<x-ui.modal id="modal-fournisseur" title="Nouveau fournisseur">
    <form method="POST" action="{{ route('fournisseurs.store') }}" data-confirm="Voulez-vous enregistrer ce nouveau fournisseur ?">
        @csrf
        <x-ui.input label="Nom" name="nom" required />
        <div class="form-row form-row--2">
            <x-ui.input label="Contact" name="contact" />
            <x-ui.input label="Téléphone" name="telephone" />
        </div>
        <div class="form-row form-row--2">
            <x-ui.input label="Email" name="email" type="email" />
            <x-ui.input label="Entreprise" name="entreprise" />
        </div>
        <x-ui.textarea label="Adresse" name="adresse" rows="2" />
        <button type="submit" class="btn btn--primary">
            <i class="fas fa-save"></i> Enregistrer
        </button>
    </form>
</x-ui.modal>

</x-layout.app>
