<x-layout.app :title="'Appro ' . $appro->numero">

    <div class="page-header">
        <div class="page-header__title">
            <h1>{{ $appro->numero }}</h1>
        </div>
        <div class="d-flex gap-1">
            @if($appro->statut === 'brouillon')
            <form method="POST" action="{{ route('approvisionnements.recevoir', $appro->id) }}"
                  data-confirm="Voulez-vous marquer {{ $appro->numero }} comme reçu ? Le stock de « {{ $appro->magasin->entitled }} » sera augmenté de {{ $appro->lignes->sum('quantite') }} unité(s) ({{ $appro->lignes->count() }} article(s)). Cette action est irréversible."
                  data-confirm-title="Réceptionner l'approvisionnement"
                  data-confirm-label="Marquer comme reçu"
                  data-confirm-color="success"
                  data-confirm-icon="fas fa-truck-loading">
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

    {{-- Détails : toute la largeur --}}
    <div class="card">
        <div class="card__header">
            <h5 class="card__title">Détails</h5>
            @php $sc = ['brouillon'=>'info','reçu'=>'success','annulé'=>'danger'][$appro->statut] ?? 'primary'; @endphp
            <x-ui.badge :type="$sc">{{ ucfirst($appro->statut) }}</x-ui.badge>
        </div>
        <dl class="info-grid">
            <div><dt>Magasin</dt><dd>{{ $appro->magasin->entitled }}</dd></div>
            <div><dt>Fournisseur</dt><dd>{{ $appro->fournisseur?->nom ?? '—' }}</dd></div>
            <div><dt>Date commande</dt><dd>{{ $appro->date_commande->format('d/m/Y') }}</dd></div>
            <div><dt>Date réception</dt><dd>{{ $appro->date_reception?->format('d/m/Y') ?? '—' }}</dd></div>
            @if($appro->notes)
            <div class="info-grid__wide"><dt>Notes</dt><dd>{{ $appro->notes }}</dd></div>
            @endif
        </dl>
    </div>

    {{-- Lignes : toute la largeur --}}
    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr><th>Article</th><th class="cell-num">Quantité</th><th class="cell-num">Prix achat</th><th class="cell-num">Total</th></tr>
            </thead>
            <tbody>
                @foreach($appro->lignes as $l)
                <tr>
                    <td>{{ $l->article->entitled }}</td>
                    <td class="cell-num">{{ $l->quantite }}</td>
                    <td class="cell-num">{{ number_format($l->prix_achat, 0, ',', ' ') }} FCFA</td>
                    <td class="cell-num"><strong>{{ number_format($l->total_ligne, 0, ',', ' ') }} FCFA</strong></td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="cell-num" style="padding:.75rem 1rem;font-weight:700">TOTAL</td>
                    <td class="cell-num text-primary" style="padding:.75rem 1rem;font-weight:700">
                        {{ number_format($appro->montant_total, 0, ',', ' ') }} FCFA
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

</x-layout.app>
