<aside class="sidebar" :class="{ open: sidebarOpen }">

    <div class="sidebar__brand">
        <div class="sidebar__brand-logo">D</div>
        <span class="sidebar__brand-name">Espace DIVA</span>
    </div>

    <nav class="sidebar__nav">

        @php $u = auth()->user(); @endphp

        {{-- Principal --}}
        @if($u?->hasRight('dashboard.view'))
        <div class="sidebar__section-title">Principal</div>
        <div class="sidebar__item">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="fas fa-tachometer-alt"></i> Tableau de bord
            </a>
        </div>
        @endif
        {{-- Commerce --}}
        @if($u?->hasRight('ventes.manage') || $u?->hasRight('clients.manage'))
        <div class="sidebar__section-title">Commerce</div>

        @if($u?->hasRight('ventes.manage'))
        <div class="sidebar__item">
            <a href="{{ route('ventes.index') }}" class="{{ request()->routeIs('ventes.*') ? 'active' : '' }}">
                <i class="fas fa-cash-register"></i> Ventes
            </a>
        </div>
        @endif

        @if($u?->hasRight('clients.manage'))
        <div class="sidebar__item">
            <a href="{{ route('clients.index') }}" class="{{ request()->routeIs('clients.*') ? 'active' : '' }}">
                <i class="fas fa-users"></i> Clients
            </a>
        </div>
        @endif
        @endif

        {{-- Stock --}}
        @if($u?->hasRight('stock.manage') || $u?->hasRight('transferts.manage') || $u?->hasRight('approvisionnements.manage') || $u?->hasRight('fournisseurs.manage'))
        <div class="sidebar__section-title">Stock</div>

        @if($u?->hasRight('stock.manage'))
        <div class="sidebar__item">
            <a href="{{ route('stock.index') }}" class="{{ request()->routeIs('stock.index') ? 'active' : '' }}">
                <i class="fas fa-boxes"></i> État du stock
            </a>
        </div>
        <div class="sidebar__item">
            <a href="{{ route('stock.mouvements') }}" class="{{ request()->routeIs('stock.mouvements') ? 'active' : '' }}">
                <i class="fas fa-exchange-alt"></i> Mouvements
            </a>
        </div>
        @endif

        @if($u?->hasRight('transferts.manage'))
        <div class="sidebar__item">
            <a href="{{ route('transferts.index') }}" class="{{ request()->routeIs('transferts.*') ? 'active' : '' }}">
                <i class="fas fa-truck-moving"></i> Transferts
            </a>
        </div>
        @endif

        @if($u?->hasRight('approvisionnements.manage'))
        <div class="sidebar__item">
            <a href="{{ route('approvisionnements.index') }}" class="{{ request()->routeIs('approvisionnements.*') ? 'active' : '' }}">
                <i class="fas fa-truck"></i> Approvisionnements
            </a>
        </div>
        @endif

        @if($u?->hasRight('fournisseurs.manage'))
        <div class="sidebar__item">
            <a href="{{ route('fournisseurs.index') }}" class="{{ request()->routeIs('fournisseurs.*') ? 'active' : '' }}">
                <i class="fas fa-building"></i> Fournisseurs
            </a>
        </div>
        @endif
        @endif

        {{-- Catalogue --}}
        @if($u?->hasRight('articles.manage') || $u?->hasRight('categories.manage'))
        <div class="sidebar__section-title">Catalogue</div>

        @if($u?->hasRight('articles.manage'))
        <div class="sidebar__item">
            <a href="{{ route('articles.index') }}" class="{{ request()->routeIs('articles.*') ? 'active' : '' }}">
                <i class="fas fa-tag"></i> Articles
            </a>
        </div>
        @endif

        @if($u?->hasRight('categories.manage'))
        <div class="sidebar__item">
            <a href="{{ route('categories.index') }}" class="{{ request()->routeIs('categories.*') ? 'active' : '' }}">
                <i class="fas fa-folder"></i> Catégories
            </a>
        </div>
        @endif
        @endif

        {{-- Administration --}}
        @if($u?->hasRight('magasins.manage') || $u?->hasRight('users.manage'))
        <div class="sidebar__section-title">Administration</div>

        @if($u?->hasRight('magasins.manage'))
        <div class="sidebar__item">
            <a href="{{ route('magasins.index') }}" class="{{ request()->routeIs('magasins.*') ? 'active' : '' }}">
                <i class="fas fa-store"></i> Magasins
            </a>
        </div>
        @endif

        @if($u?->hasRight('users.manage'))
        <div class="sidebar__item">
            <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'active' : '' }}">
                <i class="fas fa-user-cog"></i> Utilisateurs
            </a>
        </div>
        @endif
        @endif

    </nav>

    <div class="sidebar__footer">
        v2.0 &copy; {{ date('Y') }} Espace DIVA
    </div>

</aside>
