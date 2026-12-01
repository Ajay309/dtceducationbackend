<?php

namespace App\Exceptions;

use RuntimeException;

class OtpException extends RuntimeException
{
    public function __construct(string $message, public int $status = 422, public bool $expired = false)
    {
        parent::__construct($message);
    }
}