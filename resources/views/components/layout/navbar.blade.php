<header class="navbar">
    <div class="navbar__left">
        <button class="navbar__toggle" @click="sidebarOpen = !sidebarOpen">
            <i class="fas fa-bars"></i>
        </button>
        <div class="navbar__search">
            <i class="fas fa-search"></i>
            <input type="text" placeholder="Rechercher...">
        </div>
    </div>

    <div class="navbar__right">

        {{-- Alertes stock --}}
        <div x-data="stockAlertes()" x-init="charger()" style="position:relative">
            <button class="btn btn--ghost" @click="ouvert = !ouvert" style="position:relative">
                <i class="fas fa-bell"></i>
                <span x-show="nb > 0" class="badge badge--danger"
                      style="position:absolute;top:-4px;right:-4px;padding:2px 5px;font-size:10px"
                      x-text="nb"></span>
            </button>
            <div x-show="ouvert" @click.outside="ouvert = false"
                 style="position:absolute;right:0;top:calc(100% + 8px);width:300px;background:#fff;border-radius:8px;box-shadow:0 4px 20px rgba(0,0,0,.12);z-index:200;overflow:hidden">
                <div style="padding:.75rem 1rem;border-bottom:1px solid #f0f0f0;font-weight:600;font-size:.85rem;">
                    Alertes stock <span class="badge badge--danger" x-text="nb"></span>
                </div>
                <div style="max-height:240px;overflow-y:auto">
                    <template x-for="a in alertes" :key="a.id">
                        <div style="padding:.6rem 1rem;border-bottom:1px solid #f8f8f8;font-size:.82rem">
                            <div x-text="a.article?.entitled" style="font-weight:500"></div>
                            <div class="text-muted"  x-text="`Stock: ${a.qty_stock} / Min: ${a.qty_min}`"></div>
                        </div>
                    </template>
                    <div x-show="alertes.length === 0" style="padding:1rem;text-align:center;color:#aaa;font-size:.85rem">
                        Aucune alerte
                    </div>
                </div>
                <div style="padding:.5rem 1rem;border-top:1px solid #f0f0f0;text-align:center">
                    <a href="{{ route('stock.index') }}" style="font-size:.82rem;color:#7B3FA0">Voir le stock</a>
                </div>
            </div>
        </div>

        {{-- Menu utilisateur connecté --}}
        <div x-data="{ open: false }" style="position:relative">
            <div class="navbar__user" @click="open = !open" style="cursor:pointer">
                <div class="navbar__user-avatar">
                    {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                </div>
                <div class="navbar__user-info">
                    <span style="font-size:.85rem;font-weight:600">{{ auth()->user()->name ?? 'Utilisateur' }}</span>
                    <span style="font-size:.72rem;color:#aaa">{{ auth()->user()->profils?->name ?? '' }}</span>
                </div>
                <i class="fas fa-chevron-down" style="font-size:.65rem;color:#aaa"></i>
            </div>

            <div x-show="open" @click.outside="open = false"
                 style="position:absolute;right:0;top:calc(100% + 6px);background:#fff;border-radius:8px;box-shadow:0 4px 20px rgba(0,0,0,.12);z-index:200;min-width:200px;overflow:hidden">

                <div style="padding:.75rem 1rem;border-bottom:1px solid #f0f0f0">
                    <div style="font-size:.85rem;font-weight:600;color:#2C3E50">
                        {{ auth()->user()->first_name ?? auth()->user()->name }}
                        {{ auth()->user()->last_name ?? '' }}
                    </div>
                    <div style="font-size:.75rem;color:#aaa">{{ auth()->user()->email }}</div>
                    <x-ui.badge type="info" style="margin-top:.3rem;font-size:.7rem">
                        {{ auth()->user()->profils?->name ?? 'Utilisateur' }}
                    </x-ui.badge>
                </div>

                <a href="{{ route('profile.index') }}"
                   style="display:flex;align-items:center;gap:.6rem;padding:.65rem 1rem;font-size:.85rem;color:#374151;text-decoration:none"
                   @click="open = false">
                    <i class="fas fa-user-edit text-primary"></i> Mon profil
                </a>

                <div style="border-top:1px solid #f0f0f0">
                    <form method="POST" action="{{ route('logout') }}"
                          data-confirm="Voulez-vous vraiment vous déconnecter ?"
                          data-confirm-title="Déconnexion" data-confirm-label="Se déconnecter"
                          data-confirm-color="danger" data-confirm-icon="fas fa-sign-out-alt">
                        @csrf
                        <button type="submit"
                                style="width:100%;display:flex;align-items:center;gap:.6rem;text-align:left;padding:.65rem 1rem;background:none;border:none;cursor:pointer;font-size:.85rem;color:#E74C3C">
                            <i class="fas fa-sign-out-alt"></i> Déconnexion
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
