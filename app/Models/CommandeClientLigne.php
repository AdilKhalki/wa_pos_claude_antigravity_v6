<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommandeClientLigne extends Model
{
    protected $table = 'commandes_clients_lignes';

    protected $fillable = [
        'commande_client_id', 'article_id', 'ordre', 'designation', 'description',
        'quantite', 'quantite_livree', 'prix_unitaire_ht', 'remise_pct', 'montant_remise',
        'prix_net_ht', 'taux_tva', 'montant_tva', 'montant_ttc',
    ];

    protected $casts = [
        'quantite' => 'decimal:4',
        'quantite_livree' => 'decimal:4',
        'prix_unitaire_ht' => 'decimal:4',
        'remise_pct' => 'decimal:2',
        'montant_remise' => 'decimal:4',
        'prix_net_ht' => 'decimal:4',
        'taux_tva' => 'decimal:2',
        'montant_tva' => 'decimal:4',
        'montant_ttc' => 'decimal:4',
    ];

    public function commandeClient(): BelongsTo
    {
        return $this->belongsTo(CommandeClient::class, 'commande_client_id');
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function lignesBonLivraison(): HasMany
    {
        return $this->hasMany(BonLivraisonLigne::class, 'commande_ligne_id');
    }

    public function getQuantiteRestanteAttribute(): float
    {
        return max(0, (float) $this->quantite - (float) $this->quantite_livree);
    }
}
