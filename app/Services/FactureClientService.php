<?php

namespace App\Services;

use App\Exceptions\DocumentNonModifiableException;
use App\Models\BonLivraison;
use App\Models\FactureClient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FactureClientService
{
    public function __construct(
        private readonly DocumentNumerotationService $numerotation
    ) {}

    /**
     * Crée une facture à partir d'un bon de livraison
     */
    public function creerDepuisBL(BonLivraison $bl, array $data = []): FactureClient
    {
        if ($bl->statut !== 'valide') {
            throw new \RuntimeException("Le BL {$bl->numero} doit être validé avant de facturer.");
        }
        if ($bl->factureClient) {
            throw new \RuntimeException("Le BL {$bl->numero} a déjà été facturé ({$bl->factureClient->numero}).");
        }

        return DB::transaction(function () use ($bl, $data) {
            $numero = $this->numerotation->generer('facture_client');

            $modeReglementId = $data['mode_reglement_id']
                ?? $bl->client->mode_reglement_id;

            $delai = $bl->client->delai_reglement ?? 30;
            $dateEcheance = now()->addDays($delai)->toDateString();

            $facture = FactureClient::create([
                'agence_id'         => $bl->agence_id,
                'client_id'         => $bl->client_id,
                'bon_livraison_id'  => $bl->id,
                'user_id'           => Auth::id(),
                'mode_reglement_id' => $modeReglementId,
                'numero'            => $numero,
                'date_facture'      => $data['date_facture'] ?? now()->toDateString(),
                'date_echeance'     => $data['date_echeance'] ?? $dateEcheance,
                'statut'            => 'brouillon',
                'total_ht'          => $bl->total_ht,
                'total_remise'      => 0,
                'total_tva'         => $bl->total_tva,
                'total_ttc'         => $bl->total_ttc,
                'montant_paye'      => 0,
                'montant_restant'   => $bl->total_ttc,
                'notes'             => $data['notes'] ?? null,
            ]);

            foreach ($bl->lignes as $ligne) {
                $facture->lignes()->create([
                    'article_id'       => $ligne->article_id,
                    'ordre'            => $ligne->ordre,
                    'designation'      => $ligne->designation,
                    'quantite'         => $ligne->quantite,
                    'prix_unitaire_ht' => $ligne->prix_unitaire_ht,
                    'remise_pct'       => $ligne->remise_pct,
                    'montant_remise'   => 0,
                    'prix_net_ht'      => $ligne->prix_net_ht,
                    'taux_tva'         => $ligne->taux_tva,
                    'montant_tva'      => $ligne->montant_tva,
                    'montant_ttc'      => $ligne->montant_ttc,
                ]);
            }

            $bl->update(['statut' => 'facture']);

            return $facture->fresh('lignes');
        });
    }

    /**
     * Valide une facture (la rend officielle)
     */
    public function valider(FactureClient $facture): FactureClient
    {
        if ($facture->statut !== 'brouillon') {
            throw new DocumentNonModifiableException('Facture Client', $facture->numero, $facture->statut);
        }

        $facture->update([
            'statut'     => 'validee',
            'validee_at' => now(),
        ]);

        return $facture->fresh();
    }

    /**
     * Annule une facture (uniquement si brouillon ou validée sans paiements)
     */
    public function annuler(FactureClient $facture): FactureClient
    {
        if (!in_array($facture->statut, ['brouillon', 'validee'])) {
            throw new DocumentNonModifiableException('Facture Client', $facture->numero, $facture->statut);
        }

        if ($facture->montant_paye > 0) {
            throw new \RuntimeException("Impossible d'annuler : des paiements ont déjà été enregistrés.");
        }

        return DB::transaction(function () use ($facture) {
            $facture->update(['statut' => 'annulee']);

            // Remettre le BL en état "validé" si la facture venait d'un BL
            if ($facture->bon_livraison_id) {
                $facture->bonLivraison?->update(['statut' => 'valide']);
            }

            return $facture->fresh();
        });
    }

    /**
     * Recalcule les totaux à partir des lignes
     */
    public function recalculerTotaux(FactureClient $facture): void
    {
        $facture->loadMissing('lignes');

        $totalHt     = $facture->lignes->sum(fn ($l) => (float) $l->prix_net_ht);
        $totalRemise = $facture->lignes->sum(fn ($l) => (float) $l->montant_remise);
        $totalTva    = $facture->lignes->sum(fn ($l) => (float) $l->montant_tva);
        $totalTtc    = $totalHt + $totalTva;

        $facture->update([
            'total_ht'       => $totalHt,
            'total_remise'   => $totalRemise,
            'total_tva'      => $totalTva,
            'total_ttc'      => $totalTtc,
            'montant_restant' => $totalTtc - (float) $facture->montant_paye,
        ]);
    }
}
