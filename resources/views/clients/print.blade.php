<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bilan client — {{ $client->nom }} {{ $client->prenom }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 12px; color: #111; background: #fff; }

        .page { max-width: 780px; margin: 0 auto; padding: 1.5rem; }

        /* En-tête */
        .header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 2px solid #7B3FA0; }
        .header-brand h2 { font-size: 20px; font-weight: 700; color: #7B3FA0; letter-spacing: 1px; }
        .header-brand p  { font-size: 11px; color: #666; }
        .header-meta     { text-align: right; font-size: 11px; color: #555; line-height: 1.8; }
        .header-meta strong { font-size: 13px; color: #111; }

        /* Blocs info */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem; }
        .bloc { border: 1px solid #e0e0e0; border-radius: 6px; padding: .85rem 1rem; }
        .bloc h3 { font-size: 11px; font-weight: 700; text-transform: uppercase; color: #7B3FA0; letter-spacing: .5px; margin-bottom: .6rem; border-bottom: 1px solid #f0e8f8; padding-bottom: .4rem; }
        .info-row { display: flex; justify-content: space-between; padding: .25rem 0; font-size: 11.5px; }
        .info-row span:first-child { color: #666; }
        .info-row span:last-child  { font-weight: 600; }

        /* Tableau factures */
        .section-title { font-size: 13px; font-weight: 700; color: #2c3e50; margin-bottom: .75rem; padding-bottom: .4rem; border-bottom: 2px solid #e0e0e0; }

        table { width: 100%; border-collapse: collapse; font-size: 11px; margin-bottom: 1.5rem; }
        thead th { background: #7B3FA0; color: #fff; padding: .45rem .6rem; text-align: left; font-weight: 600; }
        tbody tr:nth-child(even) { background: #faf7ff; }
        tbody td { padding: .4rem .6rem; border-bottom: 1px solid #f0f0f0; }
        tfoot td { padding: .4rem .6rem; font-weight: 700; background: #f5f5f5; }

        .badge { display: inline-block; padding: .15rem .45rem; border-radius: 4px; font-size: 10px; font-weight: 600; }
        .badge-success { background: #d4edda; color: #1a7a40; }
        .badge-danger  { background: #fde8e8; color: #c0392b; }
        .badge-info    { background: #e8f4fd; color: #1a6fa3; }

        .text-red   { color: #E74C3C; }
        .text-green { color: #27AE60; }
        .text-muted { color: #888; }

        /* Récap financier final */
        .recap { border: 2px solid #7B3FA0; border-radius: 6px; padding: 1rem; margin-bottom: 1.5rem; }
        .recap h3 { font-size: 12px; font-weight: 700; color: #7B3FA0; text-transform: uppercase; margin-bottom: .75rem; }
        .recap-row { display: flex; justify-content: space-between; padding: .35rem 0; border-bottom: 1px solid #f0e8f8; font-size: 12px; }
        .recap-row:last-child { border-bottom: none; font-size: 13px; font-weight: 700; padding-top: .5rem; margin-top: .25rem; border-top: 2px solid #7B3FA0; }

        .footer { text-align: center; font-size: 10px; color: #999; padding-top: 1rem; border-top: 1px solid #eee; margin-top: 1rem; }

        .no-print { margin-bottom: 1.5rem; display: flex; gap: .5rem; }
        @media print {
            .no-print { display: none !important; }
            body { font-size: 11px; }
        }
    </style>
</head>
<body>
<div class="page">

    <div class="no-print">
        <button onclick="window.print()" style="padding:.4rem .9rem;background:#7B3FA0;color:#fff;border:none;border-radius:4px;cursor:pointer;font-size:13px">
            🖨️ Imprimer
        </button>
        <button onclick="window.close()" style="padding:.4rem .9rem;background:#eee;color:#333;border:none;border-radius:4px;cursor:pointer;font-size:13px">
            ✕ Fermer
        </button>
    </div>

    {{-- En-tête --}}
    <div class="header">
        <div class="header-brand">
            <h2>ESPACE DIVA</h2>
            <p>Produits capillaires</p>
        </div>
        <div class="header-meta">
            <strong>Bilan client</strong><br>
            {{ $client->nom }} {{ $client->prenom }}<br>
            Imprimé le {{ now()->format('d/m/Y à H:i') }}
        </div>
    </div>

    @php
        $totalAchats = $client->total_achats;
        $totalPaye   = $client->total_paye;
        $solde       = $client->solde;
        $ristourne   = round($totalAchats * $client->taux_ristourne / 100, 2);
        // Nombre à 2 décimales au plus, sans zéros inutiles : 49,6 · 50 · 1 240,5
        $fmt         = fn($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ',');
        $dette       = $client->dette_totale;
        $avoir       = $client->avoir;
    @endphp

    {{-- Infos client + Situation financière --}}
    <div class="grid-2">
        <div class="bloc">
            <h3>Informations client</h3>
            <div class="info-row"><span>Nom</span><span>{{ $client->nom }} {{ $client->prenom }}</span></div>
            <div class="info-row"><span>Téléphone</span><span>{{ $client->telephone ?: '—' }}</span></div>
            <div class="info-row"><span>Email</span><span>{{ $client->email ?: '—' }}</span></div>
            <div class="info-row"><span>Type</span><span>{{ ucfirst($client->type_client) }}</span></div>
            <div class="info-row"><span>Taux ristourne</span><span>{{ $fmt($client->taux_ristourne) }} %</span></div>
            @if($client->adresse)
            <div class="info-row"><span>Adresse</span><span>{{ $client->adresse }}</span></div>
            @endif
        </div>
        <div class="bloc">
            <h3>Situation financière</h3>
            <div class="info-row">
                <span>Total des achats</span>
                <span>{{ number_format($totalAchats, 0, ',', ' ') }} FCFA</span>
            </div>
            <div class="info-row">
                <span>Total payé</span>
                <span class="text-green">{{ number_format($totalPaye, 0, ',', ' ') }} FCFA</span>
            </div>
            <div class="info-row">
                <span>Ristourne ({{ $fmt($client->taux_ristourne) }} %)</span>
                <span class="text-primary">{{ $fmt($ristourne) }} FCFA</span>
            </div>
            <div class="info-row">
                <span>Nb ventes validées</span>
                <span>{{ $client->nb_ventes }}</span>
            </div>
            <div class="info-row" style="margin-top:.5rem;padding-top:.5rem;border-top:1px solid #eee">
                <span>{{ $solde < 0 ? 'Dette client' : ($solde > 0 ? 'Avoir' : 'Solde') }}</span>
                <span class="{{ $solde < 0 ? 'text-red' : ($solde > 0 ? 'text-green' : 'text-muted') }}">
                    @if($solde < 0) -{{ number_format($dette, 0, ',', ' ') }} FCFA
                    @elseif($solde > 0) +{{ number_format($avoir, 0, ',', ' ') }} FCFA
                    @else Soldé
                    @endif
                </span>
            </div>
        </div>
    </div>

    {{-- Détail de chaque facture --}}
    <div class="section-title">
        Détail des factures ({{ $client->ventes->count() }} vente{{ $client->ventes->count() > 1 ? 's' : '' }})
    </div>

    @if($client->ventes->isEmpty())
    <p class="text-muted mb-3">Aucune vente enregistrée.</p>
    @else
    @foreach($client->ventes as $v)
    @php $reste = $v->getResteAPayer(); $sc = ['validée'=>'badge-success','annulée'=>'badge-danger','brouillon'=>'badge-info'][$v->statut] ?? 'badge-info'; @endphp

    <div style="border:1px solid #e0e0e0;border-radius:6px;margin-bottom:1.25rem;page-break-inside:avoid">

        {{-- En-tête de la facture --}}
        <div style="display:flex;justify-content:space-between;align-items:center;padding:.6rem 1rem;background:#f9f6ff;border-bottom:1px solid #e0e0e0;border-radius:6px 6px 0 0">
            <div>
                <strong style="font-size:12px">{{ $v->numero }}</strong>
                <span style="margin:0 .5rem;color:#ccc">|</span>
                <span style="font-size:11px;color:#555">{{ $v->date_vente->format('d/m/Y') }}</span>
                <span style="margin:0 .5rem;color:#ccc">|</span>
                <span style="font-size:11px;color:#555">{{ $v->magasin->entitled }}</span>
            </div>
            <div style="display:flex;align-items:center;gap:.75rem">
                <span class="badge {{ $sc }}">{{ ucfirst($v->statut) }}</span>
                @if($v->notes)
                <span style="font-size:10px;color:#888;font-style:italic">{{ $v->notes }}</span>
                @endif
            </div>
        </div>

        {{-- Lignes articles --}}
        <table style="margin-bottom:0">
            <thead>
                <tr>
                    <th style="width:45%">Article</th>
                    <th style="width:12%;text-align:center">Qté</th>
                    <th style="width:18%;text-align:right">Prix unit.</th>
                    <th style="width:25%;text-align:right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($v->lignes as $ligne)
                <tr>
                    <td>{{ $ligne->article->entitled }}</td>
                    <td style="text-align:center">{{ $ligne->quantite }}</td>
                    <td class="text-right">{{ number_format($ligne->prix_unitaire, 0, ',', ' ') }} FCFA</td>
                    <td class="text-right"><strong>{{ number_format($ligne->total_ligne, 0, ',', ' ') }} FCFA</strong></td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                @if($v->remise > 0)
                <tr>
                    <td colspan="3" style="text-align:right;color:#888">Sous-total HT</td>
                    <td class="text-right">{{ number_format($v->montant_ht, 0, ',', ' ') }} FCFA</td>
                </tr>
                <tr>
                    <td colspan="3" style="text-align:right;color:#E74C3C">Remise {{ $v->remise }}%</td>
                    <td style="text-align:right;color:#E74C3C">-{{ number_format($v->montant_ht - $v->montant_total, 0, ',', ' ') }} FCFA</td>
                </tr>
                @endif
                <tr style="background:#ede8f8">
                    <td colspan="3" style="text-align:right;font-weight:700">TOTAL</td>
                    <td style="text-align:right;font-weight:700;color:#7B3FA0">{{ number_format($v->montant_total, 0, ',', ' ') }} FCFA</td>
                </tr>
            </tfoot>
        </table>

        {{-- Paiements & solde --}}
        <div style="display:flex;justify-content:flex-end;gap:2rem;padding:.5rem 1rem;border-top:1px solid #f0f0f0;font-size:11px">
            <span class="text-label">
                Payé :
                <strong class="text-green">{{ number_format($v->montant_paye, 0, ',', ' ') }} FCFA</strong>
            </span>
            <span class="text-label">
                Reste :
                <strong class="{{ $reste > 0 ? 'text-red' : 'text-green' }}">
                    {{ $reste > 0 ? number_format($reste, 0, ',', ' ') . ' FCFA' : 'Soldée ✓' }}
                </strong>
            </span>
        </div>

        {{-- Modes de paiement --}}
        @if($v->paiements->isNotEmpty())
        <div style="padding:.4rem 1rem .6rem;font-size:10px;color:#666;border-top:1px dashed #eee">
            Paiements :
            @foreach($v->paiements as $p)
            <span style="margin-right:.75rem">
                {{ $p->date_paiement->format('d/m/Y') }} — {{ ucfirst(str_replace('_',' ',$p->mode_paiement)) }} :
                <strong>{{ number_format($p->montant, 0, ',', ' ') }} FCFA</strong>
                @if($p->reference) (Réf: {{ $p->reference }}) @endif
            </span>
            @endforeach
        </div>
        @endif

    </div>
    @endforeach

    {{-- Ligne de totaux globaux --}}
    <div style="display:flex;justify-content:flex-end;gap:2rem;padding:.75rem 1rem;background:#f5f5f5;border-radius:6px;margin-bottom:1.5rem;font-size:12px">
        <span>Total facturé : <strong>{{ number_format($client->ventes->sum('montant_total'), 0, ',', ' ') }} FCFA</strong></span>
        <span>Total payé : <strong class="text-green">{{ number_format($client->ventes->sum('montant_paye'), 0, ',', ' ') }} FCFA</strong></span>
        <span>Reste global : <strong class="{{ $dette > 0 ? 'text-red' : 'text-green' }}">{{ $dette > 0 ? number_format($dette, 0, ',', ' ') . ' FCFA' : 'Soldé ✓' }}</strong></span>
    </div>
    @endif

    {{-- Récap final --}}
    <div class="recap">
        <h3>Récapitulatif</h3>
        <div class="recap-row">
            <span>Total des achats (ventes validées)</span>
            <span>{{ number_format($totalAchats, 0, ',', ' ') }} FCFA</span>
        </div>
        <div class="recap-row">
            <span>Total payé</span>
            <span class="text-green">{{ number_format($totalPaye, 0, ',', ' ') }} FCFA</span>
        </div>
        <div class="recap-row">
            <span>Ristourne appliquée ({{ $fmt($client->taux_ristourne) }} % × total achats)</span>
            <span class="text-primary">{{ $fmt($ristourne) }} FCFA</span>
        </div>
        <div class="recap-row">
            <span>{{ $solde < 0 ? 'Dette restante' : ($solde > 0 ? 'Avoir client' : 'Solde') }}</span>
            <span class="{{ $solde < 0 ? 'text-red' : ($solde > 0 ? 'text-green' : 'text-muted') }}">
                @if($solde < 0) -{{ number_format($dette, 0, ',', ' ') }} FCFA
                @elseif($solde > 0) +{{ number_format($avoir, 0, ',', ' ') }} FCFA
                @else Soldé
                @endif
            </span>
        </div>
    </div>

    <div class="footer">
        Espace DIVA — Bilan généré le {{ now()->format('d/m/Y à H:i') }} — Confidentiel
    </div>

</div>
</body>
</html>
