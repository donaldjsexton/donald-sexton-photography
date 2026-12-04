<?php

namespace App\Services\Whcc;

use RuntimeException;

class WhccException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $body
     */
    public function __construct(string $message, public readonly int $status = 0, public readonly array $body = [])
    {
        parent::__construct($message, $status);
    }
}
