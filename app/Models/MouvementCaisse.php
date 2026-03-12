<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MouvementCaisse extends Model
{
    protected $table = 'mouvements_caisse';

    protected $fillable = [
        'caisse_id', 'user_id', 'type', 'libelle', 'montant', 'solde_avant', 'solde_apres',
        'document_type', 'document_id', 'date_mouvement', 'notes',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'solde_avant' => 'decimal:2',
        'solde_apres' => 'decimal:2',
        'date_mouvement' => 'date',
    ];

    public function caisse(): BelongsTo { return $this->belongsTo(Caisse::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
