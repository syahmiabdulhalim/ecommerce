<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Store;
use Database\Seeders\TemplateStoreSeeder;
use Illuminate\Console\Command;

/** Puts the licensed sample photos on the TEMPLATE store only, without reseeding. Shops cloned earlier keep their old pictures. */
class RefreshTemplateImages extends Command
{
    protected $signature = 'demo:refresh-template-images';

    protected $description = 'Attach the sample photos (database/seeders/images) to the template store\'s products and categories';

    public function handle(): int
    {
        $template = Store::where('is_template', true)->first();
        if (! $template) {
            $this->error('No template store. Run the TemplateStoreSeeder first.');

            return self::FAILURE;
        }

        $done = 0;
        // SMP-001 is PRODUCTS[0]: the seeder numbers SKUs by position.
        foreach (Product::withoutGlobalScopes()->where('store_id', $template->id)->where('sku', 'like', 'SMP-%')->get() as $p) {
            $paths = TemplateStoreSeeder::storePhoto($template, 'products', TemplateStoreSeeder::productPhotoKey((int) substr($p->sku, 4) - 1));
            if (! $paths) {
                continue;
            }
            // Rows only: the old files stay, shops cloned earlier still point at them.
            ProductImage::withoutGlobalScopes()->where('product_id', $p->id)->delete();
            ProductImage::withoutGlobalScopes()->create([
                'store_id' => $template->id, 'product_id' => $p->id, 'path_sm' => $paths['sm'], 'path_md' => $paths['md'], 'path_lg' => $paths['lg'],
                'alt' => $p->name, 'is_primary' => true,
            ]);
            $done++;
        }

        $keys = TemplateStoreSeeder::categoryKeys();
        foreach (Category::withoutGlobalScopes()->where('store_id', $template->id)->get() as $c) {
            if (isset($keys[$c->name]) && $paths = TemplateStoreSeeder::storePhoto($template, 'categories', $keys[$c->name])) {
                $c->update(['image_path' => $paths['lg']]);
                $done++;
            }
        }

        $this->info("Attached $done photos to the template store.");

        return self::SUCCESS;
    }
}
