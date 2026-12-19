<?php

namespace App\Demo\Console;

use App\Models\Store;
use App\Services\ImageStore;
use Illuminate\Console\Command;

class PruneDemoStores extends Command
{
    protected $signature = 'demo:prune';

    protected $description = 'Delete demo stores idle longer than the demo TTL';

    public function handle(ImageStore $images): int
    {
        $stores = Store::where('is_demo', true)->where('is_template', false)
            ->where('last_activity_at', '<', now()->subHours(config('store.demo.ttl_hours')))->get();

        foreach ($stores as $store) {
            $images->deleteStoreFiles($store);
            $store->delete(); // every store-owned table (incl. users) cascades on store_id
        }
        $this->info("Pruned {$stores->count()} demo store(s).");

        return self::SUCCESS;
    }
}
