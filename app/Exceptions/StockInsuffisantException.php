<?php

namespace App\Exceptions;

use RuntimeException;

class StockInsuffisantException extends RuntimeException
{
    public function __construct(
        public readonly string $articleDesignation,
        public readonly float $stockDisponible,
        public readonly float $quantiteDemandee,
        public readonly string $depotNom = ''
    ) {
        parent::__construct(
            "Stock insuffisant pour \"{$articleDesignation}\" : disponible {$stockDisponible}, demandé {$quantiteDemandee}"
            . ($depotNom ? " (dépôt : {$depotNom})" : '')
        );
    }
}
