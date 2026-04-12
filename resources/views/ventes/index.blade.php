<x-layout.app title="Ventes">

    <div x-data="ventesSearch()">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Ventes</h1>
            <p>Historique des ventes</p>
        </div>
        <x-ui.button href="{{ route('ventes.create') }}" color="primary">
            <i class="fas fa-plus"></i> Nouvelle vente
        </x-ui.button>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
        <div class="form-row form-row--4">
            <div class="form-group">
                <label>N° Vente</label>
                <input type="text" x-model="numeroFilter" @input.debounce.200ms="filtrerParNumero()"
                       class="form-control" placeholder="ex: VT-2025-...">
            </div>
            <div class="form-group">
                <label>Recherche globale</label>
                <input type="text" x-model="searchQuery" @input.debounce.300ms="rechercher()"
                       class="form-control" placeholder="Client, magasin...">
            </div>
            <div class="form-group">
                <label>Magasin</label>
                <select x-model="magasinFilter" @change="rechercher()" class="form-control">
                    <option value="">Tous les magasins</option>
                    @foreach($magasins ?? [] as $m)
                    <option value="{{ $m->id }}">{{ $m->entitled }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Statut</label>
                <select x-model="statutFilter" @change="rechercher()" class="form-control">
                    <option value="">Tous les statuts</option>
                    <option value="brouillon">Brouillon</option>
                    <option value="validée">Validée</option>
                    <option value="annulée">Annulée</option>
                </select>
            </div>
        </div>
    </div>

    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>N° Vente</th>
                    <th>Date</th>
                    <th>Client</th>
                    <th>Magasin</th>
                    <th>Montant</th>
                    <th>Payé</th>
                    <th>Reste</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="vente in ventes" :key="vente.id">
                    <tr>
                        <td><strong x-text="vente.numero"></strong></td>
                        <td x-text="$data.formatDate(vente.date_vente)"></td>
                        <td x-text="vente.client ? vente.client.nom + ' ' + vente.client.prenom : 'Client de passage'"></td>
                        <td x-text="vente.magasin.entitled"></td>
                        <td x-text="$data.formatMontant(vente.montant_total) + ' FCFA'"></td>
                        <td>
                            <span
                                :class="vente.is_payee ? 'badge badge--success' : 'badge badge--warning'"
                                x-text="vente.is_payee ? 'Soldé' : 'Partiel'">
                            </span>
                        </td>
                        <td>
                            <span
                                :class="vente.reste_a_payer > 0 ? 'text-danger' : 'text-muted'"
                                x-text="$data.formatMontant(vente.reste_a_payer) + ' FCFA'">
                            </span>
                        </td>
                        <td>
                            <span
                                :class="{
                                    'badge badge--success': vente.statut === 'validée',
                                    'badge badge--danger':  vente.statut === 'annulée',
                                    'badge badge--info':    vente.statut === 'brouillon'
                                }"
                                x-text="vente.statut.charAt(0).toUpperCase() + vente.statut.slice(1)">
                            </span>
                        </td>
                        <td>
                            <a :href="'/ventes/' + vente.id" class="btn btn--outline btn--sm">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                </template>
                <tr x-show="ventes && ventes.length === 0 && !loading">
                    <td colspan="9" class="table-empty">
                        <i class="fas fa-file-invoice"></i>
                        <p>Aucune vente trouvée.</p>
                    </td>
                </tr>
                <tr x-show="loading">
                    <td colspan="9" class="text-center" style="padding:2rem">
                        <i class="fas fa-spinner fa-spin"></i> Recherche en cours...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center" x-show="ventes && ventes.length > 0">
        <div class="text-muted">
            <span x-text="'Affichage de ' + ((currentPage - 1) * perPage + 1) + ' à ' + Math.min(currentPage * perPage, total) + ' sur ' + total + ' résultats'"></span>
        </div>
        <div class="pagination">
            <button @click="changePage(currentPage - 1)" :disabled="currentPage <= 1" class="btn btn--outline btn--sm">
                <i class="fas fa-chevron-left"></i> Précédent
            </button>
            <span class="mx-3">
                Page <span x-text="currentPage"></span> sur <span x-text="lastPage"></span>
            </span>
            <button @click="changePage(currentPage + 1)" :disabled="currentPage >= lastPage" class="btn btn--outline btn--sm">
                Suivant <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </div>

    </div>{{-- fin x-data --}}

</x-layout.app>
