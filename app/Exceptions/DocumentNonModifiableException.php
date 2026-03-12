<?php

namespace App\Exceptions;

use RuntimeException;

class DocumentNonModifiableException extends RuntimeException
{
    public function __construct(string $type, string $numero, string $statut)
    {
        parent::__construct(
            "Le document {$type} \"{$numero}\" ne peut pas être modifié (statut : {$statut})"
        );
    }
}
