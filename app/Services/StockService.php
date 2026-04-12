<?php

namespace App\Services;

use App\Models\Stock;
use App\Models\MouvementStock;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Récupère ou crée l'entrée stock pour un article/magasin.
     */
    public function getOrCreateStock(int $articleId, int $magasinId): Stock
    {
        return Stock::firstOrCreate(
            ['article_id' => $articleId, 'magasin_id' => $magasinId],
            ['qty_stock' => 0, 'qty_min' => 5, 'qty_max' => 500]
        );
    }

    /**
     * Vérifie si le stock est suffisant pour une vente.
     */
    public function stockSuffisant(int $articleId, int $magasinId, int $quantite): bool
    {
        $stock = $this->getOrCreateStock($articleId, $magasinId);
        return $stock->qty_stock >= $quantite;
    }

    /**
     * Décrémente le stock lors d'une vente.
     */
    public function decrementer(int $articleId, int $magasinId, int $quantite, int $userId, string $refType = null, int $refId = null): Stock
    {
        return DB::transaction(function () use ($articleId, $magasinId, $quantite, $userId, $refType, $refId) {
            $stock = $this->getOrCreateStock($articleId, $magasinId);
            $qtyAvant = $stock->qty_stock;
            $stock->decrement('qty_stock', $quantite);

            MouvementStock::create([
                'article_id'     => $articleId,
                'magasin_id'     => $magasinId,
                'type'           => 'sortie',
                'quantite'       => $quantite,
                'qty_avant'      => $qtyAvant,
                'qty_apres'      => $stock->qty_stock,
                'reference_type' => $refType,
                'reference_id'   => $refId,
                'user_id'        => $userId,
            ]);

            return $stock->fresh();
        });
    }

    /**
     * Incrémente le stock lors d'un approvisionnement.
     */
    public function incrementer(int $articleId, int $magasinId, int $quantite, int $userId, string $refType = null, int $refId = null): Stock
    {
        return DB::transaction(function () use ($articleId, $magasinId, $quantite, $userId, $refType, $refId) {
            $stock = $this->getOrCreateStock($articleId, $magasinId);
            $qtyAvant = $stock->qty_stock;
            $stock->increment('qty_stock', $quantite);

            MouvementStock::create([
                'article_id'     => $articleId,
                'magasin_id'     => $magasinId,
                'type'           => 'entree',
                'quantite'       => $quantite,
                'qty_avant'      => $qtyAvant,
                'qty_apres'      => $stock->qty_stock,
                'reference_type' => $refType,
                'reference_id'   => $refId,
                'user_id'        => $userId,
            ]);

            return $stock->fresh();
        });
    }

    /**
     * Ajustement manuel du stock.
     */
    public function ajuster(int $articleId, int $magasinId, int $nouvelleQty, int $userId, string $notes = null): Stock
    {
        return DB::transaction(function () use ($articleId, $magasinId, $nouvelleQty, $userId, $notes) {
            $stock = $this->getOrCreateStock($articleId, $magasinId);
            $qtyAvant = $stock->qty_stock;
            $stock->update(['qty_stock' => $nouvelleQty]);

            MouvementStock::create([
                'article_id'     => $articleId,
                'magasin_id'     => $magasinId,
                'type'           => 'ajustement',
                'quantite'       => abs($nouvelleQty - $qtyAvant),
                'qty_avant'      => $qtyAvant,
                'qty_apres'      => $nouvelleQty,
                'reference_type' => 'ajustement_manuel',
                'user_id'        => $userId,
                'notes'          => $notes,
            ]);

            return $stock->fresh();
        });
    }

    /**
     * Articles dont le stock est sous le seuil minimal (filtre par magasin unique).
     */
    public function getAlertes(int $magasinId = null)
    {
        $query = Stock::with(['article.categories', 'magasin'])
            ->whereRaw('qty_stock <= qty_min');

        if ($magasinId) {
            $query->where('magasin_id', $magasinId);
        }

        return $query->get();
    }

    /**
     * Articles en alerte pour une liste de magasins (accès multi-magasins).
     */
    public function getAlertesPourMagasins(array $magasinIds = [])
    {
        $query = Stock::with(['article.categories', 'magasin'])
            ->whereRaw('qty_stock <= qty_min');

        if (!empty($magasinIds)) {
            $query->whereIn('magasin_id', $magasinIds);
        }

        return $query->get();
    }
}
