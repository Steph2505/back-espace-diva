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
    <form method="GET" class="period-bar" style="justify-content:flex-start;margin:0 0 1.25rem">
        <label for="dash-magasin" class="period-bar__label">Vue pour :</label>
        <x-ui.select id="dash-magasin" name="magasin_id" wrapper-style="margin:0;min-width:15rem"
                     onchange="this.form.requestSubmit()" aria-label="Magasin">
            @if(auth()->user()->isSuperAdmin())
            <option value="" @selected(!$filterMagasinId)>Tous les magasins</option>
            @endif
            @foreach($mesmagasins as $m)
            <option value="{{ $m->id }}" @selected((int) $filterMagasinId === $m->id)>{{ $m->entitled }}</option>
            @endforeach
        </x-ui.select>
    </form>
    @endif

    {{-- Statistiques : les cartes se répartissent sur toute la largeur --}}
    <div class="stat-grid">
        <x-dashboard.stat-card
            label="Ventes du jour"
            :value="number_format($statsJour['total'], 0, ',', ' ') . ' FCFA'"
            icon="fas fa-cash-register"
            color="success"
        />
        <x-dashboard.stat-card
            label="Ventes du mois"
            :value="number_format($statsMois['total'], 0, ',', ' ') . ' FCFA'"
            icon="fas fa-chart-line"
            color="primary"
        />
        <x-dashboard.stat-card
            label="Factures aujourd'hui"
            :value="$statsJour['nombre']"
            icon="fas fa-file-invoice"
            color="success"
        />
        <x-dashboard.stat-card
            label="{{ auth()->user()->isSuperAdmin() ? 'Clients (total)' : 'Mes clients' }}"
            :value="$nbClients"
            icon="fas fa-users"
            color="info"
        />
        <x-dashboard.stat-card
            label="Articles catalogue"
            :value="$nbArticles"
            icon="fas fa-tag"
            color="warning"
        />
        <x-dashboard.stat-card
            label="Alertes stock"
            :value="$alertes->count()"
            icon="fas fa-exclamation-triangle"
            color="danger"
        />
        {{-- Utilisateurs actifs — admin et super_admin uniquement --}}
        @if(!is_null($nbUtilisateurs))
        <x-dashboard.stat-card
            label="Utilisateurs actifs"
            :value="$nbUtilisateurs"
            icon="fas fa-user-cog"
            color="primary"
        />
        @endif
    </div>

    <div class="row">
        {{-- Graphe ventes 7 jours --}}
        <div class="col-6">
            <div class="card">
                <div class="card__header">
                    <h5 class="card__title">Ventes — 7 derniers jours</h5>
                </div>
                <div x-data="ventesChart(@js($ventesGraph))" style="position:relative">
                    <div style="height:240px"><canvas x-ref="canvas" aria-label="Ventes des 7 derniers jours"></canvas></div>
                    <p class="text-muted fs-sm text-center" x-show="sansVente" x-cloak style="margin-top:.5rem">
                        Aucune vente validée sur les 7 derniers jours.
                    </p>
                </div>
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
                    <a href="{{ route('stock.index', $filterMagasinId ? ['magasin_id' => $filterMagasinId] : []) }}" class="btn btn--ghost btn--sm">Voir tout</a>
                </div>
                @forelse($alertes->take(8) as $alerte)
                <div style="display:flex;justify-content:space-between;align-items:center;padding:.5rem 0;border-bottom:1px solid #f5f5f5">
                    <div>
                        <div style="font-size:.875rem;font-weight:500">{{ $alerte->article->entitled }}</div>
                        <div class="fs-xs text-muted">{{ $alerte->magasin->entitled }}</div>
                    </div>
                    <x-stock.stock-badge :qty="$alerte->qty_stock" :qty-min="$alerte->qty_min" />
                </div>
                @empty
                <p class="text-muted fs-sm" style="padding:.75rem 0">Aucune alerte de stock.</p>
                @endforelse
                @if($alertes->count() > 8)
                <p class="text-muted fs-sm" style="padding:.6rem 0 0">+ {{ $alertes->count() - 8 }} autre(s) ligne(s) en alerte — voir le stock.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Raccourcis rapides selon le rôle --}}
    <div class="row" style="margin-top:1.5rem">
        <div class="col-12">
            <div class="card">
                <h5 class="card__title mb-2">Accès rapides</h5>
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


</x-layout.app>
