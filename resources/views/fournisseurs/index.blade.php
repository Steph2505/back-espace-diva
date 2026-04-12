<x-layout.app title="Fournisseurs">

<div x-data="fournisseursSearch()" x-init="init()">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Fournisseurs</h1>
        </div>
        <button class="btn btn--primary" @click="$dispatch('open-modal', 'modal-fournisseur')">
            <i class="fas fa-plus"></i> Nouveau fournisseur
        </button>
    </div>

    <div style="margin-bottom:1.5rem;max-width:320px">
        <input type="text" x-model="filters.search" @input.debounce.300ms="filtrer()"
               class="form-control" placeholder="Rechercher un fournisseur...">
    </div>

    <div class="table-wrapper">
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
                                <span style="color:#888;font-size:.82rem" x-text="' — ' + f.contact"></span>
                            </template>
                        </td>
                        <td x-text="f.entreprise || '—'"></td>
                        <td x-text="f.telephone || '—'"></td>
                        <td x-text="f.email || '—'"></td>
                        <td>
                            <button class="btn btn--outline btn--sm" @click="ouvrirEdit(f)" title="Modifier">
                                <i class="fas fa-pen"></i>
                            </button>
                            <button class="btn btn--outline-danger btn--sm" @click="supprimerFournisseur(f.id)" title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                </template>
                <tr x-show="loading">
                    <td colspan="5" class="text-center" style="padding:2rem">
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
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem" x-show="total > 0">
        <span style="font-size:.875rem;color:#888"
              x-text="'Affichage de ' + ((currentPage-1)*perPage+1) + ' à ' + Math.min(currentPage*perPage,total) + ' sur ' + total + ' fournisseurs'">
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

    {{-- Modal édition partagée --}}
    <x-ui.modal id="modal-edit-fournisseur" title="Modifier le fournisseur">
        <template x-if="editFourn">
            <form method="POST" :action="'/fournisseurs/' + editFourn.id">
                @csrf @method('PUT')
                <div class="form-group">
                    <label>Nom *</label>
                    <input type="text" name="nom" class="form-control" x-model="editFourn.nom" required>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="text" name="telephone" class="form-control" x-model="editFourn.telephone">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" x-model="editFourn.email">
                    </div>
                </div>
                <div class="form-group">
                    <label>Entreprise</label>
                    <input type="text" name="entreprise" class="form-control" x-model="editFourn.entreprise">
                </div>
                <button type="submit" class="btn btn--primary">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
            </form>
        </template>
    </x-ui.modal>

</div>{{-- fin fournisseursSearch --}}

{{-- Modal nouveau fournisseur --}}
<x-ui.modal id="modal-fournisseur" title="Nouveau fournisseur">
    <form method="POST" action="{{ route('fournisseurs.store') }}">
        @csrf
        <div class="form-group">
            <label>Nom *</label>
            <input type="text" name="nom" class="form-control" required>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
            <div class="form-group">
                <label>Contact</label>
                <input type="text" name="contact" class="form-control">
            </div>
            <div class="form-group">
                <label>Téléphone</label>
                <input type="text" name="telephone" class="form-control">
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="form-control">
            </div>
            <div class="form-group">
                <label>Entreprise</label>
                <input type="text" name="entreprise" class="form-control">
            </div>
        </div>
        <div class="form-group">
            <label>Adresse</label>
            <textarea name="adresse" class="form-control" rows="2"></textarea>
        </div>
        <button type="submit" class="btn btn--primary">
            <i class="fas fa-save"></i> Enregistrer
        </button>
    </form>
</x-ui.modal>

</x-layout.app>
