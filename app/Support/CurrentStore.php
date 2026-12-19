<?php

namespace App\Support;

use App\Models\Store;
use RuntimeException;

class CurrentStore
{
    private ?Store $store = null;

    public function set(Store $store): void
    {
        $this->store = $store;
    }

    public function clear(): void
    {
        $this->store = null;
    }

    public function get(): Store
    {
        return $this->store ?? throw new RuntimeException('No current store set.');
    }

    public function id(): int
    {
        return $this->get()->id;
    }

    public function has(): bool
    {
        return $this->store !== null;
    }
}
