<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MouvementBanque extends Model
{
    protected $table = 'mouvements_banque';

    protected $fillable = [
        'banque_id', 'user_id', 'type', 'libelle', 'montant', 'solde_avant', 'solde_apres',
        'document_type', 'document_id', 'date_operation', 'date_valeur',
        'reference', 'rapproche', 'notes',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'solde_avant' => 'decimal:2',
        'solde_apres' => 'decimal:2',
        'date_operation' => 'date',
        'date_valeur' => 'date',
        'rapproche' => 'boolean',
    ];

    public function banque(): BelongsTo { return $this->belongsTo(Banque::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
