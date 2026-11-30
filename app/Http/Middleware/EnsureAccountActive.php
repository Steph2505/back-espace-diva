<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    /**
     * Déconnecte immédiatement un utilisateur dont le compte vient d'être bloqué
     * (sans attendre la fin de sa session).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !$user->status) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Votre compte est bloqué.'], 403);
            }

            return redirect()->route('login')->withErrors(['email' => 'Votre compte est bloqué. Contactez un administrateur.']);
        }

        return $next($request);
    }
}
