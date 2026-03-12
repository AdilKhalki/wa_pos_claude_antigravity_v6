<?php

namespace App\Services;

use App\Exceptions\StockInsuffisantException;
use App\Models\Article;
use App\Models\Depot;
use App\Models\Stock;
use App\Models\StockMouvement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Entrée de stock avec recalcul CMUP
     */
    public function entree(
        int $articleId,
        int $depotId,
        float $quantite,
        float $coutUnitaire = 0,
        string $documentType = null,
        int $documentId = null,
        string $documentNumero = null,
        string $motif = null
    ): StockMouvement {
        return DB::transaction(function () use (
            $articleId, $depotId, $quantite, $coutUnitaire,
            $documentType, $documentId, $documentNumero, $motif
        ) {
            $stock = Stock::where('article_id', $articleId)
                ->where('depot_id', $depotId)
                ->lockForUpdate()
                ->first();

            $stockAvant = $stock ? (float) $stock->quantite : 0;
            $coutAvant  = $stock ? (float) $stock->cout_moyen : 0;

            // Calcul CMUP
            $nouveauCout = $this->calculerCmup($stockAvant, $coutAvant, $quantite, $coutUnitaire);
            $stockApres  = $stockAvant + $quantite;

            if ($stock) {
                $stock->update([
                    'quantite'   => $stockApres,
                    'cout_moyen' => $nouveauCout,
                ]);
            } else {
                $stock = Stock::create([
                    'article_id' => $articleId,
                    'depot_id'   => $depotId,
                    'quantite'   => $stockApres,
                    'cout_moyen' => $nouveauCout,
                ]);
            }

            // Mettre à jour le CMUP sur l'article
            Article::where('id', $articleId)->update(['cout_moyen' => $nouveauCout]);

            return StockMouvement::create([
                'article_id'     => $articleId,
                'depot_id'       => $depotId,
                'user_id'        => Auth::id(),
                'type'           => 'entree',
                'document_type'  => $documentType,
                'document_id'    => $documentId,
                'document_numero' => $documentNumero,
                'quantite'       => $quantite,
                'cout_unitaire'  => $coutUnitaire,
                'cout_total'     => $quantite * $coutUnitaire,
                'stock_avant'    => $stockAvant,
                'stock_apres'    => $stockApres,
                'motif'          => $motif,
                'date_mouvement' => now(),
            ]);
        });
    }

    /**
     * Sortie de stock avec vérification disponibilité
     */
    public function sortie(
        int $articleId,
        int $depotId,
        float $quantite,
        string $documentType = null,
        int $documentId = null,
        string $documentNumero = null,
        string $motif = null
    ): StockMouvement {
        return DB::transaction(function () use (
            $articleId, $depotId, $quantite,
            $documentType, $documentId, $documentNumero, $motif
        ) {
            $stock = Stock::where('article_id', $articleId)
                ->where('depot_id', $depotId)
                ->lockForUpdate()
                ->first();

            $article = Article::find($articleId);
            $depot   = Depot::find($depotId);

            $stockAvant = $stock ? (float) $stock->quantite : 0;

            if ($article && $article->gestion_stock && $stockAvant < $quantite) {
                throw new StockInsuffisantException(
                    $article->designation,
                    $stockAvant,
                    $quantite,
                    $depot?->nom ?? ''
                );
            }

            $coutUnitaire = $stock ? (float) $stock->cout_moyen : 0;
            $stockApres   = max(0, $stockAvant - $quantite);

            if ($stock) {
                $stock->update(['quantite' => $stockApres]);
            } else {
                $stock = Stock::create([
                    'article_id' => $articleId,
                    'depot_id'   => $depotId,
                    'quantite'   => $stockApres,
                    'cout_moyen' => 0,
                ]);
            }

            return StockMouvement::create([
                'article_id'     => $articleId,
                'depot_id'       => $depotId,
                'user_id'        => Auth::id(),
                'type'           => 'sortie',
                'document_type'  => $documentType,
                'document_id'    => $documentId,
                'document_numero' => $documentNumero,
                'quantite'       => $quantite,
                'cout_unitaire'  => $coutUnitaire,
                'cout_total'     => $quantite * $coutUnitaire,
                'stock_avant'    => $stockAvant,
                'stock_apres'    => $stockApres,
                'motif'          => $motif,
                'date_mouvement' => now(),
            ]);
        });
    }

    /**
     * Transfert entre dépôts
     */
    public function transfert(
        int $articleId,
        int $depotSourceId,
        int $depotDestinationId,
        float $quantite,
        string $motif = null
    ): array {
        return DB::transaction(function () use (
            $articleId, $depotSourceId, $depotDestinationId, $quantite, $motif
        ) {
            $stockSource = Stock::where('article_id', $articleId)
                ->where('depot_id', $depotSourceId)
                ->lockForUpdate()
                ->first();

            $article = Article::find($articleId);
            $depot   = Depot::find($depotSourceId);

            $stockSourceAvant = $stockSource ? (float) $stockSource->quantite : 0;

            if ($article && $article->gestion_stock && $stockSourceAvant < $quantite) {
                throw new StockInsuffisantException(
                    $article->designation,
                    $stockSourceAvant,
                    $quantite,
                    $depot?->nom ?? ''
                );
            }

            $coutUnitaire = $stockSource ? (float) $stockSource->cout_moyen : 0;

            // Sortie du dépôt source
            $stockSource?->update(['quantite' => max(0, $stockSourceAvant - $quantite)]);
            if (!$stockSource) {
                Stock::create(['article_id' => $articleId, 'depot_id' => $depotSourceId, 'quantite' => 0, 'cout_moyen' => 0]);
            }

            // Entrée dans le dépôt destination
            $stockDest = Stock::where('article_id', $articleId)
                ->where('depot_id', $depotDestinationId)
                ->lockForUpdate()
                ->first();

            $stockDestAvant = $stockDest ? (float) $stockDest->quantite : 0;
            $nouveauCmup    = $this->calculerCmup($stockDestAvant, $stockDest?->cout_moyen ?? 0, $quantite, $coutUnitaire);

            if ($stockDest) {
                $stockDest->update(['quantite' => $stockDestAvant + $quantite, 'cout_moyen' => $nouveauCmup]);
            } else {
                Stock::create(['article_id' => $articleId, 'depot_id' => $depotDestinationId, 'quantite' => $quantite, 'cout_moyen' => $coutUnitaire]);
            }

            $mouvement = StockMouvement::create([
                'article_id'           => $articleId,
                'depot_id'             => $depotSourceId,
                'depot_destination_id' => $depotDestinationId,
                'user_id'              => Auth::id(),
                'type'                 => 'transfert',
                'quantite'             => $quantite,
                'cout_unitaire'        => $coutUnitaire,
                'cout_total'           => $quantite * $coutUnitaire,
                'stock_avant'          => $stockSourceAvant,
                'stock_apres'          => max(0, $stockSourceAvant - $quantite),
                'motif'                => $motif,
                'date_mouvement'       => now(),
            ]);

            return ['mouvement' => $mouvement];
        });
    }

    /**
     * Ajustement d'inventaire
     */
    public function ajustement(
        int $articleId,
        int $depotId,
        float $nouvelleQuantite,
        float $coutUnitaire = 0,
        string $documentType = null,
        int $documentId = null,
        string $documentNumero = null,
        string $motif = 'Ajustement inventaire'
    ): StockMouvement {
        return DB::transaction(function () use (
            $articleId, $depotId, $nouvelleQuantite, $coutUnitaire,
            $documentType, $documentId, $documentNumero, $motif
        ) {
            $stock = Stock::where('article_id', $articleId)
                ->where('depot_id', $depotId)
                ->lockForUpdate()
                ->first();

            $stockAvant  = $stock ? (float) $stock->quantite : 0;
            $cout        = $coutUnitaire ?: ($stock ? (float) $stock->cout_moyen : 0);

            if ($stock) {
                $stock->update(['quantite' => $nouvelleQuantite, 'cout_moyen' => $cout]);
            } else {
                Stock::create(['article_id' => $articleId, 'depot_id' => $depotId, 'quantite' => $nouvelleQuantite, 'cout_moyen' => $cout]);
            }

            return StockMouvement::create([
                'article_id'     => $articleId,
                'depot_id'       => $depotId,
                'user_id'        => Auth::id(),
                'type'           => 'ajustement',
                'document_type'  => $documentType,
                'document_id'    => $documentId,
                'document_numero' => $documentNumero,
                'quantite'       => abs($nouvelleQuantite - $stockAvant),
                'cout_unitaire'  => $cout,
                'cout_total'     => abs($nouvelleQuantite - $stockAvant) * $cout,
                'stock_avant'    => $stockAvant,
                'stock_apres'    => $nouvelleQuantite,
                'motif'          => $motif,
                'date_mouvement' => now(),
            ]);
        });
    }

    private function calculerCmup(float $qteActuelle, float $coutActuel, float $qteEntree, float $coutEntree): float
    {
        $totalQte = $qteActuelle + $qteEntree;
        if ($totalQte <= 0) {
            return $coutEntree;
        }
        return (($qteActuelle * $coutActuel) + ($qteEntree * $coutEntree)) / $totalQte;
    }
}
