<x-layout.app title="Client — {{ $client->nom }} {{ $client->prenom }}">

    <div class="page-header">
        <div class="page-header__title">
            <h1>{{ $client->nom }} {{ $client->prenom }}</h1>
            <p>Client {{ ucfirst($client->type_client) }}</p>
        </div>
        <x-ui.button href="{{ route('clients.index') }}" color="ghost">
            <i class="fas fa-arrow-left"></i> Retour
        </x-ui.button>
    </div>

    @php
        $solde       = $client->solde;
        $totalAchats = $client->total_achats;
        $totalPaye   = $client->total_paye;
        $ristourne   = round($totalAchats * ($client->taux_ristourne / 100), 2);
        $dette       = $client->dette_totale;
        $avoir       = $client->avoir;
    @endphp

    {{-- Ligne 1 : Informations | Situation financière --}}
    <div class="row" style="margin-bottom:1.5rem">

        {{-- Informations --}}
        <div class="col-6">
            <div class="card" style="margin-bottom:0">
                <h5 class="card__title" style="margin-bottom:1rem">Informations</h5>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                    <div class="form-group">
                        <label>Nom</label>
                        <input type="text" class="form-control" value="{{ $client->nom }}" readonly>
                    </div>
                    <div class="form-group">
                        <label>Prénom</label>
                        <input type="text" class="form-control" value="{{ $client->prenom }}" readonly>
                    </div>
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="text" class="form-control" value="{{ $client->telephone ?: '—' }}" readonly>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" class="form-control" value="{{ $client->email ?: '—' }}" readonly>
                    </div>
                    <div class="form-group" style="margin-bottom:0">
                        <label>Type de client</label>
                        <div style="margin-top:.25rem">
                            <x-ui.badge :type="$client->type_client === 'gros' ? 'warning' : 'info'">
                                {{ ucfirst($client->type_client) }}
                            </x-ui.badge>
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom:0">
                        <label>Taux ristourne</label>
                        <strong style="font-size:1rem">{{ $client->taux_ristourne }} %</strong>
                    </div>
                </div>
            </div>
        </div>

        {{-- Situation financière --}}
        <div class="col-6">
            <div class="card" style="margin-bottom:0">
                <h5 class="card__title" style="margin-bottom:1rem">Situation financière</h5>

                <div style="display:flex;justify-content:space-between;padding:.6rem 0;border-bottom:1px solid #f5f5f5">
                    <span style="color:#555">Total des achats</span>
                    <span style="font-weight:700">{{ number_format($totalAchats, 0, ',', ' ') }} FCFA</span>
                </div>

                <div style="display:flex;justify-content:space-between;padding:.6rem 0;border-bottom:1px solid #f5f5f5">
                    <span style="color:#555">Total payé</span>
                    <span style="font-weight:700;color:#27AE60">{{ number_format($totalPaye, 0, ',', ' ') }} FCFA</span>
                </div>

                <div style="display:flex;justify-content:space-between;padding:.6rem 0;border-bottom:1px solid #f5f5f5">
                    <span style="color:#555">
                        @if($solde < 0) Dette client
                        @elseif($solde > 0) Avoir (entreprise doit)
                        @else Solde
                        @endif
                    </span>
                    <span style="font-weight:700;color:{{ $solde < 0 ? '#E74C3C' : ($solde > 0 ? '#27AE60' : '#888') }}">
                        @if($solde < 0)
                            -{{ number_format($dette, 0, ',', ' ') }} FCFA
                        @elseif($solde > 0)
                            +{{ number_format($avoir, 0, ',', ' ') }} FCFA
                        @else
                            Soldé
                        @endif
                    </span>
                </div>

                <div style="display:flex;justify-content:space-between;padding:.6rem 0;border-bottom:1px solid #f5f5f5">
                    <span style="color:#555">
                        Ristourne ({{ $client->taux_ristourne }}% × total achats)
                    </span>
                    <span style="font-weight:700;color:#7B3FA0">{{ $totalAchats*$client->taux_ristourne/100 }} FCFA</span>
                </div>

                <div style="display:flex;justify-content:space-between;padding:.6rem 0">
                    <span style="color:#555">Nombre de ventes</span>
                    <span style="font-weight:700">{{ $client->nb_ventes }}</span>
                </div>

                @if($avoir > 0)
                <x-ui.alert type="info" style="margin-top:1rem;font-size:.82rem">
                    L'entreprise doit <strong>{{ number_format($avoir, 0, ',', ' ') }} FCFA</strong> à ce client.
                </x-ui.alert>
                @endif

                @if($dette > 0)
                <x-ui.alert type="warning" style="margin-top:1rem;font-size:.82rem">
                    Ce client doit <strong>{{ number_format($dette, 0, ',', ' ') }} FCFA</strong>.
                </x-ui.alert>
                @endif
            </div>
        </div>

    </div>

    {{-- Historique des ventes — Alpine avec pagination et filtres --}}
    <div x-data="historiqueVentes({ clientId: {{ $client->id }} })">

        {{-- Filtres --}}
        <div class="card" style="margin-bottom:1rem">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;padding-bottom:.75rem;border-bottom:1px solid #f0f0f0">
                <h5 style="font-size:.95rem;font-weight:600;color:#2c3e50;margin:0">
                    <i class="fas fa-history"></i> Historique des ventes
                </h5>
                <button @click="reinitialiser()" class="btn btn--ghost btn--sm">
                    <i class="fas fa-redo"></i> Réinitialiser
                </button>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem">
                <div>
                    <label style="display:block;font-size:.82rem;font-weight:600;color:#555;margin-bottom:.35rem">N° Vente</label>
                    <input type="text" x-model="numeroFilter" @input.debounce.200ms="filtrer()"
                           class="form-control" placeholder="ex: VT-2025-...">
                </div>
                <div>
                    <label style="display:block;font-size:.82rem;font-weight:600;color:#555;margin-bottom:.35rem">Date début</label>
                    <input type="date" x-model="dateDebut" @change="filtrer()" class="form-control">
                </div>
                <div>
                    <label style="display:block;font-size:.82rem;font-weight:600;color:#555;margin-bottom:.35rem">Date fin</label>
                    <input type="date" x-model="dateFin" @change="filtrer()" class="form-control">
                </div>
            </div>
        </div>

        {{-- Tableau --}}
        <div class="table-wrapper">
            <table class="table table--sm">
                <thead>
                    <tr>
                        <th>N° Vente</th>
                        <th>Date</th>
                        <th>Magasin</th>
                        <th>Montant</th>
                        <th>Payé</th>
                        <th>Reste</th>
                        <th>Statut</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="v in ventes" :key="v.id">
                        <tr>
                            <td><code style="font-size:.75rem" x-text="v.numero"></code></td>
                            <td x-text="formatDate(v.date_vente)"></td>
                            <td x-text="v.magasin.entitled"></td>
                            <td x-text="formatMontant(v.montant_total) + ' FCFA'"></td>
                            <td x-text="formatMontant(v.montant_paye) + ' FCFA'"></td>
                            <td>
                                <span :style="v.reste_a_payer > 0 ? 'color:#E74C3C;font-weight:600' : 'color:#27AE60'"
                                      x-text="v.reste_a_payer > 0
                                          ? formatMontant(v.reste_a_payer) + ' FCFA'
                                          : 'Soldée'">
                                </span>
                            </td>
                            <td>
                                <span :class="{
                                        'badge badge--success': v.statut === 'validée',
                                        'badge badge--danger':  v.statut === 'annulée',
                                        'badge badge--info':    v.statut === 'brouillon'
                                      }"
                                      x-text="v.statut.charAt(0).toUpperCase() + v.statut.slice(1)">
                                </span>
                            </td>
                            <td>
                                <a :href="'/ventes/' + v.id" class="btn btn--outline btn--sm">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a :href="'/ventes/' + v.id + '/print'" target="_blank" class="btn btn--ghost btn--sm" title="Imprimer">
                                    <i class="fas fa-print"></i>
                                </a>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="loading">
                        <td colspan="8" class="text-center" style="padding:1.5rem">
                            <i class="fas fa-spinner fa-spin"></i> Chargement...
                        </td>
                    </tr>
                    <tr x-show="!loading && ventes.length === 0">
                        <td colspan="8" class="table-empty">
                            <i class="fas fa-shopping-cart"></i>
                            <p>Aucune vente trouvée.</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem" x-show="total > 0">
            <span style="font-size:.875rem;color:#888"
                  x-text="'Affichage de ' + ((currentPage - 1) * perPage + 1) + ' à ' + Math.min(currentPage * perPage, total) + ' sur ' + total + ' ventes'">
            </span>
            <div style="display:flex;align-items:center;gap:.5rem">
                <button @click="changePage(currentPage - 1)" :disabled="currentPage <= 1"
                        class="btn btn--outline btn--sm">
                    <i class="fas fa-chevron-left"></i> Précédent
                </button>
                <span style="font-size:.875rem;padding:0 .5rem">
                    Page <span x-text="currentPage"></span> / <span x-text="lastPage"></span>
                </span>
                <button @click="changePage(currentPage + 1)" :disabled="currentPage >= lastPage"
                        class="btn btn--outline btn--sm">
                    Suivant <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>

    </div>{{-- fin historiqueVentes --}}

</x-layout.app>
