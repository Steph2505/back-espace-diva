<?php

namespace App\Services;

use App\Models\Article;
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
     * Normalise les lignes reçues : [article_id => quantité], les doublons sont additionnés.
     * Accepte aussi l'ancien format à un seul article (article_id + quantite).
     */
    protected function normaliserLignes(array $data): array
    {
        $lignes = $data['lignes'] ?? [];

        if (!$lignes && isset($data['article_id'])) {
            $lignes = [['article_id' => $data['article_id'], 'quantite' => $data['quantite'] ?? 0]];
        }

        $resultat = [];
        foreach ($lignes as $ligne) {
            $articleId = (int) ($ligne['article_id'] ?? 0);
            $quantite  = (int) ($ligne['quantite'] ?? 0);
            if ($articleId > 0 && $quantite > 0) {
                $resultat[$articleId] = ($resultat[$articleId] ?? 0) + $quantite;
            }
        }

        if (!$resultat) {
            throw ValidationException::withMessages([
                'lignes' => 'Ajoutez au moins un article à transférer.',
            ]);
        }

        return $resultat;
    }

    /**
     * Initie un transfert (un ou plusieurs articles) : vérifie le stock source de CHAQUE article
     * puis le décrémente. Le transfert reste « en_attente » jusqu'à confirmation de réception.
     * Tout est refusé si un seul article manque de stock.
     */
    public function initier(array $data, int $userId): TransfertStock
    {
        $lignes   = $this->normaliserLignes($data);
        $sourceId = (int) $data['magasin_source_id'];
        $destId   = (int) $data['magasin_destination_id'];

        if ($sourceId === $destId) {
            throw ValidationException::withMessages([
                'magasin_destination_id' => 'Le magasin source et destination doivent être différents.',
            ]);
        }

        return DB::transaction(function () use ($data, $userId, $lignes, $sourceId, $destId) {
            // Vérification de toutes les lignes avant toute écriture
            $erreurs = [];
            $noms    = Article::whereIn('id', array_keys($lignes))->pluck('entitled', 'id');

            foreach ($lignes as $articleId => $quantite) {
                if (!$this->stockService->stockSuffisant($articleId, $sourceId, $quantite)) {
                    $dispo = (int) Stock::where('article_id', $articleId)->where('magasin_id', $sourceId)->value('qty_stock');
                    $erreurs[] = "Stock insuffisant pour « " . ($noms[$articleId] ?? "article #$articleId") . " » : {$quantite} demandé(s), {$dispo} disponible(s).";
                }
            }

            if ($erreurs) {
                throw ValidationException::withMessages(['lignes' => $erreurs]);
            }

            $transfert = TransfertStock::create([
                'numero'                 => $this->genererNumero(),
                'magasin_source_id'      => $sourceId,
                'magasin_destination_id' => $destId,
                'statut'                 => TransfertStock::STATUT_EN_ATTENTE,
                'user_id'                => $userId,
                'notes'                  => $data['notes'] ?? null,
            ]);

            foreach ($lignes as $articleId => $quantite) {
                $transfert->lignes()->create(['article_id' => $articleId, 'quantite' => $quantite]);

                // Sortie du stock source
                $this->stockService->decrementer(
                    $articleId, $sourceId, $quantite, $userId,
                    'transfert', $transfert->id
                );
            }

            return $transfert->load(['lignes.article', 'magasinSource', 'magasinDestination', 'user']);
        });
    }

    /**
     * Confirme la réception dans le magasin destination (toutes les lignes).
     */
    public function confirmer(TransfertStock $transfert, int $userId): TransfertStock
    {
        if ($transfert->statut !== TransfertStock::STATUT_EN_ATTENTE) {
            throw ValidationException::withMessages([
                'statut' => 'Ce transfert ne peut plus être confirmé.',
            ]);
        }

        return DB::transaction(function () use ($transfert, $userId) {
            foreach ($transfert->lignes as $ligne) {
                // Entrée dans le magasin destination
                $this->stockService->incrementer(
                    $ligne->article_id,
                    $transfert->magasin_destination_id,
                    $ligne->quantite,
                    $userId,
                    'transfert',
                    $transfert->id
                );
            }

            $transfert->update([
                'statut'       => TransfertStock::STATUT_CONFIRME,
                'confirmed_by' => $userId,
                'confirmed_at' => now(),
            ]);

            return $transfert->fresh();
        });
    }

    /**
     * Annule le transfert et restitue le stock source (toutes les lignes).
     */
    public function annuler(TransfertStock $transfert, int $userId): TransfertStock
    {
        if ($transfert->statut !== TransfertStock::STATUT_EN_ATTENTE) {
            throw ValidationException::withMessages([
                'statut' => 'Seuls les transferts en attente peuvent être annulés.',
            ]);
        }

        return DB::transaction(function () use ($transfert, $userId) {
            foreach ($transfert->lignes as $ligne) {
                // Retour du stock dans la source
                $this->stockService->incrementer(
                    $ligne->article_id,
                    $transfert->magasin_source_id,
                    $ligne->quantite,
                    $userId,
                    'retour_transfert',
                    $transfert->id
                );
            }

            $transfert->update(['statut' => TransfertStock::STATUT_ANNULE]);

            return $transfert->fresh();
        });
    }
}
