<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class BonReception extends Model
{
    use SoftDeletes;

    protected $table = 'bons_reception';

    protected $fillable = [
        'agence_id', 'fournisseur_id', 'commande_fournisseur_id', 'depot_id', 'user_id',
        'numero', 'date_br', 'statut', 'total_ht', 'total_tva', 'total_ttc',
        'notes', 'valide_at', 'valide_par',
    ];

    protected $casts = [
        'date_br' => 'date',
        'total_ht' => 'decimal:2',
        'total_tva' => 'decimal:2',
        'total_ttc' => 'decimal:2',
        'valide_at' => 'datetime',
    ];

    public function agence(): BelongsTo { return $this->belongsTo(Agence::class); }
    public function fournisseur(): BelongsTo { return $this->belongsTo(Fournisseur::class); }
    public function commandeFournisseur(): BelongsTo { return $this->belongsTo(CommandeFournisseur::class, 'commande_fournisseur_id'); }
    public function depot(): BelongsTo { return $this->belongsTo(Depot::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function validePar(): BelongsTo { return $this->belongsTo(User::class, 'valide_par'); }
    public function lignes(): HasMany { return $this->hasMany(BonReceptionLigne::class, 'bon_reception_id'); }
    public function factureFournisseur(): HasOne { return $this->hasOne(FactureFournisseur::class, 'bon_reception_id'); }
}
