<x-layout.app title="Magasins">

<div x-data="magasinsSearch()" x-init="init()">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Magasins</h1>
        </div>
        <button class="btn btn--primary" @click="$dispatch('open-modal', 'modal-magasin')">
            <i class="fas fa-plus"></i> Nouveau magasin
        </button>
    </div>

    <div style="margin-bottom:1.5rem;max-width:320px">
        <input type="text" x-model="filters.search" @input.debounce.300ms="filtrer()"
               class="form-control" placeholder="Rechercher un magasin...">
    </div>

    <div class="table-wrapper">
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
                            <button class="btn btn--outline-danger btn--sm" @click="supprimerMagasin(m.id)" title="Supprimer">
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
                        <i class="fas fa-store"></i>
                        <p>Aucun magasin enregistré.</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem" x-show="total > 0">
        <span style="font-size:.875rem;color:#888"
              x-text="'Page ' + currentPage + ' / ' + lastPage + ' — ' + total + ' magasin(s)'">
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
    <x-ui.modal id="modal-edit-magasin" title="Modifier le magasin">
        <template x-if="editMag">
            <form method="POST" :action="'/magasins/' + editMag.id">
                @csrf @method('PUT')
                <div class="form-group">
                    <label>Nom *</label>
                    <input type="text" name="entitled" class="form-control" x-model="editMag.entitled" required>
                </div>
                <div class="form-group">
                    <label>Localisation *</label>
                    <input type="text" name="localisation" class="form-control" x-model="editMag.localisation" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="2" x-model="editMag.description"></textarea>
                </div>
                <button type="submit" class="btn btn--primary">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
            </form>
        </template>
    </x-ui.modal>

</div>{{-- fin magasinsSearch --}}

{{-- Modal nouveau magasin --}}
<x-ui.modal id="modal-magasin" title="Nouveau magasin">
    <form method="POST" action="{{ route('magasins.store') }}">
        @csrf
        <div class="form-group">
            <label>Nom *</label>
            <input type="text" name="entitled" class="form-control" required>
        </div>
        <div class="form-group">
            <label>Localisation *</label>
            <input type="text" name="localisation" class="form-control" required>
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" class="form-control" rows="2"></textarea>
        </div>
        <button type="submit" class="btn btn--primary">
            <i class="fas fa-save"></i> Enregistrer
        </button>
    </form>
</x-ui.modal>

</x-layout.app>
