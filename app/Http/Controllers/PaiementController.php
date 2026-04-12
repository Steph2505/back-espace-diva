<?php

namespace App\Http\Controllers;

use App\Repositories\VenteRepository;
use App\Services\VenteService;
use Illuminate\Http\Request;

class PaiementController extends Controller
{
    public function __construct(
        protected VenteRepository $venteRepository,
        protected VenteService $venteService
    ) {}

    public function store(Request $request, int $venteId)
    {
        $request->validate([
            'montant'       => 'required|numeric|min:0.01',
            'mode_paiement' => 'required|in:especes,mobile_money,carte,virement',
            'reference'     => 'nullable|string|max:100',
            'date_paiement' => 'nullable|date',
        ]);

        $vente = $this->venteRepository->getById($venteId);

        $this->venteService->enregistrerPaiement($vente, $request->all(), auth()->id());

        return back()->with('success', 'Paiement enregistré avec succès.');
    }
}
