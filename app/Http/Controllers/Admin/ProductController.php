<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\ImageStore;
use App\Services\Pricing;
use App\Support\CurrentStore;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ProductController extends Controller
{
    private const AUDITED = ['price_minor', 'sale_price_minor', 'sale_starts_at', 'sale_ends_at', 'status'];

    public function index(Request $request)
    {
        $settings = app(CurrentStore::class)->get()->settings;
        $q = Product::query()->with(['variants', 'images', 'categories'])->orderBy('name');
        $term = is_string($request->q) ? $request->q : '';
        if (filled($term)) {
            $q->where(fn ($w) => $w->where('name', 'like', '%'.addcslashes($term, '%_\\').'%')->orWhere('sku', 'like', '%'.addcslashes($term, '%_\\').'%'));
        }
        if (in_array($request->status, ['active', 'draft', 'archived'], true)) {
            $q->where('status', $request->status);
        }
        if ($request->boolean('low')) {
            $q->whereHas('variants', fn ($v) => $v->whereColumn('stock', '<=', 'low_stock_threshold'));
        }

        $page = $q->paginate(config('store.admin.per_page'))->withQueryString();
        // Units sold in the last 30 days, one grouped query for this page's products.
        $sold = OrderItem::join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotNull('orders.confirmed_at')->whereNull('orders.cancelled_at')->where('orders.confirmed_at', '>=', now()->subDays(30))
            ->whereIn('order_items.product_id', $page->pluck('id'))
            ->groupBy('order_items.product_id')->selectRaw('order_items.product_id as id, sum(order_items.qty) as qty')->pluck('qty', 'id');

        return Inertia::render('Products/Index', [
            'urls' => ['index' => route('admin.products.index'), 'create' => route('admin.products.create'), 'stock' => route('admin.products.stock')],
            'filters' => ['q' => $term, 'status' => $request->status, 'low' => $request->boolean('low')],
            'products' => $page->through(function (Product $p) use ($settings, $sold) {
                $v = $p->defaultVariant(); // the variant the storefront card prices

                return [
                    'id' => $p->id, 'name' => $p->name, 'status' => $p->status, 'sku' => $p->sku,
                    'categories' => $p->categories->pluck('name')->sort()->values()->all(),
                    'price' => Money::format($v ? Pricing::unitPrice($v) : $p->price_minor, $settings),
                    'regularPrice' => $v && Pricing::isOnSale($v) ? Money::format(Pricing::regularPrice($v), $settings) : null,
                    'sold' => (int) ($sold[$p->id] ?? 0),
                    'image' => $p->images->first()?->url('sm'),
                    'variants' => $p->variants->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'stock' => $v->stock, 'low' => $v->stock <= $v->low_stock_threshold, 'out' => $v->stock <= 0])->all(),
                    'editUrl' => route('admin.products.edit', $p->id),
                    'destroyUrl' => route('admin.products.destroy', $p->id),
                    'viewUrl' => route('admin.products.show', $p->id),
                ];
            }),
        ]);
    }

    public function create()
    {
        return Inertia::render('Products/Edit', ['product' => null, 'categories' => $this->categoryOptions(), 'urls' => $this->editUrls()]);
    }

    public function edit(int $id)
    {
        $p = Product::with(['variants', 'images', 'categories'])->findOrFail($id);

        return Inertia::render('Products/Edit', [
            'product' => $p->only(['id', 'name', 'short_description', 'description', 'sku', 'unit_label', 'weight_grams', 'status', 'is_featured', 'allow_preorder', 'preorder_note']) + [
                'price' => Money::toMajor($p->price_minor),
                'sale_price' => $p->sale_price_minor === null ? '' : Money::toMajor($p->sale_price_minor),
                'sale_starts_at' => $p->sale_starts_at?->format('Y-m-d\TH:i'),
                'sale_ends_at' => $p->sale_ends_at?->format('Y-m-d\TH:i'),
                'categories' => $p->categories->pluck('id')->all(),
                'variants' => $p->variants->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'sku' => $v->sku, 'price' => $v->price_minor === null ? '' : Money::toMajor($v->price_minor), 'stock' => $v->stock, 'low_stock_threshold' => $v->low_stock_threshold])->all(),
                'images' => $p->images->map(fn ($i) => ['id' => $i->id, 'url' => $i->url('sm'), 'is_primary' => $i->is_primary, 'deleteUrl' => route('admin.products.images.destroy', [$p->id, $i->id])])->all(),
            ],
            'categories' => $this->categoryOptions(),
            'urls' => $this->editUrls($p),
        ]);
    }

    // View = the edit form, read-only; open to every admin role
    public function show(int $id)
    {
        return $this->edit($id)->with('readonly', true);
    }

    public function store(ProductRequest $request, ImageStore $images)
    {
        $product = DB::transaction(function () use ($request) {
            $product = Product::create($this->attributes($request));
            $this->syncVariants($product, $request->validated('variants'));
            $this->syncCategories($product, $request);
            AuditLog::record('product.created', $product, [], $product->only(self::AUDITED));

            return $product;
        });
        $this->storeImages($product, $request, $images);

        return redirect()->route('admin.products.edit', $product->id)->with('success', __('admin.products.saved'));
    }

    public function update(ProductRequest $request, int $id, ImageStore $images)
    {
        $product = Product::findOrFail($id);
        DB::transaction(function () use ($request, $product) {
            $old = $product->only(self::AUDITED);
            $product->update($this->attributes($request));
            $this->syncVariants($product, $request->validated('variants'));
            $this->syncCategories($product, $request);
            $new = $product->fresh()->only(self::AUDITED);
            if ($old != $new) {
                AuditLog::record('product.updated', $product, $old, $new);
            }
        });
        $this->storeImages($product, $request, $images);

        return redirect()->route('admin.products.edit', $product->id)->with('success', __('admin.products.saved'));
    }

    public function destroy(int $id)
    {
        $product = Product::with('images')->findOrFail($id);
        // Orders keep snapshots, but history stays traceable: ordered products are archived, never removed.
        if (OrderItem::where('product_id', $product->id)->exists()) {
            $old = $product->only(['status']);
            $product->update(['status' => 'archived']);
            AuditLog::record('product.updated', $product, $old, ['status' => 'archived']);

            return back()->with('success', __('admin.products.archived'));
        }
        $product->images->each(fn ($i) => $this->deleteFiles($i));
        AuditLog::record('product.deleted', $product, $product->only(['name', 'price_minor']));
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', __('admin.products.deleted'));
    }

    public function destroyImage(int $id, int $imageId)
    {
        $product = Product::findOrFail($id);
        $image = ProductImage::where('product_id', $product->id)->findOrFail($imageId);
        $this->deleteFiles($image);
        $image->delete();
        if (! $product->images()->where('is_primary', true)->exists()) {
            $product->images()->first()?->update(['is_primary' => true]);
        }

        return back()->with('success', __('admin.products.image_removed'));
    }

    public function stock(Request $request)
    {
        $data = $request->validate([
            'stock' => ['required', 'array', 'min:1', 'max:200'],
            'stock.*.variant_id' => ['required', 'integer'],
            'stock.*.stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'stock.*.stock_loaded' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($data) {
            $changes = [];
            foreach ($data['stock'] as $i => $row) {
                // Store-scoped query: another store's variant id is simply not found.
                $variant = ProductVariant::whereKey($row['variant_id'])->lockForUpdate()->first()
                    ?? throw ValidationException::withMessages(["stock.$i.variant_id" => __('admin.products.unknown_variant')]);
                $delta = $this->stockDelta($variant, $row['stock'], $row['stock_loaded'], "stock.$i.stock");
                if ($delta !== 0) {
                    $changes[$variant->id] = ['old' => $variant->stock, 'new' => $row['stock']];
                    $variant->update(['stock' => $row['stock']]);
                    InventoryMovement::create(['variant_id' => $variant->id, 'change' => $delta, 'reason' => 'manual', 'user_id' => auth()->id()]);
                }
            }
            if ($changes) {
                AuditLog::record('stock.updated', ProductVariant::findOrFail(array_key_first($changes)), [], ['variants' => $changes]);
            }
        });

        return back()->with('success', __('admin.products.stock_saved'));
    }

    private function attributes(ProductRequest $r): array
    {
        return $r->safe()->only(['name', 'short_description', 'description', 'sku', 'unit_label', 'price_minor', 'sale_price_minor', 'sale_starts_at', 'sale_ends_at', 'status', 'preorder_note'])
            + ['weight_grams' => (int) $r->validated('weight_grams'), 'is_featured' => $r->boolean('is_featured'), 'allow_preorder' => $r->boolean('allow_preorder')];
    }

    private function syncCategories(Product $product, ProductRequest $r): void
    {
        $ids = array_values(array_unique($r->validated('categories') ?? []));
        $known = Category::whereIn('id', $ids)->pluck('id')->all();
        foreach ($ids as $n => $id) {
            if (! in_array($id, $known, true)) {
                throw ValidationException::withMessages(["categories.$n" => __('admin.products.unknown_category')]);
            }
        }
        $product->syncCategories($ids);
    }

    /** Rows with an id update that variant (stock changes leave a manual movement); rows without are created; omitted ones are removed. */
    private function syncVariants(Product $product, array $rows): void
    {
        $existing = $product->variants()->lockForUpdate()->get()->keyBy('id');
        $keep = [];
        foreach ($rows as $n => $row) {
            $values = ['name' => $row['name'], 'sku' => $row['sku'] ?? null, 'price_minor' => filled($row['price'] ?? null) ? Money::toMinor($row['price']) : null,
                'low_stock_threshold' => $row['low_stock_threshold'], 'sort' => $n];
            if (filled($row['id'] ?? null)) {
                $variant = $existing[$row['id']] ?? throw ValidationException::withMessages(["variants.$n.id" => __('admin.products.unknown_variant')]);
                $delta = $this->stockDelta($variant, $row['stock'], $row['stock_loaded'], "variants.$n.stock");
                $variant->update($delta === 0 ? $values : $values + ['stock' => $row['stock']]);
            } else {
                $variant = $product->variants()->create($values + ['stock' => $row['stock']]);
                $delta = $row['stock'];
            }
            if ($delta !== 0) {
                InventoryMovement::create(['variant_id' => $variant->id, 'change' => $delta, 'reason' => 'manual', 'user_id' => auth()->id()]);
                AuditLog::record('stock.updated', $variant, [], ['stock' => $variant->stock]);
            }
            $keep[] = $variant->id;
        }
        // Ordered variants are history (pending orders still confirm against them, movements feed restocks): never removable.
        $gone = $existing->keys()->diff($keep)->all();
        if ($gone && OrderItem::whereIn('variant_id', $gone)->exists()) {
            throw ValidationException::withMessages(['variants' => __('admin.products.variant_in_orders')]);
        }
        $product->variants()->whereIn('id', $gone)->delete();
    }

    /**
     * Optimistic stock check against a locked row. Unchanged field -> 0 (never clobbers concurrent order decrements);
     * changed while stock moved since the form loaded -> error; else the delta to apply.
     */
    private function stockDelta(ProductVariant $variant, int $submitted, int $loaded, string $errKey): int
    {
        if ($submitted === $loaded) {
            return 0;
        }
        if ($variant->stock !== $loaded) {
            throw ValidationException::withMessages([$errKey => __('admin.products.stock_changed')]);
        }

        return $submitted - $variant->stock;
    }

    private function storeImages(Product $product, ProductRequest $r, ImageStore $store): void
    {
        foreach ($r->file('images', []) as $file) {
            $paths = $store->storeProductImage($file, app(CurrentStore::class)->get());
            $product->images()->create([
                'path_sm' => $paths['sm'], 'path_md' => $paths['md'], 'path_lg' => $paths['lg'],
                'alt' => $product->name, 'sort' => ((int) $product->images()->max('sort')) + 1,
                'is_primary' => ! $product->images()->where('is_primary', true)->exists(),
            ]);
        }
    }

    /** Only this store's own uploads are removable; shared template files must never be deleted. */
    private function deleteFiles(ProductImage $image): void
    {
        $prefix = 'stores/'.app(CurrentStore::class)->id().'/';
        $paths = collect([$image->path_sm, $image->path_md, $image->path_lg])
            ->filter(fn ($p) => str_starts_with($p, $prefix) && ! str_contains($p, '..'))->unique()->all();
        Storage::disk('public')->delete($paths);
    }

    private function editUrls(?Product $p = null): array
    {
        return ['index' => route('admin.products.index'), 'save' => $p ? route('admin.products.update', $p->id) : route('admin.products.store'), 'destroy' => $p ? route('admin.products.destroy', $p->id) : null,
            'edit' => $p ? route('admin.products.edit', $p->id) : null, 'shop' => $p?->status === 'active' ? route('store.product', $p->slug) : null];
    }

    private function categoryOptions(): array
    {
        return Category::orderBy('name')->get(['id', 'name'])->all();
    }
}
