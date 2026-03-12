<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BonLivraisonLigne extends Model
{
    protected $table = 'bons_livraison_lignes';

    protected $fillable = [
        'bon_livraison_id', 'article_id', 'commande_ligne_id', 'ordre', 'designation',
        'quantite', 'prix_unitaire_ht', 'remise_pct', 'prix_net_ht',
        'taux_tva', 'montant_tva', 'montant_ttc', 'cout_unitaire',
    ];

    protected $casts = [
        'quantite' => 'decimal:4',
        'prix_unitaire_ht' => 'decimal:4',
        'remise_pct' => 'decimal:2',
        'prix_net_ht' => 'decimal:4',
        'taux_tva' => 'decimal:2',
        'montant_tva' => 'decimal:4',
        'montant_ttc' => 'decimal:4',
        'cout_unitaire' => 'decimal:4',
    ];

    public function bonLivraison(): BelongsTo { return $this->belongsTo(BonLivraison::class, 'bon_livraison_id'); }
    public function article(): BelongsTo { return $this->belongsTo(Article::class); }
    public function commandeLigne(): BelongsTo { return $this->belongsTo(CommandeClientLigne::class, 'commande_ligne_id'); }
}
