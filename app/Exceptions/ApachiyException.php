<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Error de una consulta a Apachiy, con un mensaje apto para el usuario y el HTTP a responder.
 */
class ApachiyException extends RuntimeException
{
    public function __construct(public readonly string $errorCode, string $message, public readonly int $status)
    {
        parent::__construct($message);
    }
}
