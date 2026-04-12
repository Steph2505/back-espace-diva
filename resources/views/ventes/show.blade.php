<x-layout.app :title="'Vente ' . $vente->numero">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Vente {{ $vente->numero }}</h1>
            <p>{{ $vente->date_vente->format('d/m/Y') }}</p>
        </div>
        <div style="display:flex;gap:.5rem">
            @if($vente->statut === 'brouillon')
            <form method="POST" action="{{ route('ventes.valider', $vente->id) }}">
                @csrf
                <button type="submit" class="btn btn--success">
                    <i class="fas fa-check"></i> Valider la vente
                </button>
            </form>
            <form method="POST" action="{{ route('ventes.annuler', $vente->id) }}"
                  onsubmit="return confirm('Annuler cette vente ?')">
                @csrf
                <button type="submit" class="btn btn--outline-danger">
                    <i class="fas fa-times"></i> Annuler
                </button>
            </form>
            @endif
            <button onclick="window.print()" class="btn btn--ghost no-print">
                <i class="fas fa-print"></i> Imprimer
            </button>
            <a href="{{ route('ventes.index') }}" class="btn btn--ghost no-print">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>
    </div>

    <div class="row">
        {{-- Détails vente --}}
        <div class="col-6">
            <div class="card">
                <div class="card__header">
                    <h5 class="card__title">Détails</h5>
                    @php $sc = ['brouillon'=>'info','validée'=>'success','annulée'=>'danger'][$vente->statut] ?? 'primary'; @endphp
                    <x-ui.badge :type="$sc">{{ ucfirst($vente->statut) }}</x-ui.badge>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;font-size:.875rem">
                    <div><span class="text-muted">Magasin</span><br><strong>{{ $vente->magasin->entitled }}</strong></div>
                    <div><span class="text-muted">Client</span><br><strong>{{ $vente->client?->nom ?? 'Client de passage' }}</strong></div>
                    <div><span class="text-muted">Vendeur</span><br><strong>{{ $vente->user->name }}</strong></div>
                    <div><span class="text-muted">Date</span><br><strong>{{ $vente->date_vente->format('d/m/Y') }}</strong></div>
                </div>

                @if($vente->notes)
                <div style="margin-top:1rem;padding-top:.75rem;border-top:1px solid #f0f0f0;font-size:.85rem;color:#666">
                    <strong>Notes :</strong> {{ $vente->notes }}
                </div>
                @endif
            </div>

            {{-- Lignes vente --}}
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Article</th>
                            <th>Qté</th>
                            <th>Prix unit.</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($vente->lignes as $ligne)
                        <tr>
                            <td>{{ $ligne->article->entitled }}</td>
                            <td>{{ $ligne->quantite }}</td>
                            <td>{{ number_format($ligne->prix_unitaire, 0, ',', ' ') }} FCFA</td>
                            <td><strong>{{ number_format($ligne->total_ligne, 0, ',', ' ') }} FCFA</strong></td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot style="background:#f9f9f9">
                        @if($vente->remise > 0)
                        <tr>
                            <td colspan="3" style="text-align:right;padding:.6rem 1rem">Remise {{ $vente->remise }}%</td>
                            <td style="padding:.6rem 1rem">-{{ number_format($vente->montant_ht - $vente->montant_total, 0, ',', ' ') }} FCFA</td>
                        </tr>
                        @endif
                        <tr>
                            <td colspan="3" style="text-align:right;padding:.75rem 1rem;font-weight:700">TOTAL</td>
                            <td style="padding:.75rem 1rem;font-weight:700;color:#7B3FA0">
                                {{ number_format($vente->montant_total, 0, ',', ' ') }} FCFA
                            </td>
                        </tr>
                        @php $ristourne = $vente->getRistourne(); @endphp
                        @if($ristourne['taux'] > 0)
                        <tr style="background:#f0faf4">
                            <td colspan="3" style="text-align:right;padding:.6rem 1rem;color:#27AE60">
                                Ristourne {{ $ristourne['taux'] }}%
                                <span style="font-size:.75rem;color:#888;margin-left:.5rem">
                                    (palier &ge; {{ $ristourne['taux'] === 10 ? '500 000' : ($ristourne['taux'] === 5 ? '150 000' : '50 000') }} FCFA)
                                </span>
                            </td>
                            <td style="padding:.6rem 1rem;color:#27AE60;font-weight:600">
                                -{{ number_format($ristourne['montant'], 0, ',', ' ') }} FCFA
                            </td>
                        </tr>
                        <tr style="background:#e8f5e9">
                            <td colspan="3" style="text-align:right;padding:.75rem 1rem;font-weight:700">Net après ristourne</td>
                            <td style="padding:.75rem 1rem;font-weight:700;color:#27AE60">
                                {{ number_format($vente->montant_total - $ristourne['montant'], 0, ',', ' ') }} FCFA
                            </td>
                        </tr>
                        @endif
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Paiements + Ticket --}}
        <div class="col-6">
            {{-- Paiements --}}
            <div class="card">
                <div class="card__header">
                    <h5 class="card__title">Paiements</h5>
                    @if($vente->statut === 'validée' && !$vente->isPayee())
                    <button class="btn btn--primary btn--sm" @click="$dispatch('open-modal', 'modal-paiement')">
                        <i class="fas fa-plus"></i> Ajouter
                    </button>
                    @endif
                </div>
                @forelse($vente->paiements as $p)
                <div style="display:flex;justify-content:space-between;align-items:center;padding:.5rem 0;border-bottom:1px solid #f5f5f5;font-size:.875rem">
                    <div>
                        <div><strong>{{ number_format($p->montant, 0, ',', ' ') }} FCFA</strong></div>
                        <div style="font-size:.75rem;color:#888">{{ $p->date_paiement->format('d/m/Y') }} — {{ ucfirst(str_replace('_',' ',$p->mode_paiement)) }}</div>
                    </div>
                    @if($p->reference)
                    <span class="fs-sm text-muted">Réf: {{ $p->reference }}</span>
                    @endif
                </div>
                @empty
                <p class="text-muted fs-sm">Aucun paiement enregistré.</p>
                @endforelse

                <div style="display:flex;justify-content:space-between;margin-top:1rem;padding-top:.75rem;border-top:2px solid #f0f0f0;font-weight:700">
                    <span>Reste à payer</span>
                    <span style="color:{{ $vente->isPayee() ? '#27AE60' : '#E74C3C' }}">
                        {{ number_format($vente->getResteAPayer(), 0, ',', ' ') }} FCFA
                    </span>
                </div>
            </div>

            {{-- Ticket --}}
            <div class="card">
                <h5 style="margin-bottom:1rem;font-size:.9rem">Reçu</h5>
                <x-vente.ticket :vente="$vente" />
            </div>
        </div>
    </div>

    {{-- Historique des ventes --}}
    <!-- <div x-data="historiqueVentes()" style="margin-top:2rem">
        <div class="card" style="margin-bottom:1rem">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;padding-bottom:.75rem;border-bottom:1px solid #f0f0f0">
                <h5 style="font-size:.95rem;font-weight:600;color:#2c3e50;margin:0">
                    <i class="fas fa-history"></i> Historique des ventes
                </h5>
                <button @click="reinitialiser()" class="btn ">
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

        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>N° Vente</th>
                        <th>Date</th>
                        <th>Client</th>
                        <th>Magasin</th>
                        <th>Montant</th>
                        <th>Reste</th>
                        <th>Statut</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="v in ventes" :key="v.id">
                        <tr>
                            <td><strong x-text="v.numero"></strong></td>
                            <td x-text="formatDate(v.date_vente)"></td>
                            <td x-text="v.client ? v.client.nom + ' ' + v.client.prenom : 'Client de passage'"></td>
                            <td x-text="v.magasin.entitled"></td>
                            <td x-text="formatMontant(v.montant_total) + ' FCFA'"></td>
                            <td>
                                <span :class="v.reste_a_payer > 0 ? 'text-danger' : 'text-muted'"
                                      x-text="formatMontant(v.reste_a_payer) + ' FCFA'"></span>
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
                            <i class="fas fa-file-invoice"></i>
                            <p>Aucune vente trouvée.</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="d-flex justify-content-between align-items-center" x-show="total > 0" style="margin-top:1rem">
            <span class="text-muted" style="font-size:.875rem"
                  x-text="'Affichage de ' + ((currentPage - 1) * perPage + 1) + ' à ' + Math.min(currentPage * perPage, total) + ' sur ' + total + ' résultats'">
            </span>
            <div class="pagination">
                <button @click="changePage(currentPage - 1)" :disabled="currentPage <= 1"
                        class="btn btn--outline btn--sm">
                    <i class="fas fa-chevron-left"></i> Précédent
                </button>
                <span style="margin:0 .75rem;font-size:.875rem">
                    Page <span x-text="currentPage"></span> / <span x-text="lastPage"></span>
                </span>
                <button @click="changePage(currentPage + 1)" :disabled="currentPage >= lastPage"
                        class="btn btn--outline btn--sm">
                    Suivant <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>
    </div> -->

    {{-- Modal paiement --}}
    <x-ui.modal id="modal-paiement" title="Enregistrer un paiement">
        <form method="POST" action="{{ route('paiements.store', $vente->id) }}">
            @csrf
            <div class="form-group">
                <label>Montant (FCFA) *</label>
                <input type="number" name="montant" class="form-control"
                       value="{{ $vente->getResteAPayer() }}" min="1" required>
            </div>
            <div class="form-group">
                <label>Mode de paiement *</label>
                <select name="mode_paiement" class="form-control" required>
                    <option value="especes">Espèces</option>
                    <option value="mobile_money">Mobile Money</option>
                    <option value="carte">Carte bancaire</option>
                    <option value="virement">Virement</option>
                </select>
            </div>
            <div class="form-group">
                <label>Référence (facultatif)</label>
                <input type="text" name="reference" class="form-control" placeholder="N° transaction...">
            </div>
            <button type="submit" class="btn btn--primary">
                <i class="fas fa-check"></i> Valider le paiement
            </button>
        </form>
    </x-ui.modal>

</x-layout.app>
