<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>État du stock — {{ $magasin->entitled ?? 'Tous magasins' }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #222; padding: 20px; }
        .print-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 2px solid #7B3FA0; }
        .print-header h1 { font-size: 20px; font-weight: 700; color: #7B3FA0; }
        .print-header .meta { text-align: right; font-size: 11px; color: #666; }
        .filters-summary { background: #f9f5ff; border: 1px solid #e5d9f7; border-radius: 6px; padding: 10px 14px; margin-bottom: 18px; font-size: 11px; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        thead th { background: #7B3FA0; color: #fff; padding: 8px 10px; text-align: left; font-size: 11px; font-weight: 600; }
        tbody tr:nth-child(even) { background: #faf7ff; }
        tbody td { padding: 7px 10px; border-bottom: 1px solid #efe8f9; font-size: 11.5px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: 600; }
        .badge--ok      { background: #d1fae5; color: #065f46; }
        .badge--alert   { background: #fef3c7; color: #92400e; }
        .badge--rupture { background: #fee2e2; color: #991b1b; }
        .footer { margin-top: 24px; padding-top: 12px; border-top: 1px solid #ddd; font-size: 10px; color: #aaa; display: flex; justify-content: space-between; }
        .summary-row { background: #f3ebfa !important; font-weight: 600; }
        .no-print { display: none; }
        @media screen {
            .no-print { display: block; margin-bottom: 16px; }
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 10px; }
        }
    </style>
</head>
<body>

    {{-- Boutons d'action (masqués à l'impression) --}}
    <div class="no-print" style="display:flex;gap:.75rem;margin-bottom:1rem">
        <button onclick="window.print()" style="background:#7B3FA0;color:#fff;border:none;padding:.5rem 1.25rem;border-radius:6px;cursor:pointer;font-size:.85rem">
            <span>🖨</span> Imprimer / Exporter PDF
        </button>
        <a href="{{ route('stock.index', request()->except([]) ) }}"
           style="background:#f3f4f6;color:#555;border:1px solid #ddd;padding:.5rem 1.25rem;border-radius:6px;cursor:pointer;font-size:.85rem;text-decoration:none">
            ← Retour au stock
        </a>
    </div>

    <div class="print-header">
        <div>
            <h1>État du stock</h1>
            <div style="font-size:13px;color:#555;margin-top:4px">
                {{ $magasin->entitled ?? 'Tous les magasins' }}
            </div>
        </div>
        <div class="meta">
            <div><strong>Espace DIVA</strong></div>
            <div>Imprimé le {{ now()->format('d/m/Y à H:i') }}</div>
            <div>Par : {{ auth()->user()->name }}</div>
        </div>
    </div>

    {{-- Résumé des filtres --}}
    <div class="filters-summary">
        <strong>Filtres appliqués :</strong>
        Magasin : <strong>{{ $magasin->entitled ?? 'Tous' }}</strong>
        @if(request('search'))
        &nbsp;|&nbsp; Recherche : <strong>{{ request('search') }}</strong>
        @endif
        &nbsp;|&nbsp; Total articles : <strong>{{ $stocks->count() }}</strong>
        &nbsp;|&nbsp; En rupture : <strong>{{ $stocks->where('qty_stock', 0)->count() }}</strong>
        &nbsp;|&nbsp; En alerte : <strong>{{ $stocks->filter(fn($s) => $s->qty_stock > 0 && $s->qty_stock <= $s->qty_min)->count() }}</strong>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Article</th>
                <th>Code</th>
                <th>Catégorie</th>
                <th>Unité</th>
                <th>Seuil min.</th>
                <th>Stock actuel</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            @forelse($stocks as $i => $s)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td><strong>{{ $s->article->entitled }}</strong></td>
                <td><code>{{ $s->article->code }}</code></td>
                <td>{{ $s->article->categories->entitled ?? '—' }}</td>
                <td>{{ $s->article->unite }}</td>
                <td>{{ $s->qty_min }}</td>
                <td><strong>{{ $s->qty_stock }}</strong></td>
                <td>
                    @if($s->qty_stock == 0)
                        <span class="badge badge--rupture">Rupture</span>
                    @elseif($s->qty_stock <= $s->qty_min)
                        <span class="badge badge--alert">Alerte</span>
                    @else
                        <span class="badge badge--ok">OK</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align:center;padding:24px;color:#aaa">
                    Aucun article en stock pour ce magasin.
                </td>
            </tr>
            @endforelse

            @if($stocks->count() > 0)
            <tr class="summary-row">
                <td colspan="6" style="text-align:right;padding:8px 10px">Total quantités en stock :</td>
                <td colspan="2" style="padding:8px 10px">{{ $stocks->sum('qty_stock') }} unités</td>
            </tr>
            @endif
        </tbody>
    </table>

    <div class="footer">
        <span>Espace DIVA — Gestion de stock</span>
        <span>{{ now()->format('d/m/Y H:i') }}</span>
    </div>

</body>
</html>
