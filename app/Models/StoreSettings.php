<?php

namespace App\Models;

use Database\Factories\StoreSettingsFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(StoreSettingsFactory::class)]
class StoreSettings extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'checkout_modes' => 'array',
            'payment_methods' => 'array',
            'checklist_waivers' => 'array',
            'theme' => 'array',
            'prices_include_tax' => 'boolean',
            'currency_display_decimals' => 'integer',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
