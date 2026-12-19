<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use App\Support\CurrentStore;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['old' => 'array', 'new' => 'array', 'created_at' => 'datetime'];
    }

    public static function record(string $action, Model $subject, array $old = [], array $new = []): void
    {
        static::create([
            'store_id' => app(CurrentStore::class)->has() ? app(CurrentStore::class)->id() : $subject->store_id,
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'old' => $old ?: null,
            'new' => $new ?: null,
            'created_at' => now(),
        ]);
    }
}
