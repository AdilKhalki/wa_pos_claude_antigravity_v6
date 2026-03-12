<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMouvement extends Model
{
    protected $table = 'stock_mouvements';

    protected $fillable = [
        'article_id', 'depot_id', 'depot_destination_id', 'user_id', 'type',
        'document_type', 'document_id', 'document_numero', 'quantite', 'cout_unitaire',
        'cout_total', 'stock_avant', 'stock_apres', 'motif', 'date_mouvement',
    ];

    protected $casts = [
        'quantite' => 'decimal:4',
        'cout_unitaire' => 'decimal:4',
        'cout_total' => 'decimal:4',
        'stock_avant' => 'decimal:4',
        'stock_apres' => 'decimal:4',
        'date_mouvement' => 'datetime',
    ];

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function depot(): BelongsTo
    {
        return $this->belongsTo(Depot::class);
    }

    public function depotDestination(): BelongsTo
    {
        return $this->belongsTo(Depot::class, 'depot_destination_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
