<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Depot extends Model
{
    protected $fillable = [
        'agence_id', 'code', 'nom', 'adresse', 'est_principal', 'actif',
    ];

    protected $casts = [
        'est_principal' => 'boolean',
        'actif' => 'boolean',
    ];

    public function agence(): BelongsTo
    {
        return $this->belongsTo(Agence::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function stockMouvements(): HasMany
    {
        return $this->hasMany(StockMouvement::class);
    }
}
