<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FactureClient extends Model
{
    use SoftDeletes;

    protected $table = 'factures_clients';

    protected $fillable = [
        'agence_id', 'client_id', 'bon_livraison_id', 'user_id', 'mode_reglement_id',
        'numero', 'date_facture', 'date_echeance', 'statut',
        'total_ht', 'total_remise', 'total_tva', 'total_ttc',
        'montant_paye', 'montant_restant', 'remise_globale_pct', 'notes', 'validee_at',
    ];

    protected $casts = [
        'date_facture' => 'date',
        'date_echeance' => 'date',
        'total_ht' => 'decimal:2',
        'total_remise' => 'decimal:2',
        'total_tva' => 'decimal:2',
        'total_ttc' => 'decimal:2',
        'montant_paye' => 'decimal:2',
        'montant_restant' => 'decimal:2',
        'remise_globale_pct' => 'decimal:2',
        'validee_at' => 'datetime',
    ];

    public function agence(): BelongsTo { return $this->belongsTo(Agence::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function bonLivraison(): BelongsTo { return $this->belongsTo(BonLivraison::class, 'bon_livraison_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function modeReglement(): BelongsTo { return $this->belongsTo(ModeReglement::class); }

    public function lignes(): HasMany
    {
        return $this->hasMany(FactureClientLigne::class, 'facture_client_id');
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(ReglementClientAffectation::class, 'facture_client_id');
    }

    public function isEditable(): bool
    {
        return $this->statut === 'brouillon';
    }

    public function isPayee(): bool
    {
        return $this->statut === 'payee';
    }

    public function estEnRetard(): bool
    {
        return $this->date_echeance
            && $this->date_echeance->isPast()
            && !in_array($this->statut, ['payee', 'annulee']);
    }
}
