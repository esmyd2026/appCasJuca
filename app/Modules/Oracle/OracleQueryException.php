<?php

namespace App\Modules\Oracle;

use RuntimeException;
use Throwable;

class OracleQueryException extends RuntimeException
{
    public function __construct(string $message, ?Throwable $previous = null)
    {
        parent::__construct($message, previous: $previous);
    }
}
