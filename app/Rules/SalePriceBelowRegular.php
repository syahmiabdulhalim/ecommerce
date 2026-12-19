<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/** Sale price must be strictly below `price_minor` in the same payload. */
class SalePriceBelowRegular implements DataAwareRule, ValidationRule
{
    private array $data = [];

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value !== null && $value !== '' && (int) $value >= (int) ($this->data['price_minor'] ?? 0)) {
            $fail(__('catalog.sale_price_below_regular'));
        }
    }
}
