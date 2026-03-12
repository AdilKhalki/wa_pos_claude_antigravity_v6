<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

class DocumentNumerotationService
{
    /**
     * Prefixes par type de document
     */
    private array $prefixes = [
        'devis'                 => 'DEV',
        'commande_client'       => 'CC',
        'bon_livraison'         => 'BL',
        'facture_client'        => 'FC',
        'avoir_client'          => 'AC',
        'commande_fournisseur'  => 'CF',
        'bon_reception'         => 'BR',
        'facture_fournisseur'   => 'FF',
        'avoir_fournisseur'     => 'AF',
        'reglement_client'      => 'RC',
        'reglement_fournisseur' => 'RF',
        'inventaire'            => 'INV',
    ];

    /**
     * Génère le prochain numéro de document de manière thread-safe.
     * Format : {PREFIX}{ANNEE}{SEQ_PADDED}
     * Ex: DEV202600001
     */
    public function generer(string $type, ?int $annee = null): string
    {
        $annee = $annee ?? now()->year;

        return DB::transaction(function () use ($type, $annee) {
            $sequence = DocumentSequence::where('type', $type)
                ->where('annee', $annee)
                ->lockForUpdate()
                ->first();

            if (!$sequence) {
                $prefix = $this->prefixes[$type] ?? strtoupper(substr($type, 0, 3));
                $sequence = DocumentSequence::create([
                    'type'           => $type,
                    'annee'          => $annee,
                    'prefix'         => $prefix,
                    'dernier_numero' => 0,
                    'nb_chiffres'    => 5,
                ]);
            }

            $sequence->increment('dernier_numero');
            $sequence->refresh();

            return $sequence->prefix
                . $annee
                . str_pad($sequence->dernier_numero, $sequence->nb_chiffres, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Configure le préfixe pour un type de document
     */
    public function setPrefix(string $type, string $prefix): void
    {
        $this->prefixes[$type] = $prefix;
    }
}
