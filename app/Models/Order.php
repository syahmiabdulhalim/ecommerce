<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use App\Support\CurrentStore;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use BelongsToStore;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['recipient' => 'array', 'shipping_snapshot' => 'array', 'confirmed_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /** Match name, raw phone digits or the E.164 form of what was typed; orders also match their number. */
    public function scopeSearch(Builder $q, string $term, bool $withNumber = false): void
    {
        $like = fn (string $v) => '%'.addcslashes($v, '%_\\').'%';
        $digits = preg_replace('/\D/', '', $term);
        $e164 = Phone::normalize($term, app(CurrentStore::class)->get()->settings->phone_country_code);
        $q->where(function (Builder $w) use ($term, $like, $digits, $e164, $withNumber) {
            $w->where('buyer_name', 'like', $like($term));
            if ($withNumber) {
                $w->orWhere('number', 'like', $like($term));
            }
            // Digit-substring only for phone-looking terms, so "ORD-A1B2C3" does not match phones containing "123".
            if (strlen($digits) >= 4 && preg_match('/^[\d\s+().-]+$/', $term)) {
                $w->orWhere('buyer_phone', 'like', $like($digits));
            }
            if ($e164) {
                $w->orWhere('buyer_phone', $e164);
            }
        });
    }
}
