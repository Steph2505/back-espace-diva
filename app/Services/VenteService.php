<?php

namespace App\Services;

use App\Models\Vente;
use App\Models\LigneVente;
use App\Models\Paiement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VenteService
{
    public function __construct(protected StockService $stockService) {}

    /**
     * Génère un numéro de vente unique.
     */
    public function genererNumero(): string
    {
        $annee = date('Y');
        $dernier = Vente::whereYear('created_at', $annee)->count() + 1;
        return 'VTE-' . $annee . '-' . str_pad($dernier, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Crée une vente en brouillon avec ses lignes.
     */
    public function creer(array $data, int $userId): Vente
    {
        return DB::transaction(function () use ($data, $userId) {
            // Le stock du magasin doit couvrir CHAQUE ligne (sinon la vente ne pourrait jamais être validée)
            $erreurs = [];
            $noms    = \App\Models\Article::whereIn('id', collect($data['lignes'])->pluck('article_id'))->pluck('entitled', 'id');
            foreach ($data['lignes'] as $ligne) {
                if (!$this->stockService->stockSuffisant((int) $ligne['article_id'], (int) $data['magasin_id'], (int) $ligne['quantite'])) {
                    $dispo = (int) \App\Models\Stock::where('article_id', $ligne['article_id'])->where('magasin_id', $data['magasin_id'])->value('qty_stock');
                    $erreurs[] = "Stock insuffisant pour « " . ($noms[$ligne['article_id']] ?? "article #{$ligne['article_id']}") . " » : {$ligne['quantite']} demandé(s), {$dispo} disponible(s).";
                }
            }
            if ($erreurs) {
                throw ValidationException::withMessages(['lignes' => $erreurs]);
            }

            $montantHt    = 0;
            $remiseGlobale = $data['remise'] ?? 0;

            $vente = Vente::create([
                'numero'       => $this->genererNumero(),
                'client_id'    => $data['client_id'] ?? null,
                'magasin_id'   => $data['magasin_id'],
                'user_id'      => $userId,
                'statut'       => 'brouillon',
                'remise'       => $remiseGlobale,
                'date_vente'   => now()->toDateString(),
                'notes'        => $data['notes'] ?? null,
                'montant_ht'   => 0,
                'montant_total'=> 0,
                'montant_paye' => 0,
            ]);

            foreach ($data['lignes'] as $ligne) {
                $prixUnitaire = $ligne['prix_unitaire'];
                $remiseLigne  = $ligne['remise'] ?? 0;
                $totalLigne   = $ligne['quantite'] * $prixUnitaire * (1 - $remiseLigne / 100);

                LigneVente::create([
                    'vente_id'      => $vente->id,
                    'article_id'    => $ligne['article_id'],
                    'quantite'      => $ligne['quantite'],
                    'prix_unitaire' => $prixUnitaire,
                    'remise'        => $remiseLigne,
                    'total_ligne'   => round($totalLigne, 2),
                ]);

                $montantHt += $totalLigne;
            }

            $montantTotal = $montantHt * (1 - $remiseGlobale / 100);

            $vente->update([
                'montant_ht'    => round($montantHt, 2),
                'montant_total' => round($montantTotal, 2),
            ]);

            return $vente->load(['lignes.article', 'client', 'magasin']);
        });
    }

    /**
     * Valide une vente : vérifie le stock et décrémente.
     */
    public function valider(Vente $vente, int $userId): Vente
    {
        if ($vente->statut !== 'brouillon') {
            throw ValidationException::withMessages([
                'statut' => 'Seules les ventes en brouillon peuvent être validées.',
            ]);
        }

        return DB::transaction(function () use ($vente, $userId) {
            foreach ($vente->lignes as $ligne) {
                if (!$this->stockService->stockSuffisant($ligne->article_id, $vente->magasin_id, $ligne->quantite)) {
                    throw ValidationException::withMessages([
                        'stock' => "Stock insuffisant pour l'article : {$ligne->article->entitled}",
                    ]);
                }
            }

            foreach ($vente->lignes as $ligne) {
                $this->stockService->decrementer(
                    $ligne->article_id,
                    $vente->magasin_id,
                    $ligne->quantite,
                    $userId,
                    'vente',
                    $vente->id
                );
            }

            $vente->update(['statut' => 'validée']);
            return $vente->fresh();
        });
    }

    /**
     * Annule une vente : remet le stock si elle était validée.
     */
    public function annuler(Vente $vente, int $userId): Vente
    {
        return DB::transaction(function () use ($vente, $userId) {
            if ($vente->statut === 'validée') {
                foreach ($vente->lignes as $ligne) {
                    $this->stockService->incrementer(
                        $ligne->article_id,
                        $vente->magasin_id,
                        $ligne->quantite,
                        $userId,
                        'retour',
                        $vente->id
                    );
                }
            }

            $vente->update(['statut' => 'annulée']);
            return $vente->fresh();
        });
    }

    /**
     * Enregistre un paiement sur une vente.
     */
    public function enregistrerPaiement(Vente $vente, array $data, int $userId): Paiement
    {
        $paiement = Paiement::create([
            'vente_id'       => $vente->id,
            'montant'        => $data['montant'],
            'mode_paiement'  => $data['mode_paiement'],
            'reference'      => $data['reference'] ?? null,
            'date_paiement'  => $data['date_paiement'] ?? now()->toDateString(),
            'user_id'        => $userId,
        ]);

        $totalPaye = $vente->paiements()->sum('montant');
        $vente->update(['montant_paye' => $totalPaye]);

        return $paiement;
    }
}
