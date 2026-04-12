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
                <h5 class="card__title" style="margin-bottom:1rem">
                    <i class="fas fa-user" style="color:#7B3FA0"></i> Informations personnelles
                </h5>
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf @method('PUT')

                    <div class="form-row form-row--2">
                        <div class="form-group">
                            <label>Prénom *</label>
                            <input type="text" name="first_name" class="form-control"
                                   value="{{ old('first_name', $user->first_name) }}" required>
                            @error('first_name')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group">
                            <label>Nom *</label>
                            <input type="text" name="last_name" class="form-control"
                                   value="{{ old('last_name', $user->last_name ?? $user->name) }}" required>
                            @error('last_name')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Adresse e-mail *</label>
                        <input type="email" name="email" class="form-control"
                               value="{{ old('email', $user->email) }}" required>
                        @error('email')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="text" name="phone" class="form-control"
                               value="{{ old('phone', $user->phone) }}" placeholder="ex: +225 07 00 00 00">
                    </div>

                    <div class="form-group">
                        <label>Rôle</label>
                        <input type="text" class="form-control" value="{{ $user->profils?->name ?? '—' }}" readonly
                               style="background:#f9fafb;cursor:not-allowed">
                    </div>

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
                <h5 class="card__title" style="margin-bottom:1rem">
                    <i class="fas fa-lock" style="color:#7B3FA0"></i> Changer le mot de passe
                </h5>
                <form method="POST" action="{{ route('profile.password') }}">
                    @csrf

                    <div class="form-group">
                        <label>Mot de passe actuel *</label>
                        <input type="password" name="current_password" class="form-control {{ $errors->has('current_password') ? 'is-invalid' : '' }}"
                               placeholder="••••••••" required>
                        @error('current_password')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-group">
                        <label>Nouveau mot de passe *</label>
                        <input type="password" name="password" class="form-control {{ $errors->has('password') ? 'is-invalid' : '' }}"
                               placeholder="Minimum 8 caractères" required>
                        @error('password')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-group">
                        <label>Confirmer le nouveau mot de passe *</label>
                        <input type="password" name="password_confirmation" class="form-control"
                               placeholder="••••••••" required>
                    </div>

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
                    <i class="fas fa-info-circle" style="color:#7B3FA0"></i> Informations du compte
                </h5>
                <div style="font-size:.85rem;display:flex;flex-direction:column;gap:.5rem">
                    <div style="display:flex;justify-content:space-between">
                        <span style="color:#888">Statut</span>
                        <x-ui.badge :type="$user->status ? 'success' : 'danger'">
                            {{ $user->status ? 'Actif' : 'Bloqué' }}
                        </x-ui.badge>
                    </div>
                    <div style="display:flex;justify-content:space-between">
                        <span style="color:#888">Membre depuis</span>
                        <span>{{ $user->created_at->format('d/m/Y') }}</span>
                    </div>
                    <div style="display:flex;justify-content:space-between">
                        <span style="color:#888">Dernière mise à jour</span>
                        <span>{{ $user->updated_at->format('d/m/Y H:i') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

</x-layout.app>
