<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class VideoHostException extends RuntimeException
{
    // $status = frontend ko jaane wala HTTP code (503 = setup nahi, 502 = Vimeo ne mana kiya)
    public function __construct(string $message, public readonly int $status = 502, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}