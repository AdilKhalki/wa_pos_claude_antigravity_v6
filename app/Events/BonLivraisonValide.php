<?php

namespace App\Events;

use App\Models\BonLivraison;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BonLivraisonValide
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly BonLivraison $bonLivraison) {}
}
