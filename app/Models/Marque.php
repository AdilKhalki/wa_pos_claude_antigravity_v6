<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Marque extends Model
{
    protected $fillable = ['code', 'nom', 'logo', 'actif'];

    protected $casts = ['actif' => 'boolean'];

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }
}
