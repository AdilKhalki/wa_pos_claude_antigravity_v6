<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModeReglement extends Model
{
    protected $table = 'modes_reglement';

    protected $fillable = ['code', 'nom', 'type', 'delai_jours', 'actif'];

    protected $casts = ['actif' => 'boolean'];
}
