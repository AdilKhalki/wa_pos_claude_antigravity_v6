<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReglementFournisseurAffectation extends Model
{
    protected $table = 'reglements_fournisseurs_affectations';

    protected $fillable = [
        'reglement_fournisseur_id', 'facture_fournisseur_id', 'montant_affecte', 'affecte_at',
    ];

    protected $casts = [
        'montant_affecte' => 'decimal:2',
        'affecte_at' => 'datetime',
    ];

    public function reglementFournisseur(): BelongsTo { return $this->belongsTo(ReglementFournisseur::class, 'reglement_fournisseur_id'); }
    public function factureFournisseur(): BelongsTo { return $this->belongsTo(FactureFournisseur::class, 'facture_fournisseur_id'); }
}
