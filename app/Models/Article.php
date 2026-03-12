<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Article extends Model
{
    use SoftDeletes, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['reference', 'designation', 'prix_vente_ht', 'actif'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $fillable = [
        'categorie_id', 'unite_id', 'taxe_id', 'marque_id', 'reference', 'code_barre',
        'designation', 'description', 'prix_achat_ht', 'prix_vente_ht', 'prix_vente_ttc',
        'cout_moyen', 'stock_min', 'stock_max', 'stock_alerte', 'gestion_stock',
        'est_service', 'image', 'actif',
    ];

    protected $casts = [
        'prix_achat_ht' => 'decimal:4',
        'prix_vente_ht' => 'decimal:4',
        'prix_vente_ttc' => 'decimal:4',
        'cout_moyen' => 'decimal:4',
        'stock_min' => 'decimal:3',
        'stock_max' => 'decimal:3',
        'stock_alerte' => 'decimal:3',
        'gestion_stock' => 'boolean',
        'est_service' => 'boolean',
        'actif' => 'boolean',
    ];

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class);
    }

    public function unite(): BelongsTo
    {
        return $this->belongsTo(Unite::class);
    }

    public function taxe(): BelongsTo
    {
        return $this->belongsTo(Taxe::class);
    }

    public function marque(): BelongsTo
    {
        return $this->belongsTo(Marque::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function stockMouvements(): HasMany
    {
        return $this->hasMany(StockMouvement::class);
    }

    public function getStockDepot(int $depotId): float
    {
        return (float) $this->stocks()->where('depot_id', $depotId)->value('quantite') ?? 0;
    }

    public function getPrixVenteTtcAttribute(): float
    {
        if ($this->taxe) {
            return round($this->prix_vente_ht * (1 + $this->taxe->taux / 100), 2);
        }
        return $this->prix_vente_ht;
    }
}
