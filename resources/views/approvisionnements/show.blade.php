<x-layout.app :title="'Appro ' . $appro->numero">

    <div class="page-header">
        <div class="page-header__title">
            <h1>{{ $appro->numero }}</h1>
        </div>
        <div style="display:flex;gap:.5rem">
            @if($appro->statut === 'brouillon')
            <form method="POST" action="{{ route('approvisionnements.recevoir', $appro->id) }}">
                @csrf
                <button type="submit" class="btn btn--success">
                    <i class="fas fa-truck-loading"></i> Marquer comme reçu
                </button>
            </form>
            @endif
            <a href="{{ route('approvisionnements.index') }}" class="btn btn--ghost">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-6">
            <div class="card">
                <div class="card__header">
                    <h5 class="card__title">Détails</h5>
                    @php $sc = ['brouillon'=>'info','reçu'=>'success','annulé'=>'danger'][$appro->statut] ?? 'primary'; @endphp
                    <x-ui.badge :type="$sc">{{ ucfirst($appro->statut) }}</x-ui.badge>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;font-size:.875rem">
                    <div><span class="text-muted">Magasin</span><br><strong>{{ $appro->magasin->entitled }}</strong></div>
                    <div><span class="text-muted">Fournisseur</span><br><strong>{{ $appro->fournisseur?->nom ?? '—' }}</strong></div>
                    <div><span class="text-muted">Date commande</span><br><strong>{{ $appro->date_commande->format('d/m/Y') }}</strong></div>
                    <div><span class="text-muted">Date réception</span><br><strong>{{ $appro->date_reception?->format('d/m/Y') ?? '—' }}</strong></div>
                </div>
            </div>

            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr><th>Article</th><th>Quantité</th><th>Prix achat</th><th>Total</th></tr>
                    </thead>
                    <tbody>
                        @foreach($appro->lignes as $l)
                        <tr>
                            <td>{{ $l->article->entitled }}</td>
                            <td>{{ $l->quantite }}</td>
                            <td>{{ number_format($l->prix_achat, 0, ',', ' ') }} FCFA</td>
                            <td><strong>{{ number_format($l->total_ligne, 0, ',', ' ') }} FCFA</strong></td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" style="text-align:right;padding:.75rem 1rem;font-weight:700">TOTAL</td>
                            <td style="padding:.75rem 1rem;font-weight:700;color:#7B3FA0">
                                {{ number_format($appro->montant_total, 0, ',', ' ') }} FCFA
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

</x-layout.app>
