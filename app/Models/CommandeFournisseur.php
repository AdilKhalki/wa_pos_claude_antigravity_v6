<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommandeFournisseur extends Model
{
    use SoftDeletes;

    protected $table = 'commandes_fournisseurs';

    protected $fillable = [
        'agence_id', 'fournisseur_id', 'depot_id', 'user_id', 'numero',
        'date_commande', 'date_livraison_prevue', 'statut',
        'total_ht', 'total_tva', 'total_ttc', 'notes',
    ];

    protected $casts = [
        'date_commande' => 'date',
        'date_livraison_prevue' => 'date',
        'total_ht' => 'decimal:2',
        'total_tva' => 'decimal:2',
        'total_ttc' => 'decimal:2',
    ];

    public function agence(): BelongsTo { return $this->belongsTo(Agence::class); }
    public function fournisseur(): BelongsTo { return $this->belongsTo(Fournisseur::class); }
    public function depot(): BelongsTo { return $this->belongsTo(Depot::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function lignes(): HasMany { return $this->hasMany(CommandeFournisseurLigne::class, 'commande_fournisseur_id'); }
    public function bonsReception(): HasMany { return $this->hasMany(BonReception::class, 'commande_fournisseur_id'); }
}
