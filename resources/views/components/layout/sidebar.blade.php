<aside class="sidebar" :class="{ open: sidebarOpen }">

    <div class="sidebar__brand">
        <div class="sidebar__brand-logo">D</div>
        <span class="sidebar__brand-name">Espace DIVA</span>
    </div>

    <nav class="sidebar__nav" style="overflow-y:auto;max-height:calc(100vh - 120px)">

        <div class="sidebar__section-title">Principal</div>

        <div class="sidebar__item">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="fas fa-tachometer-alt"></i> Tableau de bord
            </a>
        </div>

        <div class="sidebar__section-title">Commerce</div>

        <div class="sidebar__item">
            <a href="{{ route('ventes.index') }}" class="{{ request()->routeIs('ventes.*') ? 'active' : '' }}">
                <i class="fas fa-cash-register"></i> Ventes
            </a>
        </div>
        <div class="sidebar__item">
            <a href="{{ route('clients.index') }}" class="{{ request()->routeIs('clients.*') ? 'active' : '' }}">
                <i class="fas fa-users"></i> Clients
            </a>
        </div>

        <div class="sidebar__section-title">Stock</div>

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
        <div class="sidebar__item">
            <a href="{{ route('transferts.index') }}" class="{{ request()->routeIs('transferts.*') ? 'active' : '' }}">
                <i class="fas fa-truck-moving"></i> Transferts
            </a>
        </div>
        <div class="sidebar__item">
            <a href="{{ route('approvisionnements.index') }}" class="{{ request()->routeIs('approvisionnements.*') ? 'active' : '' }}">
                <i class="fas fa-truck"></i> Approvisionnements
            </a>
        </div>
        <div class="sidebar__item">
            <a href="{{ route('fournisseurs.index') }}" class="{{ request()->routeIs('fournisseurs.*') ? 'active' : '' }}">
                <i class="fas fa-building"></i> Fournisseurs
            </a>
        </div>

        <div class="sidebar__section-title">Catalogue</div>

        <div class="sidebar__item">
            <a href="{{ route('articles.index') }}" class="{{ request()->routeIs('articles.*') ? 'active' : '' }}">
                <i class="fas fa-tag"></i> Articles
            </a>
        </div>
        <div class="sidebar__item">
            <a href="{{ route('categories.index') }}" class="{{ request()->routeIs('categories.*') ? 'active' : '' }}">
                <i class="fas fa-folder"></i> Catégories
            </a>
        </div>

        {{-- Administration — admin & super_admin uniquement --}}
        @if(auth()->user()?->hasAnyRole(['super_admin', 'admin']))
        <div class="sidebar__section-title">Administration</div>

        <div class="sidebar__item">
            <a href="{{ route('magasins.index') }}" class="{{ request()->routeIs('magasins.*') ? 'active' : '' }}">
                <i class="fas fa-store"></i> Magasins
            </a>
        </div>
        <div class="sidebar__item">
            <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'active' : '' }}">
                <i class="fas fa-user-cog"></i> Utilisateurs
            </a>
        </div>
        @endif

    </nav>

    <div class="sidebar__footer">
        v2.0 &copy; {{ date('Y') }} Espace DIVA
    </div>

</aside>
