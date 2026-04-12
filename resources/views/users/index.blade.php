<x-layout.app title="Utilisateurs">

{{-- Injecter les données serveur pour Alpine --}}
<script>
    window.__profils      = @json($profils->map(fn($p) => ['id' => $p->id, 'name' => $p->name, 'code' => $p->code]));
    window.__magasins     = @json($magasins->map(fn($m) => ['id' => $m->id, 'entitled' => $m->entitled]));
    window.__accessRights = @json($accessRights->map(fn($r) => ['id' => $r->id, 'name' => $r->name, 'code' => $r->code]));
</script>

<div x-data="usersSearch()" x-init="init()">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Utilisateurs</h1>
        </div>
        <button class="btn btn--primary" @click="$dispatch('open-modal', 'modal-user')">
            <i class="fas fa-plus"></i> Nouvel utilisateur
        </button>
    </div>

    {{-- Barre de recherche AJAX --}}
    <div style="margin-bottom:1.5rem;max-width:320px">
        <input type="text" x-model="filters.search" @input.debounce.300ms="filtrer()"
               class="form-control" placeholder="Rechercher par nom, email...">
    </div>

    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Email</th>
                    <th>Profil</th>
                    <th>Magasins</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="u in items" :key="u.id">
                    <tr>
                        <td>
                            <strong x-text="(u.first_name || '') + ' ' + (u.last_name || '')"></strong>
                        </td>
                        <td x-text="u.email"></td>
                        <td>
                            <span x-text="u.profil_name"
                                  :style="u.profil_code === 'super_admin' ? 'color:#7B3FA0;font-weight:600' : ''"></span>
                        </td>
                        <td>
                            <template x-if="u.magasins && u.magasins.length > 0">
                                <div style="display:flex;flex-wrap:wrap;gap:.25rem">
                                    <template x-for="m in u.magasins" :key="m.id">
                                        <span style="display:inline-block;padding:.15rem .5rem;background:#e0e7ff;color:#4f46e5;border-radius:4px;font-size:.75rem"
                                              x-text="m.entitled"></span>
                                    </template>
                                </div>
                            </template>
                            <template x-if="!u.magasins || u.magasins.length === 0">
                                <span style="color:#9ca3af">—</span>
                            </template>
                        </td>
                        <td>
                            <span :class="u.status ? 'badge badge--success' : 'badge badge--danger'"
                                  x-text="u.status ? 'Actif' : 'Bloqué'"></span>
                        </td>
                        <td>
                            <button class="btn btn--outline btn--sm" @click="ouvrirEdit(u)" title="Modifier">
                                <i class="fas fa-pen"></i>
                            </button>
                            <button class="btn btn--ghost btn--sm" @click="changerStatut(u.id)"
                                    :title="u.status ? 'Bloquer' : 'Activer'">
                                <i :class="u.status ? 'fas fa-toggle-on text-success' : 'fas fa-toggle-off text-danger'"></i>
                            </button>
                            <button class="btn btn--outline-danger btn--sm" @click="supprimerUser(u.id)" title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                </template>
                <tr x-show="loading">
                    <td colspan="6" class="text-center" style="padding:2rem">
                        <i class="fas fa-spinner fa-spin"></i> Chargement...
                    </td>
                </tr>
                <tr x-show="!loading && items.length === 0">
                    <td colspan="6" class="table-empty">
                        <i class="fas fa-user-slash"></i>
                        <p>Aucun utilisateur trouvé.</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem" x-show="total > 0">
        <span style="font-size:.875rem;color:#888"
              x-text="'Affichage de ' + ((currentPage-1)*perPage+1) + ' à ' + Math.min(currentPage*perPage,total) + ' sur ' + total + ' utilisateurs'">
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

    {{-- Modal modifier utilisateur (shared) --}}
    <x-ui.modal id="modal-edit-user" title="Modifier l'utilisateur">
        <template x-if="editUser">
            <form method="POST" :action="'/users/' + editUser.id">
                @csrf @method('PUT')

                {{-- Noms --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:.75rem">
                    <div class="form-group">
                        <label>Prénom *</label>
                        <input type="text" name="first_name" class="form-control" x-model="editUser.first_name" required>
                    </div>
                    <div class="form-group">
                        <label>Nom *</label>
                        <input type="text" name="last_name" class="form-control" x-model="editUser.last_name" required>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:.75rem">
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" class="form-control" x-model="editUser.email" required>
                    </div>
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="text" name="phone" class="form-control" x-model="editUser.phone">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:.75rem">
                    <label>Profil *</label>
                    <select name="profil_id" class="form-control" x-model="editUser.profil_id" required>
                        <option value="">-- Choisir --</option>
                        <template x-for="p in profils" :key="p.id">
                            <option :value="p.id" x-text="p.name" :selected="editUser.profil_id == p.id"></option>
                        </template>
                    </select>
                </div>

                {{-- Magasins multi-select ergonomique --}}
                <div class="form-group" style="margin-bottom:.75rem">
                    <label style="font-weight:600;margin-bottom:.4rem;display:block">Magasins accessibles</label>
                    <div style="border:1px solid #e5e7eb;border-radius:.5rem;padding:.5rem;max-height:140px;overflow-y:auto;display:flex;flex-wrap:wrap;gap:.35rem">
                        <template x-for="m in magasins" :key="m.id">
                            <label style="display:inline-flex;align-items:center;gap:.35rem;padding:.3rem .6rem;border-radius:.375rem;cursor:pointer;font-size:.82rem;border:1px solid transparent;transition:all .15s"
                                   :style="hasMagasin(m.id) ? 'background:#ede9fe;border-color:#7B3FA0;color:#7B3FA0;font-weight:600' : 'background:#f9fafb;border-color:#e5e7eb;color:#555'"
                                   @click.prevent="toggleMagasin(m.id)">
                                <i :class="hasMagasin(m.id) ? 'fas fa-check-square' : 'far fa-square'" style="font-size:.85rem"></i>
                                <span x-text="m.entitled"></span>
                                {{-- Hidden inputs pour chaque magasin sélectionné --}}
                                <template x-if="hasMagasin(m.id)">
                                    <input type="hidden" name="magasin_ids[]" :value="m.id">
                                </template>
                            </label>
                        </template>
                        <template x-if="magasins.length === 0">
                            <span style="color:#9ca3af;font-size:.82rem;padding:.25rem">Aucun magasin disponible</span>
                        </template>
                    </div>
                </div>

                {{-- Droits d'accès --}}
                <div class="form-group" style="margin-bottom:1rem">
                    <label style="font-weight:600;margin-bottom:.4rem;display:block">Droits d'accès spécifiques</label>
                    <div style="border:1px solid #e5e7eb;border-radius:.5rem;padding:.5rem;max-height:180px;overflow-y:auto;display:flex;flex-direction:column;gap:.2rem">
                        <template x-for="r in accessRights" :key="r.id">
                            <label style="display:inline-flex;align-items:center;gap:.5rem;padding:.25rem .4rem;border-radius:.25rem;cursor:pointer;font-size:.8rem"
                                   :style="hasRight(r.id) ? 'background:#f0faf4;color:#1a7a40;font-weight:600' : 'color:#555'">
                                <input type="checkbox" :value="r.id" name="access_right_ids[]"
                                       :checked="hasRight(r.id)"
                                       @change="toggleRight(r.id)"
                                       style="width:14px;height:14px;accent-color:#7B3FA0">
                                <span x-text="r.name"></span>
                            </label>
                        </template>
                    </div>
                </div>

                <button type="submit" class="btn btn--primary">
                    <i class="fas fa-save"></i> Mettre à jour
                </button>
            </form>
        </template>
    </x-ui.modal>

</div>{{-- fin usersSearch --}}

{{-- Modal créer utilisateur --}}
<x-ui.modal id="modal-user" title="Nouvel utilisateur">
    <form method="POST" action="{{ route('users.store') }}">
        @csrf
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:.75rem">
            <div class="form-group">
                <label>Prénom *</label>
                <input type="text" name="first_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Nom *</label>
                <input type="text" name="last_name" class="form-control" required>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:.75rem">
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Téléphone</label>
                <input type="text" name="phone" class="form-control">
            </div>
        </div>
        <div class="form-group" style="margin-bottom:.75rem">
            <label>Profil *</label>
            <select name="profil_id" class="form-control" required>
                <option value="">-- Choisir --</option>
                @foreach($profils as $p)
                <option value="{{ $p->id }}">{{ $p->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- Magasins --}}
        <div class="form-group" style="margin-bottom:.75rem">
            <label style="font-weight:600;display:block;margin-bottom:.4rem">Magasins accessibles</label>
            <div style="border:1px solid #e5e7eb;border-radius:.5rem;padding:.5rem;max-height:130px;overflow-y:auto;display:flex;flex-wrap:wrap;gap:.35rem">
                @foreach($magasins as $m)
                <label style="display:inline-flex;align-items:center;gap:.35rem;padding:.3rem .6rem;border-radius:.375rem;cursor:pointer;font-size:.82rem;border:1px solid #e5e7eb;background:#f9fafb;color:#555">
                    <input type="checkbox" name="magasin_ids[]" value="{{ $m->id }}" style="width:14px;height:14px;accent-color:#7B3FA0">
                    {{ $m->entitled }}
                </label>
                @endforeach
            </div>
        </div>

        {{-- Droits d'accès --}}
        <div class="form-group" style="margin-bottom:1rem">
            <label style="font-weight:600;display:block;margin-bottom:.4rem">Droits d'accès</label>
            <div style="border:1px solid #e5e7eb;border-radius:.5rem;padding:.5rem;max-height:180px;overflow-y:auto;display:flex;flex-direction:column;gap:.2rem">
                @foreach($accessRights as $r)
                <label style="display:inline-flex;align-items:center;gap:.5rem;padding:.25rem .4rem;font-size:.8rem;cursor:pointer;color:#555">
                    <input type="checkbox" name="access_right_ids[]" value="{{ $r->id }}" style="width:14px;height:14px;accent-color:#7B3FA0">
                    {{ $r->name }}
                </label>
                @endforeach
            </div>
        </div>

        <button type="submit" class="btn btn--primary">
            <i class="fas fa-save"></i> Créer l'utilisateur
        </button>
    </form>
</x-ui.modal>

</x-layout.app>
