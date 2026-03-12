<?php

namespace App\Listeners;

use App\Events\BonLivraisonValide;
use App\Services\StockService;

class UpdateStockOnBLValidated
{
    public function __construct(private readonly StockService $stockService) {}

    public function handle(BonLivraisonValide $event): void
    {
        $bl = $event->bonLivraison;
        $bl->loadMissing('lignes.article');

        foreach ($bl->lignes as $ligne) {
            if (!$ligne->article || !$ligne->article->gestion_stock) {
                continue;
            }

            $mouvement = $this->stockService->sortie(
                articleId: $ligne->article_id,
                depotId: $bl->depot_id,
                quantite: (float) $ligne->quantite,
                documentType: 'bon_livraison',
                documentId: $bl->id,
                documentNumero: $bl->numero,
                motif: "BL {$bl->numero} - {$ligne->designation}"
            );

            // Enregistrer le coût de sortie sur la ligne
            $ligne->update(['cout_unitaire' => $mouvement->cout_unitaire]);
        }
    }
}
