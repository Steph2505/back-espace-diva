<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMagasinAccess
{
    /**
     * Vérifie que le magasin_id présent dans la requête est autorisé
     * pour l'utilisateur connecté (sauf super_admin qui voit tout).
     *
     * Cherche magasin_id dans : route param, query string, request body.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        // Le super admin n'a pas de restriction
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // Récupère le magasin_id depuis route, query ou body
        $magasinId = $request->route('magasin_id')
            ?? $request->route('id') && $request->routeIs('magasins.*') ? $request->route('id') : null
            ?? $request->input('magasin_id');

        if ($magasinId && !$user->canAccessMagasin((int) $magasinId)) {
            abort(403, 'Vous n\'avez pas accès à ce magasin.');
        }

        return $next($request);
    }
}
