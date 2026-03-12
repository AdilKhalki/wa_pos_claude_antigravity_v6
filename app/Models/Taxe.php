<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Taxe extends Model
{
    protected $fillable = ['code', 'nom', 'taux', 'est_defaut', 'actif'];

    protected $casts = [
        'taux' => 'decimal:2',
        'est_defaut' => 'boolean',
        'actif' => 'boolean',
    ];

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }
}
