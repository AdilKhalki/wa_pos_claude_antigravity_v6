<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactureClientLigne extends Model
{
    protected $table = 'factures_clients_lignes';

    protected $fillable = [
        'facture_client_id', 'article_id', 'ordre', 'designation', 'description',
        'quantite', 'prix_unitaire_ht', 'remise_pct', 'montant_remise',
        'prix_net_ht', 'taux_tva', 'montant_tva', 'montant_ttc',
    ];

    protected $casts = [
        'quantite' => 'decimal:4',
        'prix_unitaire_ht' => 'decimal:4',
        'remise_pct' => 'decimal:2',
        'montant_remise' => 'decimal:4',
        'prix_net_ht' => 'decimal:4',
        'taux_tva' => 'decimal:2',
        'montant_tva' => 'decimal:4',
        'montant_ttc' => 'decimal:4',
    ];

    public function factureClient(): BelongsTo { return $this->belongsTo(FactureClient::class, 'facture_client_id'); }
    public function article(): BelongsTo { return $this->belongsTo(Article::class); }
}
