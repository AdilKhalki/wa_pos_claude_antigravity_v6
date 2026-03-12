<?php

namespace App\Services;

use App\Models\AvoirClient;
use App\Models\Caisse;
use App\Models\Banque;
use App\Models\FactureClient;
use App\Models\ReglementClient;
use App\Models\ReglementClientAffectation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReglementClientService
{
    public function __construct(
        private readonly DocumentNumerotationService $numerotation
    ) {}

    /**
     * Crée un règlement et l'affecte optionnellement à des factures
     */
    public function creer(array $data, array $affectations = []): ReglementClient
    {
        return DB::transaction(function () use ($data, $affectations) {
            $numero = $this->numerotation->generer('reglement_client');

            $reglement = ReglementClient::create(array_merge($data, [
                'numero'              => $numero,
                'user_id'             => Auth::id(),
                'montant_affecte'     => 0,
                'montant_disponible'  => $data['montant'],
            ]));

            foreach ($affectations as $aff) {
                $this->affecter($reglement, $aff['facture_id'], $aff['montant']);
            }

            // Mouvement de trésorerie
            $this->enregistrerMouvementTresorerie($reglement);

            return $reglement->fresh('affectations');
        });
    }

    /**
     * Affecte un montant du règlement à une facture
     */
    public function affecter(ReglementClient $reglement, int $factureId, float $montant): void
    {
        DB::transaction(function () use ($reglement, $factureId, $montant) {
            if ($montant > (float) $reglement->montant_disponible) {
                throw new \RuntimeException("Montant supérieur au disponible sur le règlement.");
            }

            $facture = FactureClient::lockForUpdate()->find($factureId);
            if (!$facture || !in_array($facture->statut, ['validee', 'partiellement_payee'])) {
                throw new \RuntimeException("Facture non trouvée ou non payable.");
            }

            $montantAffecter = min($montant, (float) $facture->montant_restant);

            ReglementClientAffectation::create([
                'reglement_client_id' => $reglement->id,
                'facture_client_id'   => $factureId,
                'montant_affecte'     => $montantAffecter,
                'affecte_at'          => now(),
            ]);

            // Mettre à jour la facture
            $facture->increment('montant_paye', $montantAffecter);
            $facture->decrement('montant_restant', $montantAffecter);

            if ((float) $facture->fresh()->montant_restant <= 0) {
                $facture->update(['statut' => 'payee']);
            } else {
                $facture->update(['statut' => 'partiellement_payee']);
            }

            // Mettre à jour le règlement
            $reglement->increment('montant_affecte', $montantAffecter);
            $reglement->decrement('montant_disponible', $montantAffecter);
        });
    }

    private function enregistrerMouvementTresorerie(ReglementClient $reglement): void
    {
        if ($reglement->caisse_id) {
            $caisse = Caisse::lockForUpdate()->find($reglement->caisse_id);
            if ($caisse) {
                $soldeAvant = (float) $caisse->solde_actuel;
                $caisse->increment('solde_actuel', (float) $reglement->montant);
                \App\Models\MouvementCaisse::create([
                    'caisse_id'     => $caisse->id,
                    'user_id'       => Auth::id(),
                    'type'          => 'encaissement',
                    'libelle'       => "Règlement client {$reglement->numero}",
                    'montant'       => $reglement->montant,
                    'solde_avant'   => $soldeAvant,
                    'solde_apres'   => $soldeAvant + (float) $reglement->montant,
                    'document_type' => 'reglement_client',
                    'document_id'   => $reglement->id,
                    'date_mouvement' => $reglement->date_reglement,
                ]);
            }
        } elseif ($reglement->banque_id) {
            $banque = Banque::lockForUpdate()->find($reglement->banque_id);
            if ($banque) {
                $soldeAvant = (float) $banque->solde_actuel;
                $banque->increment('solde_actuel', (float) $reglement->montant);
                \App\Models\MouvementBanque::create([
                    'banque_id'     => $banque->id,
                    'user_id'       => Auth::id(),
                    'type'          => 'credit',
                    'libelle'       => "Règlement client {$reglement->numero}",
                    'montant'       => $reglement->montant,
                    'solde_avant'   => $soldeAvant,
                    'solde_apres'   => $soldeAvant + (float) $reglement->montant,
                    'document_type' => 'reglement_client',
                    'document_id'   => $reglement->id,
                    'date_operation' => $reglement->date_reglement,
                    'reference'     => $reglement->reference,
                ]);
            }
        }
    }
}
