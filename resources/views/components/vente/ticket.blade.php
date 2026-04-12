@props(['vente'])

<div class="ticket">
    <div class="ticket__header">
        <h3>ESPACE DIVA</h3>
        <p>Produits capillaires</p>
        <p>{{ $vente->magasin->entitled ?? '' }}</p>
    </div>

    <div class="ticket__info">
        <div>N° : <strong>{{ $vente->numero }}</strong></div>
        <div>Date : {{ $vente->date_vente->format('d/m/Y H:i') }}</div>
        @if($vente->client)
        <div>Client : {{ $vente->client->nom }} {{ $vente->client->prenom }}</div>
        @endif
        <div>Vendeur : {{ $vente->user->name }}</div>
    </div>

    <hr class="ticket__separator">

    <div>
        <div class="ticket__line" style="font-weight:700;font-size:11px;">
            <span class="ticket__line-name">ARTICLE</span>
            <span class="ticket__line-qty">QTÉ</span>
            <span class="ticket__line-prix">TOTAL</span>
        </div>
        <hr class="ticket__separator">
        @foreach($vente->lignes as $ligne)
        <div class="ticket__line">
            <span class="ticket__line-name">{{ Str::limit($ligne->article->entitled, 18) }}</span>
            <span class="ticket__line-qty">{{ $ligne->quantite }}</span>
            <span class="ticket__line-prix">{{ number_format($ligne->total_ligne, 0, ',', ' ') }}</span>
        </div>
        @endforeach
    </div>

    <div class="ticket__total">
        <span>TOTAL</span>
        <span>{{ number_format($vente->montant_total, 0, ',', ' ') }} FCFA</span>
    </div>

    @if($vente->montant_paye > 0)
    <div class="ticket__line" style="padding:.3rem 0">
        <span>Payé</span>
        <span>{{ number_format($vente->montant_paye, 0, ',', ' ') }} FCFA</span>
    </div>
    @if($vente->montant_paye < $vente->montant_total)
    <div class="ticket__line" style="color:#E74C3C">
        <span>Reste</span>
        <span>{{ number_format($vente->montant_total - $vente->montant_paye, 0, ',', ' ') }} FCFA</span>
    </div>
    @endif
    @endif

    <div class="ticket__footer">
        Merci pour votre confiance !<br>
        Espace DIVA — {{ date('Y') }}
    </div>
</div>
