<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — Espace DIVA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/sass/app.scss', 'resources/js/auth.js'])
    <style>
        body { display:flex; align-items:center; justify-content:center; min-height:100vh; background: linear-gradient(135deg, #7B3FA0 0%, #2C3E50 100%); }
        .login-box { background:#fff; border-radius:16px; padding:2.5rem; width:100%; max-width:400px; box-shadow: 0 20px 60px rgba(0,0,0,.2); }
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
            <h1>Espace DIVA</h1>
            <p>Gestion stock & ventes</p>
        </div>

        @if($errors->any())
            <x-ui.alert type="danger">{{ $errors->first() }}</x-ui.alert>
        @endif

        <form method="POST" action="{{ route('login.post') }}">
            @csrf
            <x-ui.input label="Adresse e-mail" name="email" type="email" required :value="old('email')" placeholder="vous@exemple.com" autofocus />
            <x-ui.input label="Mot de passe" name="password" type="password" required placeholder="••••••••" />
            <button type="submit" class="btn btn--primary btn--block mt-1">
                <i class="fas fa-sign-in-alt"></i> Se connecter
            </button>
        </form>

        <div style="text-align:center;margin-top:1.25rem;font-size:.85rem;color:#888">
            <a href="{{ route('password.request') }}" style="color:#7B3FA0;text-decoration:none">
                Mot de passe oublié ?
            </a>
        </div>
    </div>
</body>
</html>
