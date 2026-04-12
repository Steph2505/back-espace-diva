<x-layout.app title="Clients">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Clients</h1>
        </div>
        <button class="btn btn--primary" @click="$dispatch('open-modal', 'modal-client')">
            <i class="fas fa-plus"></i> Nouveau client
        </button>
    </div>

    <div x-data="clientsSearch()">

        {{-- Barre de recherche --}}
        <div style="margin-bottom:1.5rem;max-width:320px">
            <input type="text" x-model="searchQuery" @input.debounce.300ms="rechercher()"
                   class="form-control" placeholder="Rechercher par nom, téléphone...">
        </div>

        {{-- Tableau --}}
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Téléphone</th>
                        <th>Type</th>
                        <th>Total achats</th>
                        <th>Solde</th>
                        <th>Ristourne</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="c in clients" :key="c.id">
                        <tr>
                            <td>
                                <strong x-text="c.nom + ' ' + (c.prenom || '')"></strong>
                                <template x-if="c.email">
                                    <div style="font-size:.75rem;color:#888" x-text="c.email"></div>
                                </template>
                            </td>
                            <td x-text="c.telephone || '—'"></td>
                            <td>
                                <span :class="c.type_client === 'gros' ? 'badge badge--warning' : 'badge badge--info'"
                                      x-text="c.type_client.charAt(0).toUpperCase() + c.type_client.slice(1)">
                                </span>
                            </td>
                            <td x-text="formatMontant(c.total_achats) + ' FCFA'"></td>
                            <td>
                                <template x-if="c.solde < 0">
                                    <span style="color:#E74C3C;font-weight:600">
                                        <span x-text="'-' + formatMontant(Math.abs(c.solde)) + ' FCFA'"></span>
                                        <small style="font-size:.7rem;display:block;font-weight:400">Dette</small>
                                    </span>
                                </template>
                                <template x-if="c.solde > 0">
                                    <span style="color:#27AE60;font-weight:600">
                                        <span x-text="'+' + formatMontant(c.solde) + ' FCFA'"></span>
                                        <small style="font-size:.7rem;display:block;font-weight:400">Avoir</small>
                                    </span>
                                </template>
                                <template x-if="c.solde === 0">
                                    <span style="color:#888">—</span>
                                </template>
                            </td>
                            <td>
                                <template x-if="c.taux_ristourne > 0">
                                    <span style="color:#7B3FA0">
                                        <span x-text="c.taux_ristourne * c.total_achats / 100 + ' FCFA'"></span>
                                        <small style="color:#aaa" x-text="'(' + c.taux_ristourne + '%)'"></small>
                                    </span>
                                </template>
                                <template x-if="c.taux_ristourne === 0">
                                    <span style="color:#888">—</span>
                                </template>
                            </td>
                            <td>
                                <a :href="'/clients/' + c.id" class="btn btn--outline btn--sm" title="Voir">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a :href="'/clients/' + c.id + '/print'" target="_blank" class="btn btn--ghost btn--sm" title="Imprimer bilan">
                                    <i class="fas fa-print"></i>
                                </a>
                                <button class="btn btn--outline btn--sm" @click="ouvrirEdit(c)" title="Modifier">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <template x-if="c.total_achats === 0">
                                    <button class="btn btn--outline-danger btn--sm"
                                            @click="if(confirm('Supprimer ce client ?')) supprimerClient(c.id)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </template>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="loading">
                        <td colspan="7" class="text-center" style="padding:2rem">
                            <i class="fas fa-spinner fa-spin"></i> Chargement...
                        </td>
                    </tr>
                    <tr x-show="!loading && clients.length === 0">
                        <td colspan="7" class="table-empty">
                            <i class="fas fa-users"></i>
                            <p>Aucun client trouvé.</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem" x-show="total > 0">
            <span style="font-size:.875rem;color:#888"
                  x-text="'Affichage de ' + ((currentPage-1)*perPage+1) + ' à ' + Math.min(currentPage*perPage,total) + ' sur ' + total + ' clients'">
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
        <x-ui.modal id="modal-edit-client" title="Modifier le client">
            <template x-if="editClient">
                <form method="POST" :action="'/clients/' + editClient.id">
                    @csrf @method('PUT')
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                        <div class="form-group">
                            <label>Nom *</label>
                            <input type="text" name="nom" class="form-control" x-model="editClient.nom" required>
                        </div>
                        <div class="form-group">
                            <label>Prénom</label>
                            <input type="text" name="prenom" class="form-control" x-model="editClient.prenom">
                        </div>
                        <div class="form-group">
                            <label>Téléphone</label>
                            <input type="text" name="telephone" class="form-control" x-model="editClient.telephone">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" x-model="editClient.email">
                        </div>
                        <div class="form-group">
                            <label>Type</label>
                            <select name="type_client" class="form-control" x-model="editClient.type_client">
                                <option value="detail">Détail</option>
                                <option value="gros">Gros</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Taux ristourne (%)</label>
                            <input type="text" inputmode="decimal" name="taux_ristourne" class="form-control"
                                   x-model="editClient.taux_ristourne"
                                   @blur="editClient.taux_ristourne = String(editClient.taux_ristourne).replace(',', '.')"
                                   placeholder="ex: 5,5">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Adresse</label>
                        <textarea name="adresse" class="form-control" rows="2" x-model="editClient.adresse"></textarea>
                    </div>
                    <button type="submit" class="btn btn--primary">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </form>
            </template>
        </x-ui.modal>

    </div>{{-- fin clientsSearch --}}

    {{-- Modal nouveau client --}}
    <x-ui.modal id="modal-client" title="Nouveau client">
        <form method="POST" action="{{ route('clients.store') }}">
            @csrf
            <div class="form-row form-row--2">
                <div class="form-group">
                    <label>Nom *</label>
                    <input type="text" name="nom" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Prénom</label>
                    <input type="text" name="prenom" class="form-control">
                </div>
            </div>
            <div class="form-row form-row--2">
                <div class="form-group">
                    <label>Téléphone</label>
                    <input type="text" name="telephone" class="form-control">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
            </div>
            <div class="form-row form-row--2">
                <div class="form-group">
                    <label>Type</label>
                    <select name="type_client" class="form-control">
                        <option value="detail">Détail</option>
                        <option value="gros">Gros</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Taux ristourne (%)</label>
                    <input type="text" inputmode="decimal" name="taux_ristourne" class="form-control"
                           value="0" placeholder="ex: 5,5"
                           @blur="$event.target.value = $event.target.value.replace(',', '.')">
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
