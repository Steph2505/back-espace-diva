<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialisation du mot de passe — Espace DIVA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/sass/app.scss'])
    <style>
        body { display:flex; align-items:center; justify-content:center; min-height:100vh; background: linear-gradient(135deg, #7B3FA0 0%, #2C3E50 100%); }
        .login-box { background:#fff; border-radius:16px; padding:2.5rem; width:100%; max-width:420px; box-shadow: 0 20px 60px rgba(0,0,0,.2); }
        .login-logo { text-align:center; margin-bottom:2rem; }
        .login-logo .logo { width:70px;height:70px;background:#7B3FA0;border-radius:16px;display:inline-flex;align-items:center;justify-content:center;font-size:2rem;color:#fff;font-weight:700; }
        .login-logo h1 { font-size:1.4rem;margin:.75rem 0 .2rem;color:#2C3E50; }
        .login-logo p { color:#888;font-size:.85rem; }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="login-logo">
            <div class="logo">D</div>
            <h1>Nouveau mot de passe</h1>
            <p>Choisissez un mot de passe sécurisé</p>
        </div>

        @if($errors->any())
            <x-ui.alert type="danger">{{ $errors->first() }}</x-ui.alert>
        @endif

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="form-group">
                <label>Adresse e-mail</label>
                <input type="email" name="email" class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}"
                       value="{{ old('email', $email) }}" required>
            </div>
            <div class="form-group">
                <label>Nouveau mot de passe</label>
                <input type="password" name="password" class="form-control {{ $errors->has('password') ? 'is-invalid' : '' }}"
                       placeholder="Minimum 8 caractères" required>
                @error('password')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-group">
                <label>Confirmer le mot de passe</label>
                <input type="password" name="password_confirmation" class="form-control" required>
            </div>
            <button type="submit" class="btn btn--primary btn--block" style="margin-top:.5rem">
                <i class="fas fa-lock"></i> Réinitialiser le mot de passe
            </button>
        </form>
    </div>
</body>
</html>
