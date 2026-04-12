<?php

namespace App\Http\Controllers;

use App\Repositories\FournisseurRepository;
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

    public function destroy(int $id)
    {
        $this->fournisseurRepository->destroy($id);
        return redirect()->route('fournisseurs.index')->with('success', 'Fournisseur supprimé.');
    }
}
