<?php

namespace App\Http\Controllers;

use App\Repositories\FournisseurRepository;
use App\Models\Fournisseur;
use Illuminate\Http\Request;

class FournisseurController extends Controller
{
    public function __construct(protected FournisseurRepository $fournisseurRepository) {}

    public function index(Request $request)
    {
        return view('fournisseurs.index');
    }

    public function ajaxIndex(Request $request)
    {
        $fournisseurs = $this->fournisseurRepository->pagination($request->search, $request->per_page ?: 15);

        return response()->json([
            'data' => $fournisseurs->getCollection()->map(fn($f) => [
                'id'         => $f->id,
                'nom'        => $f->nom,
                'contact'    => $f->contact,
                'telephone'  => $f->telephone,
                'email'      => $f->email,
                'entreprise' => $f->entreprise,
                'adresse'    => $f->adresse,
                'delete_blocker' => $f->deleteBlocker(),
            ]),
            'meta' => [
                'current_page' => $fournisseurs->currentPage(),
                'last_page'    => $fournisseurs->lastPage(),
                'per_page'     => $fournisseurs->perPage(),
                'total'        => $fournisseurs->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nom'       => 'required|string|max:150',
            'telephone' => 'nullable|string|max:20',
            'email'     => 'nullable|email',
        ]);

        $this->fournisseurRepository->created($request->all());
        return back()->with('success', 'Fournisseur enregistré avec succès.');
    }

    public function update(Request $request, int $id)
    {
        $request->validate([
            'nom'       => 'required|string|max:150',
            'telephone' => 'nullable|string|max:20',
            'email'     => 'nullable|email',
        ]);

        $this->fournisseurRepository->updated($id, $request->all());
        return back()->with('success', 'Fournisseur mis à jour.');
    }

    public function destroy(Request $request, int $id)
    {
        $fournisseur = Fournisseur::find($id);

        if (!$fournisseur) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Fournisseur introuvable.'], 404)
                : redirect()->route('fournisseurs.index')->withErrors(['fournisseur' => 'Fournisseur introuvable.']);
        }

        if ($blocker = $fournisseur->deleteBlocker()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $blocker], 422);
            }
            return redirect()->route('fournisseurs.index')->withErrors(['fournisseur' => 'Suppression impossible : ' . lcfirst($blocker)]);
        }

        $fournisseur->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Fournisseur supprimé.']);
        }
        return redirect()->route('fournisseurs.index')->with('success', 'Fournisseur supprimé.');
    }
}
