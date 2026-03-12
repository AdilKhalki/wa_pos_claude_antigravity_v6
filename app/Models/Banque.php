<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Banque extends Model
{
    protected $fillable = [
        'agence_id', 'code', 'nom', 'iban', 'bic', 'nom_banque',
        'solde_initial', 'solde_actuel', 'actif',
    ];

    protected $casts = [
        'solde_initial' => 'decimal:2',
        'solde_actuel' => 'decimal:2',
        'actif' => 'boolean',
    ];

    public function agence(): BelongsTo
    {
        return $this->belongsTo(Agence::class);
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(MouvementBanque::class);
    }
}
