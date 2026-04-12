<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vente {{ $vente->numero }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Courier New', monospace; font-size: 12px; color: #000; background: #fff; }

        .page { max-width: 320px; margin: 0 auto; padding: 1rem; }

        .header { text-align: center; margin-bottom: 1rem; padding-bottom: .75rem; border-bottom: 2px dashed #000; }
        .header h2 { font-size: 18px; font-weight: 700; letter-spacing: 2px; }
        .header p  { font-size: 11px; color: #444; margin-top: .2rem; }

        .info { margin-bottom: .75rem; padding-bottom: .75rem; border-bottom: 1px dashed #000; font-size: 11px; line-height: 1.8; }

        .cols { display: flex; justify-content: space-between; font-size: 11px; font-weight: 700; padding: .3rem 0; border-bottom: 1px dashed #000; }
        .row  { display: flex; justify-content: space-between; font-size: 11px; padding: .25rem 0; border-bottom: 1px solid #eee; }
        .row .name { flex: 1; }
        .row .qty  { width: 30px; text-align: center; }
        .row .prix { width: 80px; text-align: right; }

        .total { display: flex; justify-content: space-between; font-size: 14px; font-weight: 700; padding: .6rem 0; border-top: 2px dashed #000; margin-top: .5rem; }

        .paiements { margin-top: .5rem; padding-top: .5rem; border-top: 1px dashed #000; font-size: 11px; }
        .paiements .line { display: flex; justify-content: space-between; padding: .2rem 0; }
        .reste { color: #c00; font-weight: 700; }

        .footer { text-align: center; margin-top: 1rem; padding-top: .75rem; border-top: 2px dashed #000; font-size: 11px; color: #555; line-height: 1.8; }

        @media print {
            body { margin: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
<div class="page">

    {{-- Bouton impression --}}
    <div class="no-print" style="text-align:right;margin-bottom:1rem">
        <button onclick="window.print()" style="padding:.4rem .9rem;background:#7B3FA0;color:#fff;border:none;border-radius:4px;cursor:pointer;font-size:13px">
            🖨️ Imprimer
        </button>
        <button onclick="window.close()" style="padding:.4rem .9rem;background:#eee;color:#333;border:none;border-radius:4px;cursor:pointer;font-size:13px;margin-left:.5rem">
            ✕ Fermer
        </button>
    </div>

    <div class="header">
        <h2>ESPACE DIVA</h2>
        <p>Produits capillaires</p>
        <p>{{ $vente->magasin->entitled }}</p>
    </div>

    <div class="info">
        <div>N° : <strong>{{ $vente->numero }}</strong></div>
        <div>Date : {{ $vente->date_vente->format('d/m/Y') }}</div>
        <div>Vendeur : {{ $vente->user->name }}</div>
        @if($vente->client)
        <div>Client : {{ $vente->client->nom }} {{ $vente->client->prenom }}</div>
        @if($vente->client->telephone)
        <div>Tél : {{ $vente->client->telephone }}</div>
        @endif
        @else
        <div>Client : Client de passage</div>
        @endif
        <div>Statut : <strong>{{ ucfirst($vente->statut) }}</strong></div>
    </div>

    <div class="cols">
        <span class="name">ARTICLE</span>
        <span class="qty">QTÉ</span>
        <span class="prix">PU</span>
        <span class="prix">TOTAL</span>
    </div>

    @foreach($vente->lignes as $ligne)
    <div class="row">
        <span class="name">{{ $ligne->article->entitled }}</span>
        <span class="qty">{{ $ligne->quantite }}</span>
        <span class="prix">{{ number_format($ligne->prix_unitaire, 0, ',', ' ') }}</span>
        <span class="prix">{{ number_format($ligne->total_ligne, 0, ',', ' ') }}</span>
    </div>
    @endforeach

    @if($vente->remise > 0)
    <div class="row">
        <span class="name">Remise {{ $vente->remise }}%</span>
        <span class="prix" style="color:#c00">-{{ number_format($vente->montant_ht - $vente->montant_total, 0, ',', ' ') }}</span>
    </div>
    @endif

    <div class="total">
        <span>TOTAL</span>
        <span>{{ number_format($vente->montant_total, 0, ',', ' ') }} FCFA</span>
    </div>

    <div class="paiements">
        @foreach($vente->paiements as $p)
        <div class="line">
            <span>{{ ucfirst(str_replace('_',' ',$p->mode_paiement)) }} ({{ $p->date_paiement->format('d/m/Y') }})</span>
            <span>{{ number_format($p->montant, 0, ',', ' ') }} FCFA</span>
        </div>
        @endforeach
        @php $reste = $vente->getResteAPayer(); @endphp
        @if($reste > 0)
        <div class="line reste">
            <span>Reste à payer</span>
            <span>{{ number_format($reste, 0, ',', ' ') }} FCFA</span>
        </div>
        @else
        <div class="line" style="color:green;font-weight:700">
            <span>Soldée ✓</span>
            <span></span>
        </div>
        @endif
    </div>

    <div class="footer">
        Merci pour votre confiance !<br>
        Espace DIVA — {{ date('Y') }}
    </div>

</div>
</body>
</html>
