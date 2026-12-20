<?php

namespace App\Demo\Console;

use App\Models\Store;
use App\Demo\DemoStoreCloner;
use Illuminate\Console\Command;

class PruneDemoStores extends Command
{
    protected $signature = 'demo:prune';

    protected $description = 'Delete demo stores idle longer than the demo TTL';

    public function handle(DemoStoreCloner $demo): int
    {
        $stores = Store::where('is_demo', true)->where('is_template', false)
            ->where('last_activity_at', '<', now()->subHours(config('store.demo.ttl_hours')))
            ->where(fn ($q) => $q->whereNull('keep_until')->orWhere('keep_until', '<', now()))->get();

        foreach ($stores as $store) {
            $demo->delete($store);
        }
        $this->info("Pruned {$stores->count()} demo store(s).");

        return self::SUCCESS;
    }
}
