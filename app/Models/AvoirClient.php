<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AvoirClient extends Model
{
    use SoftDeletes;

    protected $table = 'avoirs_clients';

    protected $fillable = [
        'agence_id', 'client_id', 'facture_client_id', 'user_id', 'numero',
        'date_avoir', 'statut', 'motif', 'total_ht', 'total_tva', 'total_ttc',
        'montant_affecte', 'montant_restant', 'notes',
    ];

    protected $casts = [
        'date_avoir' => 'date',
        'total_ht' => 'decimal:2',
        'total_tva' => 'decimal:2',
        'total_ttc' => 'decimal:2',
        'montant_affecte' => 'decimal:2',
        'montant_restant' => 'decimal:2',
    ];

    public function agence(): BelongsTo { return $this->belongsTo(Agence::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function factureClient(): BelongsTo { return $this->belongsTo(FactureClient::class, 'facture_client_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function lignes(): HasMany
    {
        return $this->hasMany(AvoirClientLigne::class, 'avoir_client_id');
    }
}
