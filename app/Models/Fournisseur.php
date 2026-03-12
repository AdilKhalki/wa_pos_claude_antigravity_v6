<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Fournisseur extends Model
{
    use SoftDeletes, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['code', 'nom', 'email', 'actif'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $fillable = [
        'agence_id', 'mode_reglement_id', 'code', 'nom', 'raison_sociale', 'siret', 'tva_intra',
        'adresse', 'code_postal', 'ville', 'pays', 'telephone', 'portable', 'email',
        'contact_nom', 'remise_pct', 'delai_livraison', 'actif', 'notes',
    ];

    protected $casts = [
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

    public function commandesFournisseurs(): HasMany
    {
        return $this->hasMany(CommandeFournisseur::class);
    }

    public function bonsReception(): HasMany
    {
        return $this->hasMany(BonReception::class);
    }

    public function facturesFournisseurs(): HasMany
    {
        return $this->hasMany(FactureFournisseur::class);
    }

    public function reglementsFournisseurs(): HasMany
    {
        return $this->hasMany(ReglementFournisseur::class);
    }
}
