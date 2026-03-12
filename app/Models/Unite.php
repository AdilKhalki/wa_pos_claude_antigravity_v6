<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unite extends Model
{
    protected $fillable = ['code', 'nom', 'symbole', 'actif'];

    protected $casts = ['actif' => 'boolean'];

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }
}
