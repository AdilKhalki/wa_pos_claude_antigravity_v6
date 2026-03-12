<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inventaire extends Model
{
    protected $fillable = [
        'depot_id', 'user_id', 'numero', 'date_inventaire', 'statut', 'notes', 'valide_at',
    ];

    protected $casts = [
        'date_inventaire' => 'date',
        'valide_at' => 'datetime',
    ];

    public function depot(): BelongsTo { return $this->belongsTo(Depot::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function lignes(): HasMany { return $this->hasMany(InventaireLigne::class); }
}
