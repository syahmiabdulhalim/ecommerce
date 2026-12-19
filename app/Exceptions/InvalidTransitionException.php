<?php

namespace App\Exceptions;

use RuntimeException;

class InvalidTransitionException extends RuntimeException
{
    public function __construct(string $from, string $to)
    {
        parent::__construct(__('orders.invalid_transition', ['from' => $from, 'to' => $to]));
    }
}
