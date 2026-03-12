<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FactureFournisseur extends Model
{
    use SoftDeletes;

    protected $table = 'factures_fournisseurs';

    protected $fillable = [
        'agence_id', 'fournisseur_id', 'bon_reception_id', 'user_id', 'mode_reglement_id',
        'numero', 'numero_fournisseur', 'date_facture', 'date_echeance', 'statut',
        'total_ht', 'total_tva', 'total_ttc', 'montant_paye', 'montant_restant', 'notes',
    ];

    protected $casts = [
        'date_facture' => 'date',
        'date_echeance' => 'date',
        'total_ht' => 'decimal:2',
        'total_tva' => 'decimal:2',
        'total_ttc' => 'decimal:2',
        'montant_paye' => 'decimal:2',
        'montant_restant' => 'decimal:2',
    ];

    public function agence(): BelongsTo { return $this->belongsTo(Agence::class); }
    public function fournisseur(): BelongsTo { return $this->belongsTo(Fournisseur::class); }
    public function bonReception(): BelongsTo { return $this->belongsTo(BonReception::class, 'bon_reception_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function modeReglement(): BelongsTo { return $this->belongsTo(ModeReglement::class); }
    public function lignes(): HasMany { return $this->hasMany(FactureFournisseurLigne::class, 'facture_fournisseur_id'); }
    public function affectations(): HasMany { return $this->hasMany(ReglementFournisseurAffectation::class, 'facture_fournisseur_id'); }
}
