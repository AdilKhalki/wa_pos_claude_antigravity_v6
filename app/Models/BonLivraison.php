<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class BonLivraison extends Model
{
    use SoftDeletes;

    protected $table = 'bons_livraison';

    protected $fillable = [
        'agence_id', 'client_id', 'commande_client_id', 'depot_id', 'user_id',
        'numero', 'date_bl', 'statut', 'total_ht', 'total_tva', 'total_ttc',
        'adresse_livraison', 'notes', 'valide_at', 'valide_par',
    ];

    protected $casts = [
        'date_bl' => 'date',
        'total_ht' => 'decimal:2',
        'total_tva' => 'decimal:2',
        'total_ttc' => 'decimal:2',
        'valide_at' => 'datetime',
    ];

    public function agence(): BelongsTo { return $this->belongsTo(Agence::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function commandeClient(): BelongsTo { return $this->belongsTo(CommandeClient::class, 'commande_client_id'); }
    public function depot(): BelongsTo { return $this->belongsTo(Depot::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function validePar(): BelongsTo { return $this->belongsTo(User::class, 'valide_par'); }

    public function lignes(): HasMany
    {
        return $this->hasMany(BonLivraisonLigne::class, 'bon_livraison_id');
    }

    public function factureClient(): HasOne
    {
        return $this->hasOne(FactureClient::class, 'bon_livraison_id');
    }

    public function isEditable(): bool
    {
        return $this->statut === 'brouillon';
    }

    public function peutEtreValide(): bool
    {
        return $this->statut === 'brouillon' && $this->lignes->isNotEmpty();
    }
}
