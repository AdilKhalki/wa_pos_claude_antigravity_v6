<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventaireLigne extends Model
{
    protected $table = 'inventaires_lignes';

    protected $fillable = [
        'inventaire_id', 'article_id', 'stock_theorique', 'stock_reel',
        'cout_unitaire', 'valeur_ecart', 'commentaire',
    ];

    protected $casts = [
        'stock_theorique' => 'decimal:4',
        'stock_reel' => 'decimal:4',
        'cout_unitaire' => 'decimal:4',
        'valeur_ecart' => 'decimal:4',
    ];

    public function inventaire(): BelongsTo { return $this->belongsTo(Inventaire::class); }
    public function article(): BelongsTo { return $this->belongsTo(Article::class); }

    public function getEcartAttribute(): float
    {
        return (float) $this->stock_reel - (float) $this->stock_theorique;
    }
}
