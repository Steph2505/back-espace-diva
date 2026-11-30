<x-layout.app title="Mon profil">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Mon profil</h1>
            <p>{{ $user->profils?->name ?? 'Utilisateur' }}</p>
        </div>
    </div>

    <div class="row">
        {{-- Informations personnelles --}}
        <div class="col-6">
            <div class="card">
                <h5 class="card__title mb-2">
                    <i class="fas fa-user text-primary"></i> Informations personnelles
                </h5>
                <form method="POST" action="{{ route('profile.update') }}" data-confirm="Voulez-vous mettre à jour votre profil ?" data-confirm-title="Mettre à jour le profil">
                    @csrf @method('PUT')

                    <div class="form-row form-row--2">
                        <x-ui.input label="Prénom" name="first_name" required :value="old('first_name', $user->first_name)" />
                        <x-ui.input label="Nom" name="last_name" required :value="old('last_name', $user->last_name ?? $user->name)" />
                    </div>

                    <x-ui.input label="Adresse e-mail" name="email" type="email" required :value="old('email', $user->email)" />

                    <x-ui.input label="Téléphone" name="phone" :value="old('phone', $user->phone)" placeholder="ex: +225 07 00 00 00" />

                    <x-ui.input label="Rôle" :value="$user->profils?->name ?? '—'" readonly style="background:#f9fafb;cursor:not-allowed" />

                    <div class="form-group">
                        <label>Magasins assignés</label>
                        <div style="display:flex;flex-wrap:wrap;gap:.4rem">
                            @forelse($user->magasins as $m)
                            <span class="badge" style="background:#e0e7ff;color:#4f46e5;padding:.3rem .7rem;border-radius:4px;font-size:.8rem">
                                {{ $m->entitled }}
                            </span>
                            @empty
                            <span style="color:#aaa;font-size:.85rem">Aucun magasin assigné</span>
                            @endforelse
                        </div>
                    </div>

                    <button type="submit" class="btn btn--primary">
                        <i class="fas fa-save"></i> Mettre à jour
                    </button>
                </form>
            </div>
        </div>

        {{-- Changer le mot de passe --}}
        <div class="col-6">
            <div class="card">
                <h5 class="card__title mb-2">
                    <i class="fas fa-lock text-primary"></i> Changer le mot de passe
                </h5>
                <form method="POST" action="{{ route('profile.password') }}" data-confirm="Voulez-vous changer votre mot de passe ?" data-confirm-title="Changer le mot de passe" data-confirm-icon="fas fa-key">
                    @csrf

                    <x-ui.input label="Mot de passe actuel" name="current_password" type="password" required placeholder="••••••••" />

                    <x-ui.input label="Nouveau mot de passe" name="password" type="password" required placeholder="Minimum 8 caractères" />

                    <x-ui.input label="Confirmer le nouveau mot de passe" name="password_confirmation" type="password" required placeholder="••••••••" />

                    <x-ui.alert type="info" style="font-size:.82rem;margin-bottom:.75rem">
                        Le mot de passe doit contenir au moins 8 caractères.
                    </x-ui.alert>

                    <button type="submit" class="btn btn--primary">
                        <i class="fas fa-key"></i> Changer le mot de passe
                    </button>
                </form>
            </div>

            {{-- Informations du compte --}}
            <div class="card" style="margin-top:1.25rem">
                <h5 class="card__title" style="margin-bottom:.75rem">
                    <i class="fas fa-info-circle text-primary"></i> Informations du compte
                </h5>
                <div style="font-size:.85rem;display:flex;flex-direction:column;gap:.5rem">
                    <div class="d-flex justify-between">
                        <span class="text-muted">Statut</span>
                        <x-ui.badge :type="$user->status ? 'success' : 'danger'">
                            {{ $user->status ? 'Actif' : 'Bloqué' }}
                        </x-ui.badge>
                    </div>
                    <div class="d-flex justify-between">
                        <span class="text-muted">Membre depuis</span>
                        <span>{{ $user->created_at->format('d/m/Y') }}</span>
                    </div>
                    <div class="d-flex justify-between">
                        <span class="text-muted">Dernière mise à jour</span>
                        <span>{{ $user->updated_at->format('d/m/Y H:i') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

</x-layout.app>
