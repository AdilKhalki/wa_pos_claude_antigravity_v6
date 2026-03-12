<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stock extends Model
{
    protected $fillable = ['article_id', 'depot_id', 'quantite', 'cout_moyen'];

    protected $casts = [
        'quantite' => 'decimal:4',
        'cout_moyen' => 'decimal:4',
    ];

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function depot(): BelongsTo
    {
        return $this->belongsTo(Depot::class);
    }

    public function getValeurAttribute(): float
    {
        return round((float) $this->quantite * (float) $this->cout_moyen, 2);
    }
}
