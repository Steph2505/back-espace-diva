<x-layout.app :title="'Vente ' . $vente->numero">

    @php
        $fmt        = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ',');      // 10 · 7,5
        $montant    = fn ($n) => number_format($n, 0, ',', ' ') . ' FCFA';
        $ristourne  = $vente->getRistourne();
        $nbUnites   = $vente->lignes->sum('quantite');
        $sc         = ['brouillon' => 'info', 'validée' => 'success', 'annulée' => 'danger'][$vente->statut] ?? 'primary';
        $paye       = $vente->paiements->sum('montant');
    @endphp

    <div class="page-header">
        <div class="page-header__title">
            <h1>Vente {{ $vente->numero }}</h1>
            <p>{{ $vente->date_vente->format('d/m/Y') }}</p>
        </div>
        <div class="d-flex gap-1 flex-wrap">
            @if($vente->statut === 'brouillon')
            <form method="POST" action="{{ route('ventes.valider', $vente->id) }}"
                  data-confirm="Valider la vente {{ $vente->numero }} ? Le stock de « {{ $vente->magasin->entitled }} » sera diminué de {{ $nbUnites }} unité(s) ({{ $vente->lignes->count() }} article{{ $vente->lignes->count() > 1 ? 's' : '' }}). Vous pourrez ensuite enregistrer les paiements."
                  data-confirm-title="Valider la vente" data-confirm-label="Valider la vente"
                  data-confirm-color="success" data-confirm-icon="fas fa-check">
                @csrf
                <button type="submit" class="btn btn--success">
                    <i class="fas fa-check"></i> Valider la vente
                </button>
            </form>
            <form method="POST" action="{{ route('ventes.annuler', $vente->id) }}"
                  data-confirm="Annuler la vente {{ $vente->numero }} ? Elle ne pourra plus être validée."
                  data-confirm-title="Annuler la vente" data-confirm-label="Annuler la vente"
                  data-confirm-color="danger" data-confirm-icon="fas fa-times">
                @csrf
                <button type="submit" class="btn btn--outline-danger">
                    <i class="fas fa-times"></i> Annuler
                </button>
            </form>
            @endif
            <a href="{{ route('ventes.print', $vente->id) }}" target="_blank" class="btn btn--ghost">
                <i class="fas fa-print"></i> Imprimer
            </a>
            <a href="{{ route('ventes.index') }}" class="btn btn--ghost">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>
    </div>

    <div class="row">

        {{-- ── Carte 1 : détails de la vente et articles ── --}}
        <div class="col-8">
            <div class="card">
                <div class="card__header">
                    <h5 class="card__title">Détails de la vente</h5>
                    <x-ui.badge :type="$sc">{{ ucfirst($vente->statut) }}</x-ui.badge>
                </div>

                <dl class="info-grid">
                    <div><dt>Magasin</dt><dd>{{ $vente->magasin->entitled }}</dd></div>
                    <div><dt>Client</dt><dd>{{ $vente->client ? trim($vente->client->nom . ' ' . $vente->client->prenom) : 'Client de passage' }}</dd></div>
                    <div><dt>Vendeur</dt><dd>{{ $vente->user->name }}</dd></div>
                    <div><dt>Date</dt><dd>{{ $vente->date_vente->format('d/m/Y') }}</dd></div>
                    @if($vente->notes)
                    <div class="info-grid__wide"><dt>Notes</dt><dd>{{ $vente->notes }}</dd></div>
                    @endif
                </dl>

                <div class="table-wrapper table-wrapper--inset">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Article</th>
                                <th class="cell-num">Qté</th>
                                <th class="cell-num">Prix unit.</th>
                                <th class="cell-num">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($vente->lignes as $ligne)
                            <tr>
                                <td>
                                    <strong>{{ $ligne->article->entitled }}</strong>
                                    <span class="fs-xs text-muted"> — {{ $ligne->article->code }}</span>
                                </td>
                                <td class="cell-num">{{ $ligne->quantite }}</td>
                                <td class="cell-num">{{ $montant($ligne->prix_unitaire) }}</td>
                                <td class="cell-num"><strong>{{ $montant($ligne->total_ligne) }}</strong></td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            @if($vente->remise > 0)
                            <tr>
                                <td colspan="3" class="cell-num">Remise {{ $fmt($vente->remise) }} %</td>
                                <td class="cell-num text-danger">− {{ $montant($vente->montant_ht - $vente->montant_total) }}</td>
                            </tr>
                            @endif
                            <tr class="tfoot-total">
                                <td colspan="3" class="cell-num">TOTAL</td>
                                <td class="cell-num text-primary">{{ $montant($vente->montant_total) }}</td>
                            </tr>
                            @if($ristourne['taux'] > 0)
                            <tr class="tfoot-bonus">
                                <td colspan="3" class="cell-num">
                                    Ristourne {{ $fmt($ristourne['taux']) }} %
                                    <span class="fs-xs text-muted">(palier ≥ {{ $ristourne['taux'] === 10 ? '500 000' : ($ristourne['taux'] === 5 ? '150 000' : '50 000') }} FCFA)</span>
                                </td>
                                <td class="cell-num text-success">− {{ $montant($ristourne['montant']) }}</td>
                            </tr>
                            <tr class="tfoot-bonus">
                                <td colspan="3" class="cell-num"><strong>Net après ristourne</strong></td>
                                <td class="cell-num text-success"><strong>{{ $montant($vente->montant_total - $ristourne['montant']) }}</strong></td>
                            </tr>
                            @endif
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        {{-- ── Carte 2 : paiements ── --}}
        <div class="col-4">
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
                <div class="list-line">
                    <div>
                        <strong>{{ $montant($p->montant) }}</strong>
                        <div class="fs-xs text-muted">{{ $p->date_paiement->format('d/m/Y') }} — {{ ucfirst(str_replace('_', ' ', $p->mode_paiement)) }}</div>
                    </div>
                    @if($p->reference)
                    <span class="fs-sm text-muted">Réf : {{ $p->reference }}</span>
                    @endif
                </div>
                @empty
                <p class="text-muted fs-sm">
                    {{ $vente->statut === 'brouillon' ? 'La vente doit être validée avant d\'enregistrer un paiement.' : 'Aucun paiement enregistré.' }}
                </p>
                @endforelse

                <div class="totals">
                    <div class="totals__row"><span>Total de la vente</span><span>{{ $montant($vente->montant_total) }}</span></div>
                    <div class="totals__row"><span>Déjà payé</span><span class="text-success">{{ $montant($paye) }}</span></div>
                    <div class="totals__row totals__row--total">
                        <span>Reste à payer</span>
                        <span class="{{ $vente->isPayee() ? 'text-success' : 'text-danger' }}">{{ $montant($vente->getResteAPayer()) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal paiement --}}
    <x-ui.modal id="modal-paiement" title="Enregistrer un paiement">
        <form method="POST" action="{{ route('paiements.store', $vente->id) }}" data-confirm="Voulez-vous enregistrer ce paiement ?" data-confirm-title="Confirmer le paiement" data-confirm-icon="fas fa-money-bill-wave">
            @csrf
            <x-ui.input label="Montant (FCFA)" name="montant" type="number" required :value="$vente->getResteAPayer()" min="1" />
            <x-ui.select label="Mode de paiement" name="mode_paiement" required>
                    <option value="especes">Espèces</option>
                    <option value="mobile_money">Mobile Money</option>
                    <option value="carte">Carte bancaire</option>
                    <option value="virement">Virement</option>
            </x-ui.select>
            <x-ui.input label="Référence (facultatif)" name="reference" placeholder="N° transaction..." />
            <button type="submit" class="btn btn--primary">
                <i class="fas fa-check"></i> Valider le paiement
            </button>
        </form>
    </x-ui.modal>

</x-layout.app>
