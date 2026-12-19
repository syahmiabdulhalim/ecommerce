<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use BelongsToStore;

    public const CREATED_AT = null;

    public const KEYS = ['about', 'faq', 'shipping', 'returns', 'payment_safety', 'terms', 'privacy', 'contact'];

    protected $guarded = [];
}
