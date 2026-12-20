<?php

namespace App\Demo;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\Store;
use App\Models\User;
use App\Services\ImageStore;
use App\Support\CurrentStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoStoreCloner
{
    private const REF_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Options, for a store prepared for one client on /platform: name (business name),
     * keep_until (kept past the idle TTL), empty (no sample catalog).
     *
     * @param  array{name?: string, keep_until?: ?\DateTimeInterface, empty?: bool}  $options
     * @return array{store: Store, owner: User, password: string}
     */
    public function clone(Store $template, ?string $prospectTag, array $options = []): array
    {
        $current = app(CurrentStore::class);
        $previous = $current->has() ? $current->get() : null;

        try {
            return DB::transaction(function () use ($template, $prospectTag, $options, $current) {
                // One shared password for the store's three sample accounts, shown on its login page.
                $password = Str::random(12);
                $store = Store::create([
                    'name' => $options['name'] ?? $template->name,
                    'ref_code' => $this->refCode(),
                    'is_demo' => true,
                    'is_template' => false,
                    'prospect_tag' => $prospectTag,
                    'last_activity_at' => now(),
                    'demo_password' => $password,
                    'keep_until' => $options['keep_until'] ?? null,
                ]);
                // While set, BelongsToStore forces store_id on every inserted row to the new store.
                $current->set($store);

                $settings = $template->settings->replicate();
                $settings->store_id = $store->id;
                if (isset($options['name'])) {
                    $settings->business_name = $options['name'];
                }
                $settings->save();

                if (empty($options['empty'])) {
                    $this->copyCatalog($template, $store);
                }

                foreach ([ShippingZone::class, Page::class] as $model) {
                    $model::withoutGlobalScopes()->where('store_id', $template->id)->orderBy('id')->get()
                        ->each(fn ($row) => $row->replicate()->save());
                }

                $domain = '@'.strtolower($store->ref_code).'.demo';
                foreach (['owner' => 'Demo Owner', 'staff' => 'Demo Staff', 'viewer' => 'Demo Viewer'] as $role => $name) {
                    $users[$role] = User::create([
                        'name' => $name,
                        'email' => $role.$domain,
                        'password' => $password,
                        'store_id' => $store->id,
                        'role' => $role,
                    ]);
                }
                $owner = $users['owner'];

                return compact('store', 'owner', 'password');
            });
        } finally {
            $previous ? $current->set($previous) : $current->clear();
        }
    }

    /** Removes a demo store, its uploaded files and every row it owns. */
    public function delete(Store $store): void
    {
        app(ImageStore::class)->deleteStoreFiles($store);
        $store->delete(); // every store-owned table (incl. users) cascades on store_id
    }

    private function copyCatalog(Store $template, Store $store): void
    {
        $catMap = [];
        $cats = Category::withoutGlobalScopes()->where('store_id', $template->id)->orderBy('id')->get();
        foreach ($cats as $c) {
            $copy = $c->replicate();
            $copy->parent_id = null; // set in a second pass, once every parent has a new id
            $copy->save();
            $catMap[$c->id] = $copy->id;
        }
        foreach ($cats->whereNotNull('parent_id') as $c) {
            Category::whereKey($catMap[$c->id])->update(['parent_id' => $catMap[$c->parent_id]]);
        }

        $pivot = DB::table('category_product')->whereIn('category_id', array_keys($catMap))->get()->groupBy('product_id');
        $prodMap = [];
        foreach (Product::withoutGlobalScopes()->where('store_id', $template->id)->orderBy('id')->get() as $p) {
            $copy = $p->replicate();
            $copy->save();
            $prodMap[$p->id] = $copy->id;
            $copy->syncCategories(($pivot[$p->id] ?? collect())->map(fn ($r) => $catMap[$r->category_id])->all());
        }

        foreach ([ProductVariant::class, ProductImage::class] as $model) {
            $model::withoutGlobalScopes()->where('store_id', $template->id)->orderBy('id')->get()->each(function ($row) use ($prodMap) {
                $copy = $row->replicate();
                $copy->product_id = $prodMap[$row->product_id];
                $copy->save();
            });
        }
    }

    private function refCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= self::REF_ALPHABET[random_int(0, strlen(self::REF_ALPHABET) - 1)];
            }
        } while (Store::where('ref_code', $code)->exists());

        return $code;
    }
}
