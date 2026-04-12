<?php

namespace App\Services;

use App\Models\Approvisionnement;
use App\Models\LigneApprovisionnement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApprovisionnementService
{
    public function __construct(protected StockService $stockService) {}

    /**
     * Génère un numéro d'approvisionnement unique.
     */
    public function genererNumero(): string
    {
        $annee   = date('Y');
        $dernier = Approvisionnement::whereYear('created_at', $annee)->count() + 1;
        return 'APP-' . $annee . '-' . str_pad($dernier, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Crée un approvisionnement en brouillon avec ses lignes.
     */
    public function creer(array $data, int $userId): Approvisionnement
    {
        return DB::transaction(function () use ($data, $userId) {
            $montantTotal = 0;

            $appro = Approvisionnement::create([
                'numero'          => $this->genererNumero(),
                'fournisseur_id'  => $data['fournisseur_id'] ?? null,
                'magasin_id'      => $data['magasin_id'],
                'user_id'         => $userId,
                'statut'          => 'brouillon',
                'montant_total'   => 0,
                'date_commande'   => $data['date_commande'] ?? now()->toDateString(),
                'notes'           => $data['notes'] ?? null,
            ]);

            foreach ($data['lignes'] as $ligne) {
                $totalLigne = $ligne['quantite'] * $ligne['prix_achat'];

                LigneApprovisionnement::create([
                    'approvisionnement_id' => $appro->id,
                    'article_id'           => $ligne['article_id'],
                    'quantite'             => $ligne['quantite'],
                    'prix_achat'           => $ligne['prix_achat'],
                    'total_ligne'          => round($totalLigne, 2),
                ]);

                $montantTotal += $totalLigne;
            }

            $appro->update(['montant_total' => round($montantTotal, 2)]);

            return $appro->load(['lignes.article', 'fournisseur', 'magasin']);
        });
    }

    /**
     * Réceptionne un approvisionnement : incrémente le stock.
     */
    public function recevoir(Approvisionnement $appro, int $userId): Approvisionnement
    {
        if ($appro->statut !== 'brouillon') {
            throw ValidationException::withMessages([
                'statut' => 'Seuls les approvisionnements en brouillon peuvent être réceptionnés.',
            ]);
        }

        return DB::transaction(function () use ($appro, $userId) {
            foreach ($appro->lignes as $ligne) {
                $this->stockService->incrementer(
                    $ligne->article_id,
                    $appro->magasin_id,
                    $ligne->quantite,
                    $userId,
                    'approvisionnement',
                    $appro->id
                );
            }

            $appro->update([
                'statut'         => 'reçu',
                'date_reception' => now()->toDateString(),
            ]);

            return $appro->fresh();
        });
    }
}
