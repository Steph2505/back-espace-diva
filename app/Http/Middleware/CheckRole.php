<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Vérifie que l'utilisateur possède l'un des rôles autorisés.
     * Usage : middleware('role:super_admin,admin')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !$user->profils) {
            abort(403, 'Accès refusé.');
        }

        if (!in_array($user->profils->code, $roles)) {
            abort(403, 'Vous n\'avez pas les droits nécessaires pour cette action.');
        }

        return $next($request);
    }
}
