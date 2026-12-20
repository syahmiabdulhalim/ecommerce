<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\ImageStore;
use App\Support\CurrentStore;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CategoryController extends Controller
{
    public function index()
    {
        $all = Category::orderBy('sort')->orderBy('name')->withCount('products')->get();

        return Inertia::render('Categories/Index', ['urls' => ['create' => route('admin.categories.create')], 'categories' => $all->map(fn ($c) => [
            'id' => $c->id, 'name' => $c->name, 'parent' => $all->firstWhere('id', $c->parent_id)?->name,
            'sort' => $c->sort, 'is_active' => $c->is_active, 'products' => $c->products_count,
            'editUrl' => route('admin.categories.edit', $c->id),
            'destroyUrl' => route('admin.categories.destroy', $c->id),
            'viewUrl' => route('admin.categories.show', $c->id),
        ])->values()]);
    }

    public function create()
    {
        return Inertia::render('Categories/Edit', ['category' => null, 'parents' => $this->parents(), 'urls' => $this->urls()]);
    }

    public function edit(int $id)
    {
        $c = Category::findOrFail($id);

        return Inertia::render('Categories/Edit', [
            'category' => $c->only(['id', 'name', 'description', 'parent_id', 'sort', 'is_active']) + ['image' => $c->imageUrl('sm')],
            'parents' => $this->parents($c),
            'urls' => $this->urls($c),
        ]);
    }

    // View = the edit form, read-only; open to every admin role
    public function show(int $id)
    {
        return $this->edit($id)->with('readonly', true);
    }

    public function store(Request $request, ImageStore $images)
    {
        Category::create($this->validated($request) + $this->image($request, $images));

        return redirect()->route('admin.categories.index')->with('success', __('admin.categories.saved'));
    }

    public function update(Request $request, int $id, ImageStore $images)
    {
        $c = Category::findOrFail($id);
        $c->update($this->validated($request, $c) + $this->image($request, $images));

        return redirect()->route('admin.categories.index')->with('success', __('admin.categories.saved'));
    }

    public function destroy(int $id)
    {
        Category::findOrFail($id)->delete();

        return redirect()->route('admin.categories.index')->with('success', __('admin.categories.deleted'));
    }

    /** The optional picture, stored like a product photo (ImageStore validates it); the old file is left for clones that share it. */
    private function image(Request $request, ImageStore $images): array
    {
        $request->validate(['image' => ['nullable', 'file']]);
        if (! $request->hasFile('image')) {
            return [];
        }
        $store = app(CurrentStore::class)->get();

        return ['image_path' => $images->storeProductImage($request->file('image'), $store, "stores/{$store->id}/categories")['lg']];
    }

    private function urls(?Category $c = null): array
    {
        return ['index' => route('admin.categories.index'), 'save' => $c ? route('admin.categories.update', $c->id) : route('admin.categories.store'), 'destroy' => $c ? route('admin.categories.destroy', $c->id) : null,
            'edit' => $c ? route('admin.categories.edit', $c->id) : null, 'shop' => $c?->is_active ? route('store.category', $c->slug) : null];
    }

    private function validated(Request $request, ?Category $self = null): array
    {
        $allowed = array_column($this->parents($self), 'id');

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            // Allowed list = this store's categories minus itself and its descendants (no cycles, no foreign stores).
            'parent_id' => ['nullable', 'integer', Rule::in($allowed)],
            'sort' => ['required', 'integer', 'min:-1000000', 'max:1000000'],
            'is_active' => ['boolean'],
        ]) + ['is_active' => $request->boolean('is_active', true)];
    }

    /** @return list<array{id:int,name:string}> */
    private function parents(?Category $self = null): array
    {
        $all = Category::orderBy('name')->get(['id', 'name', 'parent_id']);
        $excluded = [];
        if ($self) {
            $excluded = [$self->id];
            do { // grow the set until no more descendants join it
                $before = count($excluded);
                foreach ($all as $c) {
                    if (in_array($c->parent_id, $excluded, true)) {
                        $excluded[] = $c->id;
                    }
                }
                $excluded = array_values(array_unique($excluded));
            } while (count($excluded) > $before);
        }

        return $all->reject(fn ($c) => in_array($c->id, $excluded, true))->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values()->all();
    }
}
