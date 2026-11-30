<?php

namespace App\Http\Controllers;

use App\Repositories\ClientRepository;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function __construct(protected ClientRepository $clientRepository) {}

    public function index(Request $request)
    {
        $user       = auth()->user();
        $magasinIds = $user->isSuperAdmin() ? null : $user->getMagasinsIds()->toArray();
        $clients    = $this->clientRepository->pagination($request->search, 15, $magasinIds);

        return view('clients.index', compact('clients'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'taux_ristourne' => str_replace(',', '.', $request->taux_ristourne),
        ]);

        $request->validate([
            'nom'            => 'required|string|max:100',
            'telephone'      => 'nullable|string|max:20',
            'email'          => 'nullable|email',
            'type_client'    => 'required|in:detail,gros',
            'taux_ristourne' => 'nullable|numeric|min:0|max:100',
        ]);

        $this->clientRepository->created($request->all());

        return back()->with('success', 'Client enregistré avec succès.');
    }

    public function show(int $id)
    {
        $client = $this->clientRepository->getById($id);

        $this->authorizeClientAccess($client);

        return view('clients.show', compact('client'));
    }

    public function print(int $id)
    {
        $client = $this->clientRepository->getById($id);

        $this->authorizeClientAccess($client);

        $client->load([
            'ventes' => fn($q) => $q->with(['lignes.article', 'magasin', 'paiements'])->latest(),
        ]);

        return view('clients.print', compact('client'));
    }

    public function update(Request $request, int $id)
    {
        $request->validate([
            'nom'            => 'required|string|max:100',
            'telephone'      => 'nullable|string|max:20',
            'email'          => 'nullable|email',
            'type_client'    => 'required|in:detail,gros',
            'taux_ristourne' => 'nullable|numeric|min:0|max:100',
        ]);

        $client = $this->clientRepository->getById($id);
        $this->authorizeClientAccess($client);

        $this->clientRepository->updated($id, $request->all());

        return back()->with('success', 'Client mis à jour.');
    }

    public function destroy(Request $request, int $id)
    {
        $client = $this->clientRepository->getById($id);
        abort_unless($client, 404);
        $this->authorizeClientAccess($client);

        if ($blocker = $client->deleteBlocker()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $blocker], 422);
            }
            return redirect()->route('clients.index')->withErrors(['client' => 'Suppression impossible : ' . lcfirst($blocker)]);
        }

        $this->clientRepository->destroy($id);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Client supprimé.']);
        }
        return redirect()->route('clients.index')->with('success', 'Client supprimé.');
    }

    public function ajaxSearch(Request $request)
    {
        $user       = auth()->user();
        $magasinIds = $user->isSuperAdmin() ? null : $user->getMagasinsIds()->toArray();

        return response()->json(
            $this->clientRepository->search($request->get('search', ''), $magasinIds)
        );
    }

    public function ajaxIndex(Request $request)
    {
        $user       = auth()->user();
        $magasinIds = $user->isSuperAdmin() ? null : $user->getMagasinsIds()->toArray();

        $clients = $this->clientRepository->pagination(
            $request->search,
            $request->per_page ?: 15,
            $magasinIds
        );

        return response()->json([
            'data' => $clients->getCollection()->map(fn($c) => [
                'id'             => $c->id,
                'nom'            => $c->nom,
                'prenom'         => $c->prenom,
                'telephone'      => $c->telephone,
                'email'          => $c->email,
                'adresse'        => $c->adresse,
                'type_client'    => $c->type_client,
                'taux_ristourne' => (float) $c->taux_ristourne,
                'total_achats'   => (float) $c->total_achats,
                'solde'          => (float) $c->solde,
                'ristourne'      => round((float) $c->total_achats * (float) $c->taux_ristourne / 100, 2),
                'delete_blocker' => $c->deleteBlocker(),
            ]),
            'meta' => [
                'current_page' => $clients->currentPage(),
                'last_page'    => $clients->lastPage(),
                'per_page'     => $clients->perPage(),
                'total'        => $clients->total(),
            ],
        ]);
    }

    private function authorizeClientAccess($client): void
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $client->magasin_id && !$user->canAccessMagasin($client->magasin_id)) {
            abort(403, 'Accès refusé à ce client.');
        }
    }
}
