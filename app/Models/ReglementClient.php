<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReglementClient extends Model
{
    use SoftDeletes;

    protected $table = 'reglements_clients';

    protected $fillable = [
        'agence_id', 'client_id', 'caisse_id', 'banque_id', 'mode_reglement_id', 'user_id',
        'numero', 'date_reglement', 'montant', 'montant_affecte', 'montant_disponible',
        'reference', 'notes',
    ];

    protected $casts = [
        'date_reglement' => 'date',
        'montant' => 'decimal:2',
        'montant_affecte' => 'decimal:2',
        'montant_disponible' => 'decimal:2',
    ];

    public function agence(): BelongsTo { return $this->belongsTo(Agence::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function caisse(): BelongsTo { return $this->belongsTo(Caisse::class); }
    public function banque(): BelongsTo { return $this->belongsTo(Banque::class); }
    public function modeReglement(): BelongsTo { return $this->belongsTo(ModeReglement::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function affectations(): HasMany
    {
        return $this->hasMany(ReglementClientAffectation::class, 'reglement_client_id');
    }
}
