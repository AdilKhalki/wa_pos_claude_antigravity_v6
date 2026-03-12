<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReglementClientAffectation extends Model
{
    protected $table = 'reglements_clients_affectations';

    protected $fillable = [
        'reglement_client_id', 'facture_client_id', 'avoir_client_id',
        'montant_affecte', 'affecte_at',
    ];

    protected $casts = [
        'montant_affecte' => 'decimal:2',
        'affecte_at' => 'datetime',
    ];

    public function reglementClient(): BelongsTo { return $this->belongsTo(ReglementClient::class, 'reglement_client_id'); }
    public function factureClient(): BelongsTo { return $this->belongsTo(FactureClient::class, 'facture_client_id'); }
    public function avoirClient(): BelongsTo { return $this->belongsTo(AvoirClient::class, 'avoir_client_id'); }
}
