<?php

namespace App\Exceptions;

use Exception;

class NfseGatewayException extends Exception
{
    public function __construct(string $message, private readonly int $statusCode = 502)
    {
        parent::__construct($message);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}
