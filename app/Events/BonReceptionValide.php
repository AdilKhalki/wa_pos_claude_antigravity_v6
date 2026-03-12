<?php

namespace App\Events;

use App\Models\BonReception;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BonReceptionValide
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly BonReception $bonReception) {}
}
