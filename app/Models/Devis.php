<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Devis extends Model
{
    use SoftDeletes;

    protected $table = 'devis';

    protected $fillable = [
        'agence_id', 'client_id', 'user_id', 'mode_reglement_id', 'numero',
        'date_devis', 'date_validite', 'statut', 'total_ht', 'total_remise',
        'total_tva', 'total_ttc', 'remise_globale_pct', 'conditions', 'notes',
    ];

    protected $casts = [
        'date_devis' => 'date',
        'date_validite' => 'date',
        'total_ht' => 'decimal:2',
        'total_remise' => 'decimal:2',
        'total_tva' => 'decimal:2',
        'total_ttc' => 'decimal:2',
        'remise_globale_pct' => 'decimal:2',
    ];

    public function agence(): BelongsTo { return $this->belongsTo(Agence::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function modeReglement(): BelongsTo { return $this->belongsTo(ModeReglement::class); }
    public function lignes(): HasMany { return $this->hasMany(DevisLigne::class); }

    public function commandesClients(): HasMany
    {
        return $this->hasMany(CommandeClient::class);
    }

    public function isEditable(): bool
    {
        return in_array($this->statut, ['brouillon', 'envoye']);
    }
}
