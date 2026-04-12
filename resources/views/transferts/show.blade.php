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
                <h5 class="card__title" style="margin-bottom:1rem">Informations</h5>

                <div class="form-row form-row--2">
                    <div class="form-group">
                        <label>Article</label>
                        <input type="text" class="form-control" value="{{ $transfert->article->entitled }} ({{ $transfert->article->code }})" readonly>
                    </div>
                    <div class="form-group">
                        <label>Quantité</label>
                        <input type="text" class="form-control" value="{{ $transfert->quantite }} {{ $transfert->article->unite }}" readonly>
                    </div>
                </div>

                <div class="form-row form-row--2">
                    <div class="form-group">
                        <label>Magasin source</label>
                        <input type="text" class="form-control" value="{{ $transfert->magasinSource->entitled }}" readonly>
                    </div>
                    <div class="form-group">
                        <label>Magasin destination</label>
                        <input type="text" class="form-control" value="{{ $transfert->magasinDestination->entitled }}" readonly>
                    </div>
                </div>

                <div class="form-row form-row--2">
                    <div class="form-group">
                        <label>Initié par</label>
                        <input type="text" class="form-control" value="{{ $transfert->user->name ?? '—' }}" readonly>
                    </div>
                    <div class="form-group">
                        <label>Date</label>
                        <input type="text" class="form-control" value="{{ $transfert->created_at->format('d/m/Y H:i') }}" readonly>
                    </div>
                </div>

                @if($transfert->notes)
                <div class="form-group">
                    <label>Notes</label>
                    <textarea class="form-control" rows="2" readonly>{{ $transfert->notes }}</textarea>
                </div>
                @endif

                @if($transfert->statut === 'confirmé' && $transfert->confirmedBy)
                <div class="form-row form-row--2" style="margin-top:.5rem">
                    <div class="form-group">
                        <label>Confirmé par</label>
                        <input type="text" class="form-control" value="{{ $transfert->confirmedBy->name }}" readonly>
                    </div>
                    <div class="form-group">
                        <label>Confirmé le</label>
                        <input type="text" class="form-control" value="{{ $transfert->confirmed_at->format('d/m/Y H:i') }}" readonly>
                    </div>
                </div>
                @endif
            </div>
        </div>

        <div class="col-4">
            <div class="card">
                <h5 class="card__title" style="margin-bottom:1rem">Statut</h5>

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
                    <form method="POST" action="{{ route('transferts.confirmer', $transfert->id) }}">
                        @csrf
                        <button type="submit" class="btn btn--primary" style="width:100%"
                                onclick="return confirm('Confirmer la réception du stock ?')">
                            <i class="fas fa-check"></i> Confirmer la réception
                        </button>
                    </form>
                    <form method="POST" action="{{ route('transferts.annuler', $transfert->id) }}">
                        @csrf
                        <button type="submit" class="btn btn--outline-danger" style="width:100%"
                                onclick="return confirm('Annuler ce transfert et restituer le stock ?')">
                            <i class="fas fa-times"></i> Annuler le transfert
                        </button>
                    </form>
                </div>
                @endif
            </div>
        </div>
    </div>

</x-layout.app>
