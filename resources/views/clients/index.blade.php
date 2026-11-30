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

        {{-- Suppression réussie --}}
        <div x-show="flash" x-cloak x-transition>
            <x-ui.alert type="success"><span x-text="flash"></span></x-ui.alert>
        </div>

        {{-- Recherche centrée --}}
        <div class="search-bar field-icon">
            <i class="fas fa-search"></i>
            <input type="search" x-model="searchQuery" @input.debounce.300ms="rechercher()"
                   class="form-control" placeholder="Rechercher par nom, téléphone, e-mail...">
        </div>

        {{-- Tableau --}}
        <div class="table-wrapper" :class="{ 'is-fetching': loading }">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Téléphone</th>
                        <th>Type</th>
                        <th class="cell-num">Total achats</th>
                        <th class="cell-num">Solde</th>
                        <th class="cell-num">Ristourne</th>
                        <th class="cell-num">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="c in clients" :key="c.id">
                        <tr>
                            <td>
                                <strong x-text="c.nom + ' ' + (c.prenom || '')"></strong>
                                <template x-if="c.email">
                                    <div class="fs-xs text-muted"  x-text="c.email"></div>
                                </template>
                            </td>
                            <td x-text="c.telephone || '—'"></td>
                            <td>
                                <span :class="c.type_client === 'gros' ? 'badge badge--warning' : 'badge badge--info'"
                                      x-text="c.type_client.charAt(0).toUpperCase() + c.type_client.slice(1)">
                                </span>
                            </td>
                            <td class="cell-num" x-text="formatMontant(c.total_achats) + ' FCFA'"></td>
                            <td class="cell-num">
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
                                    <span class="text-muted">—</span>
                                </template>
                            </td>
                            <td class="cell-num">
                                <template x-if="c.taux_ristourne > 0">
                                    <span class="text-primary">
                                        <span x-text="formatDecimal(c.ristourne) + ' FCFA'"></span>
                                        <small style="color:#aaa" x-text="'(' + formatDecimal(c.taux_ristourne) + ' %)'"></small>
                                    </span>
                                </template>
                                <template x-if="!(c.taux_ristourne > 0)">
                                    <span class="text-muted">—</span>
                                </template>
                            </td>
                            <td class="cell-actions">
                                <a :href="'/clients/' + c.id" class="btn btn--outline btn--sm" title="Voir">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a :href="'/clients/' + c.id + '/print'" target="_blank" class="btn btn--ghost btn--sm" title="Imprimer bilan">
                                    <i class="fas fa-print"></i>
                                </a>
                                <button class="btn btn--outline btn--sm" @click="ouvrirEdit(c)" title="Modifier">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <button class="btn btn--outline-danger btn--sm" :class="{ 'is-blocked': c.delete_blocker }"
                                        :title="c.delete_blocker || 'Supprimer'" @click="supprimerClient(c)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="loading">
                        <td colspan="7" class="text-center p-6">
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
        <x-ui.pagination label="clients" />

        {{-- Modal édition partagée --}}
        <x-ui.modal id="modal-edit-client" title="Modifier le client">
            <template x-if="editClient">
                <form method="POST" :action="'/clients/' + editClient.id" data-confirm="Voulez-vous enregistrer les modifications de ce client ?">
                    @csrf @method('PUT')
                    <div class="form-row form-row--2">
                        <x-ui.input label="Nom" name="nom" required x-model="editClient.nom" />
                        <x-ui.input label="Prénom" name="prenom" x-model="editClient.prenom" />
                        <x-ui.input label="Téléphone" name="telephone" x-model="editClient.telephone" />
                        <x-ui.input label="Email" name="email" type="email" x-model="editClient.email" />
                        <x-ui.select label="Type" name="type_client" x-model="editClient.type_client">
                                <option value="detail">Détail</option>
                                <option value="gros">Gros</option>
                        </x-ui.select>
                        <div class="form-group">
                            <label>Taux ristourne (%)</label>
                            <input type="text" inputmode="decimal" name="taux_ristourne" class="form-control"
                                   x-model="editClient.taux_ristourne"
                                   @blur="editClient.taux_ristourne = String(editClient.taux_ristourne).replace(',', '.')"
                                   placeholder="ex: 5,5">
                        </div>
                    </div>
                    <x-ui.textarea label="Adresse" name="adresse" rows="2" x-model="editClient.adresse" />
                    <button type="submit" class="btn btn--primary">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </form>
            </template>
        </x-ui.modal>

    </div>{{-- fin clientsSearch --}}

    {{-- Modal nouveau client --}}
    <x-ui.modal id="modal-client" title="Nouveau client">
        <form method="POST" action="{{ route('clients.store') }}" data-confirm="Voulez-vous enregistrer ce nouveau client ?">
            @csrf
            <div class="form-row form-row--2">
                <x-ui.input label="Nom" name="nom" required />
                <x-ui.input label="Prénom" name="prenom" />
            </div>
            <div class="form-row form-row--2">
                <x-ui.input label="Téléphone" name="telephone" />
                <x-ui.input label="Email" name="email" type="email" />
            </div>
            <div class="form-row form-row--2">
                <x-ui.select label="Type" name="type_client">
                        <option value="detail">Détail</option>
                        <option value="gros">Gros</option>
                </x-ui.select>
                <div class="form-group">
                    <label>Taux ristourne (%)</label>
                    <input type="text" inputmode="decimal" name="taux_ristourne" class="form-control"
                           value="0" placeholder="ex: 5,5"
                           @blur="$event.target.value = $event.target.value.replace(',', '.')">
                </div>
            </div>
            <x-ui.textarea label="Adresse" name="adresse" rows="2" />
            <button type="submit" class="btn btn--primary">
                <i class="fas fa-save"></i> Enregistrer
            </button>
        </form>
    </x-ui.modal>

</x-layout.app>
