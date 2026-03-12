<?php

namespace App\Listeners;

use App\Events\BonReceptionValide;
use App\Services\StockService;

class UpdateStockOnBRValidated
{
    public function __construct(private readonly StockService $stockService) {}

    public function handle(BonReceptionValide $event): void
    {
        $br = $event->bonReception;
        $br->loadMissing('lignes.article');

        foreach ($br->lignes as $ligne) {
            if (!$ligne->article || !$ligne->article->gestion_stock) {
                continue;
            }

            $this->stockService->entree(
                articleId: $ligne->article_id,
                depotId: $br->depot_id,
                quantite: (float) $ligne->quantite,
                coutUnitaire: (float) $ligne->prix_net_ht,
                documentType: 'bon_reception',
                documentId: $br->id,
                documentNumero: $br->numero,
                motif: "BR {$br->numero} - {$ligne->designation}"
            );
        }
    }
}
