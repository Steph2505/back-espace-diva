<x-layout.app title="Tableau de bord">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Tableau de bord</h1>
            <p>Bienvenue, {{ auth()->user()->name }}</p>
        </div>
        <x-ui.button href="{{ route('ventes.create') }}" color="primary">
            <i class="fas fa-plus"></i> Nouvelle vente
        </x-ui.button>
    </div>

    {{-- Sélecteur de magasin (si plusieurs accessibles) --}}
    @if($mesmagasins->count() > 1)
    <form method="GET" style="display:flex;align-items:center;gap:.75rem;margin-bottom:1.5rem">
        <label style="font-size:.85rem;color:#666;white-space:nowrap">Vue pour :</label>
        <select name="magasin_id" class="form-control" style="max-width:220px" onchange="this.form.submit()">
            @if(auth()->user()->isSuperAdmin())
            <option value="">Tous les magasins</option>
            @endif
            @foreach($mesmagasins as $m)
            <option value="{{ $m->id }}" {{ $filterMagasinId == $m->id ? 'selected' : '' }}>
                {{ $m->entitled }}
            </option>
            @endforeach
        </select>
    </form>
    @endif

    {{-- Stats du jour --}}
    <div class="row" style="margin-bottom:1.5rem">
        <div class="col-4">
            <x-dashboard.stat-card
                label="Ventes du jour"
                :value="number_format($statsJour['total'], 0, ',', ' ') . ' FCFA'"
                icon="fas fa-cash-register"
                color="success"
            />
        </div>
        <div class="col-4">
            <x-dashboard.stat-card
                label="Ventes du mois"
                :value="number_format($statsMois['total'], 0, ',', ' ') . ' FCFA'"
                icon="fas fa-chart-line"
                color="primary"
            />
        </div>
        <div class="col-4">
            <x-dashboard.stat-card
                label="Factures aujourd'hui"
                :value="$statsJour['nombre']"
                icon="fas fa-file-invoice"
                color="success"
            />
        </div>

        {{-- Clients — tous les rôles mais filtrés selon magasins --}}
        <div class="col-4">
            <x-dashboard.stat-card
                label="{{ auth()->user()->isSuperAdmin() ? 'Clients (total)' : 'Mes clients' }}"
                :value="$nbClients"
                icon="fas fa-users"
                color="info"
            />
        </div>

        <div class="col-4">
            <x-dashboard.stat-card
                label="Articles catalogue"
                :value="$nbArticles"
                icon="fas fa-tag"
                color="warning"
            />
        </div>

        <div class="col-4">
            <x-dashboard.stat-card
                label="Alertes stock"
                :value="$alertes->count()"
                icon="fas fa-exclamation-triangle"
                color="danger"
            />
        </div>

        {{-- Utilisateurs actifs — admin et super_admin uniquement --}}
        @if(!is_null($nbUtilisateurs))
        <div class="col-4">
            <x-dashboard.stat-card
                label="Utilisateurs actifs"
                :value="$nbUtilisateurs"
                icon="fas fa-user-cog"
                color="primary"
            />
        </div>
        @endif
    </div>

    <div class="row">
        {{-- Graphe ventes 7 jours --}}
        <div class="col-6">
            <div class="card">
                <div class="card__header">
                    <h5 class="card__title">Ventes — 7 derniers jours</h5>
                </div>
                <canvas id="ventesChart" height="180"></canvas>
            </div>
        </div>

        {{-- Alertes stock --}}
        <div class="col-6">
            <div class="card">
                <div class="card__header">
                    <h5 class="card__title">
                        <i class="fas fa-exclamation-triangle text-warning"></i>
                        Alertes stock
                    </h5>
                    <a href="{{ route('stock.index') }}" class="btn btn--ghost btn--sm">Voir tout</a>
                </div>
                @forelse($alertes->take(8) as $alerte)
                <div style="display:flex;justify-content:space-between;align-items:center;padding:.5rem 0;border-bottom:1px solid #f5f5f5">
                    <div>
                        <div style="font-size:.875rem;font-weight:500">{{ $alerte->article->entitled }}</div>
                        <div style="font-size:.75rem;color:#888">{{ $alerte->magasin->entitled }}</div>
                    </div>
                    <x-stock.stock-badge :qty="$alerte->qty_stock" :qty-min="$alerte->qty_min" />
                </div>
                @empty
                <p class="text-muted fs-sm" style="padding:.75rem 0">Aucune alerte de stock.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Raccourcis rapides selon le rôle --}}
    <div class="row" style="margin-top:1.5rem">
        <div class="col-12">
            <div class="card">
                <h5 class="card__title" style="margin-bottom:1rem">Accès rapides</h5>
                <div style="display:flex;gap:.75rem;flex-wrap:wrap">
                    <a href="{{ route('ventes.create') }}" class="btn btn--primary">
                        <i class="fas fa-plus"></i> Nouvelle vente
                    </a>
                    <a href="{{ route('ventes.index') }}" class="btn btn--outline">
                        <i class="fas fa-list"></i> Voir les ventes
                    </a>
                    <a href="{{ route('clients.index') }}" class="btn btn--outline">
                        <i class="fas fa-users"></i> Clients
                    </a>
                    <a href="{{ route('stock.index') }}" class="btn btn--outline">
                        <i class="fas fa-boxes"></i> Stock
                    </a>
                    <a href="{{ route('transferts.create') }}" class="btn btn--outline">
                        <i class="fas fa-exchange-alt"></i> Transfert stock
                    </a>
                    @if(auth()->user()->hasAnyRole(['super_admin', 'admin']))
                    <a href="{{ route('approvisionnements.create') }}" class="btn btn--outline">
                        <i class="fas fa-truck"></i> Approvisionnement
                    </a>
                    <a href="{{ route('users.index') }}" class="btn btn--ghost">
                        <i class="fas fa-user-cog"></i> Utilisateurs
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
    const ctx = document.getElementById('ventesChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: {!! json_encode(array_column($ventesGraph, 'jour')) !!},
            datasets: [{
                label: 'Ventes (FCFA)',
                data: {!! json_encode(array_column($ventesGraph, 'total')) !!},
                backgroundColor: 'rgba(123, 63, 160, 0.15)',
                borderColor: '#7B3FA0',
                borderWidth: 2,
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });
    </script>
    @endpush

</x-layout.app>
