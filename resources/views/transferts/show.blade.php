<x-layout.app title="Transfert {{ $transfert->numero }}">

    <div class="page-header">
        <div class="page-header__title">
            <h1>{{ $transfert->numero }}</h1>
            <p>Détail du transfert de stock</p>
        </div>
        <x-ui.button href="{{ route('transferts.index') }}" color="ghost">
            <i class="fas fa-arrow-left"></i> Retour
        </x-ui.button>
    </div>

    <div class="row">
        <div class="col-8">
            <div class="card">
                <h5 class="card__title mb-2">Informations</h5>
                <dl class="info-grid">
                    <div><dt>Magasin source</dt><dd>{{ $transfert->magasinSource->entitled }}</dd></div>
                    <div><dt>Magasin destination</dt><dd>{{ $transfert->magasinDestination->entitled }}</dd></div>
                    <div><dt>Initié par</dt><dd>{{ $transfert->user->name ?? '—' }}</dd></div>
                    <div><dt>Date</dt><dd>{{ $transfert->created_at->format('d/m/Y H:i') }}</dd></div>
                    @if($transfert->statut === 'confirmé' && $transfert->confirmedBy)
                    <div><dt>Confirmé par</dt><dd>{{ $transfert->confirmedBy->name }}</dd></div>
                    <div><dt>Confirmé le</dt><dd>{{ $transfert->confirmed_at->format('d/m/Y H:i') }}</dd></div>
                    @endif
                    @if($transfert->notes)
                    <div class="info-grid__wide"><dt>Notes</dt><dd>{{ $transfert->notes }}</dd></div>
                    @endif
                </dl>
            </div>

            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr><th>Article</th><th>Code</th><th class="cell-num">Quantité</th></tr>
                    </thead>
                    <tbody>
                        @forelse($transfert->lignes as $l)
                        <tr>
                            <td><strong>{{ $l->article->entitled }}</strong></td>
                            <td><code style="font-size:.8rem">{{ $l->article->code }}</code></td>
                            <td class="cell-num">{{ $l->quantite }} {{ $l->article->unite }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="table-empty"><p>Aucun article.</p></td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2" class="cell-num" style="padding:.75rem 1rem;font-weight:700">TOTAL ({{ $transfert->lignes->count() }} article{{ $transfert->lignes->count() > 1 ? 's' : '' }})</td>
                            <td class="cell-num text-primary" style="padding:.75rem 1rem;font-weight:700">{{ $transfert->lignes->sum('quantite') }} unité(s)</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="col-4">
            <div class="card">
                <h5 class="card__title mb-2">Statut</h5>

                <div style="text-align:center;padding:1.5rem 0">
                    @if($transfert->statut === 'en_attente')
                        <x-ui.badge type="warning" style="font-size:1rem;padding:.5rem 1rem">En attente</x-ui.badge>
                        <p style="margin-top:.75rem;font-size:.85rem;color:#888">
                            Le stock source a été prélevé. En attente de confirmation de réception.
                        </p>
                    @elseif($transfert->statut === 'confirmé')
                        <x-ui.badge type="success" style="font-size:1rem;padding:.5rem 1rem">Confirmé</x-ui.badge>
                        <p style="margin-top:.75rem;font-size:.85rem;color:#27AE60">
                            Le stock a bien été reçu dans {{ $transfert->magasinDestination->entitled }}.
                        </p>
                    @else
                        <x-ui.badge type="danger" style="font-size:1rem;padding:.5rem 1rem">Annulé</x-ui.badge>
                        <p style="margin-top:.75rem;font-size:.85rem;color:#888">
                            Le stock a été restitué au magasin source.
                        </p>
                    @endif
                </div>

                @if($transfert->statut === 'en_attente')
                <div style="display:flex;flex-direction:column;gap:.5rem">
                    <form method="POST" action="{{ route('transferts.confirmer', $transfert->id) }}"
                          data-confirm="Confirmer la réception de {{ $transfert->lignes->count() }} article{{ $transfert->lignes->count() > 1 ? 's' : '' }} ({{ $transfert->lignes->sum('quantite') }} unité(s)) dans « {{ $transfert->magasinDestination->entitled }} » ? Le stock de ce magasin sera augmenté. Cette action est irréversible."
                          data-confirm-title="Confirmer la réception" data-confirm-label="Confirmer la réception"
                          data-confirm-color="success" data-confirm-icon="fas fa-check">
                        @csrf
                        <button type="submit" class="btn btn--primary btn--block">
                            <i class="fas fa-check"></i> Confirmer la réception
                        </button>
                    </form>
                    <form method="POST" action="{{ route('transferts.annuler', $transfert->id) }}"
                          data-confirm="Annuler ce transfert ? Les quantités seront restituées au stock de « {{ $transfert->magasinSource->entitled }} »."
                          data-confirm-title="Annuler le transfert" data-confirm-label="Annuler le transfert"
                          data-confirm-color="danger" data-confirm-icon="fas fa-times">
                        @csrf
                        <button type="submit" class="btn btn--outline-danger btn--block">
                            <i class="fas fa-times"></i> Annuler le transfert
                        </button>
                    </form>
                </div>
                @endif
            </div>
        </div>
    </div>

</x-layout.app>
