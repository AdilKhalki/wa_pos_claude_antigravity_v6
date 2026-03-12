<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Client extends Model
{
    use SoftDeletes, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['code', 'nom', 'raison_sociale', 'email', 'actif'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $fillable = [
        'agence_id', 'mode_reglement_id', 'code', 'type', 'nom', 'prenom', 'raison_sociale',
        'siret', 'tva_intra', 'adresse', 'code_postal', 'ville', 'pays', 'telephone',
        'portable', 'email', 'encours_max', 'remise_pct', 'delai_reglement', 'actif', 'notes',
    ];

    protected $casts = [
        'encours_max' => 'decimal:2',
        'remise_pct' => 'decimal:2',
        'actif' => 'boolean',
    ];

    public function agence(): BelongsTo
    {
        return $this->belongsTo(Agence::class);
    }

    public function modeReglement(): BelongsTo
    {
        return $this->belongsTo(ModeReglement::class);
    }

    public function devis(): HasMany
    {
        return $this->hasMany(Devis::class);
    }

    public function commandesClients(): HasMany
    {
        return $this->hasMany(CommandeClient::class);
    }

    public function bonsLivraison(): HasMany
    {
        return $this->hasMany(BonLivraison::class);
    }

    public function facturesClients(): HasMany
    {
        return $this->hasMany(FactureClient::class);
    }

    public function avoirsClients(): HasMany
    {
        return $this->hasMany(AvoirClient::class);
    }

    public function reglementsClients(): HasMany
    {
        return $this->hasMany(ReglementClient::class);
    }

    public function getNomCompletAttribute(): string
    {
        if ($this->type === 'entreprise') {
            return $this->raison_sociale ?: $this->nom;
        }
        return trim("{$this->prenom} {$this->nom}");
    }

    public function getEncoursTotalAttribute(): float
    {
        return (float) $this->facturesClients()
            ->whereIn('statut', ['validee', 'partiellement_payee'])
            ->sum('montant_restant');
    }
}
