<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentSequence extends Model
{
    protected $table = 'document_sequences';

    protected $fillable = ['type', 'annee', 'prefix', 'dernier_numero', 'nb_chiffres'];
}
