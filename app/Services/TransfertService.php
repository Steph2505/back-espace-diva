<?php

namespace App\Services;

use App\Models\TransfertStock;
use App\Models\Stock;
use App\Models\MouvementStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransfertService
{
    public function __construct(protected StockService $stockService) {}

    /**
     * Génère un numéro unique de transfert.
     */
    public function genererNumero(): string
    {
        $annee  = date('Y');
        $nb     = TransfertStock::whereYear('created_at', $annee)->count() + 1;
        return 'TRF-' . $annee . '-' . str_pad($nb, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Initie un transfert : vérifie le stock source et le décrémente.
     * Le transfert reste en statut "en_attente" jusqu'à confirmation.
     */
    public function initier(array $data, int $userId): TransfertStock
    {
        return DB::transaction(function () use ($data, $userId) {
            $articleId   = $data['article_id'];
            $sourceId    = $data['magasin_source_id'];
            $destId      = $data['magasin_destination_id'];
            $quantite    = (int) $data['quantite'];

            if ($sourceId === $destId) {
                throw ValidationException::withMessages([
                    'magasin_destination_id' => 'Le magasin source et destination doivent être différents.',
                ]);
            }

            if (!$this->stockService->stockSuffisant($articleId, $sourceId, $quantite)) {
                throw ValidationException::withMessages([
                    'quantite' => 'Stock insuffisant dans le magasin source.',
                ]);
            }

            $transfert = TransfertStock::create([
                'numero'                 => $this->genererNumero(),
                'article_id'             => $articleId,
                'magasin_source_id'      => $sourceId,
                'magasin_destination_id' => $destId,
                'quantite'               => $quantite,
                'statut'                 => TransfertStock::STATUT_EN_ATTENTE,
                'user_id'                => $userId,
                'notes'                  => $data['notes'] ?? null,
            ]);

            // Sortie du stock source
            $this->stockService->decrementer(
                $articleId, $sourceId, $quantite, $userId,
                'transfert', $transfert->id
            );

            return $transfert->load(['article', 'magasinSource', 'magasinDestination', 'user']);
        });
    }

    /**
     * Confirme la réception dans le magasin destination.
     */
    public function confirmer(TransfertStock $transfert, int $userId): TransfertStock
    {
        if ($transfert->statut !== TransfertStock::STATUT_EN_ATTENTE) {
            throw ValidationException::withMessages([
                'statut' => 'Ce transfert ne peut plus être confirmé.',
            ]);
        }

        return DB::transaction(function () use ($transfert, $userId) {
            // Entrée dans le magasin destination
            $this->stockService->incrementer(
                $transfert->article_id,
                $transfert->magasin_destination_id,
                $transfert->quantite,
                $userId,
                'transfert',
                $transfert->id
            );

            $transfert->update([
                'statut'       => TransfertStock::STATUT_CONFIRME,
                'confirmed_by' => $userId,
                'confirmed_at' => now(),
            ]);

            return $transfert->fresh();
        });
    }

    /**
     * Annule le transfert et restitue le stock source.
     */
    public function annuler(TransfertStock $transfert, int $userId): TransfertStock
    {
        if ($transfert->statut !== TransfertStock::STATUT_EN_ATTENTE) {
            throw ValidationException::withMessages([
                'statut' => 'Seuls les transferts en attente peuvent être annulés.',
            ]);
        }

        return DB::transaction(function () use ($transfert, $userId) {
            // Retour du stock dans la source
            $this->stockService->incrementer(
                $transfert->article_id,
                $transfert->magasin_source_id,
                $transfert->quantite,
                $userId,
                'retour_transfert',
                $transfert->id
            );

            $transfert->update(['statut' => TransfertStock::STATUT_ANNULE]);

            return $transfert->fresh();
        });
    }
}
