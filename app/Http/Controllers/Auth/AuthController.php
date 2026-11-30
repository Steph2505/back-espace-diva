<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        // Compte bloqué : refusé même avec le bon mot de passe
        if (Auth::attempt($request->only('email', 'password') + ['status' => true])) {
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'));
        }

        $bloque = \App\Models\User::where('email', $request->email)->where('status', false)->exists();
        if ($bloque && \Illuminate\Support\Facades\Hash::check($request->password, (string) \App\Models\User::where('email', $request->email)->value('password'))) {
            return back()->withErrors([
                'email' => 'Votre compte est bloqué. Contactez un administrateur.',
            ])->withInput($request->only('email'));
        }

        return back()->withErrors([
            'email' => 'Identifiants incorrects.',
        ])->withInput($request->only('email'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
