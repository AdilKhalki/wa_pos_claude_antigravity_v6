<?php

namespace App\Services;

use App\Events\BonLivraisonValide;
use App\Exceptions\DocumentNonModifiableException;
use App\Exceptions\StockInsuffisantException;
use App\Models\BonLivraison;
use App\Models\CommandeClient;
use App\Models\Stock;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BonLivraisonService
{
    public function __construct(
        private readonly DocumentNumerotationService $numerotation,
        private readonly StockService $stockService
    ) {}

    /**
     * Crée un BL depuis une commande client
     */
    public function creerDepuisCommande(CommandeClient $commande, array $data = []): BonLivraison
    {
        return DB::transaction(function () use ($commande, $data) {
            $numero = $this->numerotation->generer('bon_livraison');

            $bl = BonLivraison::create([
                'agence_id'          => $commande->agence_id,
                'client_id'          => $commande->client_id,
                'commande_client_id' => $commande->id,
                'depot_id'           => $data['depot_id'] ?? $commande->depot_id,
                'user_id'            => Auth::id(),
                'numero'             => $numero,
                'date_bl'            => $data['date_bl'] ?? now()->toDateString(),
                'statut'             => 'brouillon',
                'adresse_livraison'  => $data['adresse_livraison'] ?? $commande->adresse_livraison,
                'notes'              => $data['notes'] ?? null,
            ]);

            foreach ($commande->lignes as $ligne) {
                $qteRestante = (float) $ligne->quantite - (float) $ligne->quantite_livree;
                if ($qteRestante <= 0) {
                    continue;
                }

                $prixNetHt = (float) $ligne->prix_unitaire_ht
                    * (1 - (float) $ligne->remise_pct / 100)
                    * $qteRestante;

                $bl->lignes()->create([
                    'article_id'       => $ligne->article_id,
                    'commande_ligne_id' => $ligne->id,
                    'ordre'            => $ligne->ordre,
                    'designation'      => $ligne->designation,
                    'quantite'         => $qteRestante,
                    'prix_unitaire_ht' => $ligne->prix_unitaire_ht,
                    'remise_pct'       => $ligne->remise_pct,
                    'prix_net_ht'      => $prixNetHt,
                    'taux_tva'         => $ligne->taux_tva,
                    'montant_tva'      => $prixNetHt * (float) $ligne->taux_tva / 100,
                    'montant_ttc'      => $prixNetHt * (1 + (float) $ligne->taux_tva / 100),
                ]);
            }

            $this->recalculerTotaux($bl);

            return $bl->fresh('lignes');
        });
    }

    /**
     * Valide un BL et déclenche la sortie de stock
     */
    public function valider(BonLivraison $bl): BonLivraison
    {
        if ($bl->statut !== 'brouillon') {
            throw new DocumentNonModifiableException('Bon de Livraison', $bl->numero, $bl->statut);
        }

        $bl->loadMissing('lignes.article');

        // Vérifier le stock disponible avant de valider
        foreach ($bl->lignes as $ligne) {
            if (!$ligne->article || !$ligne->article->gestion_stock) {
                continue;
            }

            $stock = Stock::where('article_id', $ligne->article_id)
                ->where('depot_id', $bl->depot_id)
                ->first();

            $disponible = $stock ? (float) $stock->quantite : 0;
            if ($disponible < (float) $ligne->quantite) {
                throw new StockInsuffisantException(
                    $ligne->article->designation,
                    $disponible,
                    (float) $ligne->quantite,
                    $bl->depot->nom ?? ''
                );
            }
        }

        return DB::transaction(function () use ($bl) {
            $bl->update([
                'statut'    => 'valide',
                'valide_at' => now(),
                'valide_par' => Auth::id(),
            ]);

            // Mettre à jour les quantités livrées sur la commande
            if ($bl->commande_client_id) {
                foreach ($bl->lignes as $ligne) {
                    if ($ligne->commande_ligne_id) {
                        $ligne->commandeLigne?->increment('quantite_livree', $ligne->quantite);
                    }
                }
                $this->updateStatutCommande($bl->commandeClient);
            }

            // Déclencher l'événement → StockService::sortie()
            BonLivraisonValide::dispatch($bl);

            return $bl->fresh();
        });
    }

    /**
     * Annule un BL validé (restitue le stock si nécessaire)
     */
    public function annuler(BonLivraison $bl, string $motif = ''): BonLivraison
    {
        if (!in_array($bl->statut, ['brouillon', 'valide'])) {
            throw new DocumentNonModifiableException('Bon de Livraison', $bl->numero, $bl->statut);
        }

        return DB::transaction(function () use ($bl, $motif) {
            $wasValide = $bl->statut === 'valide';

            $bl->update(['statut' => 'annule']);

            if ($wasValide) {
                $bl->loadMissing('lignes.article');
                foreach ($bl->lignes as $ligne) {
                    if (!$ligne->article || !$ligne->article->gestion_stock) {
                        continue;
                    }
                    // Restituer le stock
                    $this->stockService->entree(
                        articleId: $ligne->article_id,
                        depotId: $bl->depot_id,
                        quantite: (float) $ligne->quantite,
                        coutUnitaire: (float) $ligne->cout_unitaire,
                        documentType: 'bon_livraison',
                        documentId: $bl->id,
                        documentNumero: $bl->numero,
                        motif: "Annulation BL {$bl->numero}" . ($motif ? " - {$motif}" : '')
                    );

                    // Décrémenter les quantités livrées sur la commande
                    if ($ligne->commande_ligne_id) {
                        $ligne->commandeLigne?->decrement('quantite_livree', $ligne->quantite);
                    }
                }

                if ($bl->commande_client_id) {
                    $this->updateStatutCommande($bl->commandeClient);
                }
            }

            return $bl->fresh();
        });
    }

    private function recalculerTotaux(BonLivraison $bl): void
    {
        $bl->loadMissing('lignes');
        $totalHt  = $bl->lignes->sum(fn ($l) => (float) $l->prix_net_ht);
        $totalTva = $bl->lignes->sum(fn ($l) => (float) $l->montant_tva);
        $bl->update([
            'total_ht'  => $totalHt,
            'total_tva' => $totalTva,
            'total_ttc' => $totalHt + $totalTva,
        ]);
    }

    private function updateStatutCommande(?CommandeClient $commande): void
    {
        if (!$commande) {
            return;
        }

        $commande->loadMissing('lignes');
        $totalQte = $commande->lignes->sum('quantite');
        $totalLivree = $commande->lignes->sum('quantite_livree');

        if ($totalLivree >= $totalQte) {
            $commande->update(['statut' => 'livree']);
        } elseif ($totalLivree > 0) {
            $commande->update(['statut' => 'partiellement_livree']);
        }
    }
}
