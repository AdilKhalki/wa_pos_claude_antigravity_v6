<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommandeFournisseurLigne extends Model
{
    protected $table = 'commandes_fournisseurs_lignes';

    protected $fillable = [
        'commande_fournisseur_id', 'article_id', 'ordre', 'designation', 'quantite',
        'quantite_recue', 'prix_unitaire_ht', 'remise_pct', 'prix_net_ht',
        'taux_tva', 'montant_tva', 'montant_ttc',
    ];

    protected $casts = [
        'quantite' => 'decimal:4',
        'quantite_recue' => 'decimal:4',
        'prix_unitaire_ht' => 'decimal:4',
        'remise_pct' => 'decimal:2',
        'prix_net_ht' => 'decimal:4',
        'taux_tva' => 'decimal:2',
        'montant_tva' => 'decimal:4',
        'montant_ttc' => 'decimal:4',
    ];

    public function commandeFournisseur(): BelongsTo { return $this->belongsTo(CommandeFournisseur::class, 'commande_fournisseur_id'); }
    public function article(): BelongsTo { return $this->belongsTo(Article::class); }
}
