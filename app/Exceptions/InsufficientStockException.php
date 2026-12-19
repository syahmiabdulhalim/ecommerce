<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(public readonly string $itemName)
    {
        parent::__construct(__('orders.insufficient_stock', ['item' => $itemName]));
    }
}
