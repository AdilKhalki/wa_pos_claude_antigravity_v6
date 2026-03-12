<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommandeClient extends Model
{
    use SoftDeletes;

    protected $table = 'commandes_clients';

    protected $fillable = [
        'agence_id', 'client_id', 'devis_id', 'depot_id', 'user_id', 'mode_reglement_id',
        'numero', 'date_commande', 'date_livraison_souhaitee', 'statut',
        'total_ht', 'total_remise', 'total_tva', 'total_ttc', 'remise_globale_pct',
        'adresse_livraison', 'notes',
    ];

    protected $casts = [
        'date_commande' => 'date',
        'date_livraison_souhaitee' => 'date',
        'total_ht' => 'decimal:2',
        'total_remise' => 'decimal:2',
        'total_tva' => 'decimal:2',
        'total_ttc' => 'decimal:2',
        'remise_globale_pct' => 'decimal:2',
    ];

    public function agence(): BelongsTo { return $this->belongsTo(Agence::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function devis(): BelongsTo { return $this->belongsTo(Devis::class); }
    public function depot(): BelongsTo { return $this->belongsTo(Depot::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function modeReglement(): BelongsTo { return $this->belongsTo(ModeReglement::class); }

    public function lignes(): HasMany
    {
        return $this->hasMany(CommandeClientLigne::class, 'commande_client_id');
    }

    public function bonsLivraison(): HasMany
    {
        return $this->hasMany(BonLivraison::class, 'commande_client_id');
    }

    public function isEditable(): bool
    {
        return in_array($this->statut, ['brouillon', 'confirmee']);
    }
}
