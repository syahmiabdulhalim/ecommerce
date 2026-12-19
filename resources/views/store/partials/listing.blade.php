{{-- Filter form + grid for search and category pages. $action is the form target; $categories only on search. --}}
<form action="{{ $action }}" method="get" class="mb-4 grid grid-cols-2 gap-2 rounded border border-neutral-200 bg-white p-3 text-sm sm:grid-cols-6">
    @if (isset($categories))
        <input type="hidden" name="q" value="{{ request('q') }}">
        <select name="category" aria-label="{{ __('store.all_categories') }}" class="col-span-2 rounded border border-neutral-300 px-2 py-2">
            <option value="">{{ __('store.all_categories') }}</option>
            @foreach ($categories as $c)<option value="{{ $c->slug }}" @selected(request('category') === $c->slug)>{{ $c->name }}</option>@endforeach
        </select>
    @endif
    <input type="number" min="0" name="min" value="{{ request('min') }}" placeholder="{{ __('store.min_price') }}" aria-label="{{ __('store.min_price') }}" class="rounded border border-neutral-300 px-2 py-2">
    <input type="number" min="0" name="max" value="{{ request('max') }}" placeholder="{{ __('store.max_price') }}" aria-label="{{ __('store.max_price') }}" class="rounded border border-neutral-300 px-2 py-2">
    <select name="sort" aria-label="{{ __('store.sort') }}" class="rounded border border-neutral-300 px-2 py-2">
        <option value="">{{ __('store.sort_default') }}</option>
        @foreach (\App\Services\CatalogQuery::SORTS as $s)<option value="{{ $s }}" @selected(request('sort') === $s)>{{ __('store.sort_'.$s) }}</option>@endforeach
    </select>
    <label class="flex items-center gap-2"><input type="checkbox" name="in_stock" value="1" @checked(request()->boolean('in_stock'))> {{ __('store.in_stock_only') }}</label>
    <div class="flex items-center gap-3">
        <button class="rounded bg-brand px-3 py-2 font-medium text-on-brand">{{ __('store.apply') }}</button>
        <a href="{{ $action }}" class="underline">{{ __('store.clear_filters') }}</a>
    </div>
</form>
<p class="mb-2 text-sm text-neutral-600">{{ trans_choice('store.results_count', $products->total(), ['count' => $products->total()]) }}</p>
@if ($products->isEmpty())
    @include('store.partials.empty-state', ['title' => __('store.no_results'), 'hint' => __('store.no_results_suggestion'), 'action_url' => $action, 'action_label' => __('store.clear_filters')])
@else
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
        @foreach ($products as $product)@include('store.partials.product-card')@endforeach
    </div>
    <div class="mt-4">{{ $products->links() }}</div>
@endif
