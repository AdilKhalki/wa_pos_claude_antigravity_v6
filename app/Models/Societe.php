<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Societe extends Model
{
    protected $fillable = [
        'nom', 'raison_sociale', 'siret', 'tva_intra', 'adresse', 'code_postal', 'ville',
        'pays', 'telephone', 'fax', 'email', 'site_web', 'logo', 'devise', 'symbole_devise',
        'format_date', 'nb_decimales', 'pied_facture', 'pied_devis', 'actif',
    ];

    protected $casts = ['actif' => 'boolean'];

    public function agences(): HasMany
    {
        return $this->hasMany(Agence::class);
    }
}
