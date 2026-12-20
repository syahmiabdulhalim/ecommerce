{{-- Filter form + grid for search and category pages. $action is the form target; $categories only on search. --}}
<form action="{{ $action }}" method="get" class="filters">
    @if (isset($categories))
        <input type="hidden" name="q" value="{{ request('q') }}">
        <select name="category" aria-label="{{ __('store.all_categories') }}" class="input filters__wide">
            <option value="">{{ __('store.all_categories') }}</option>
            @foreach ($categories as $c)<option value="{{ $c->slug }}" @selected(request('category') === $c->slug)>{{ $c->name }}</option>@endforeach
        </select>
    @endif
    <input type="number" min="0" name="min" value="{{ request('min') }}" placeholder="{{ __('store.min_price') }}" aria-label="{{ __('store.min_price') }}" class="input">
    <input type="number" min="0" name="max" value="{{ request('max') }}" placeholder="{{ __('store.max_price') }}" aria-label="{{ __('store.max_price') }}" class="input">
    <select name="sort" aria-label="{{ __('store.sort') }}" class="input">
        <option value="">{{ __('store.sort_default') }}</option>
        @foreach (\App\Services\CatalogQuery::SORTS as $s)<option value="{{ $s }}" @selected(request('sort') === $s)>{{ __('store.sort_'.$s) }}</option>@endforeach
    </select>
    <label class="filters__check"><input type="checkbox" name="in_stock" value="1" class="check" @checked(request()->boolean('in_stock'))> {{ __('store.in_stock_only') }}</label>
    <div class="filters__actions">
        <button class="btn">{{ __('store.apply') }}</button>
        <a href="{{ $action }}" class="link">{{ __('store.clear_filters') }}</a>
    </div>
</form>
@unless ($count_shown ?? false)<p class="label mb-4">{{ trans_choice('store.results_count', $products->total(), ['count' => $products->total()]) }}</p>@endunless
@if ($products->isEmpty())
    @include('store.partials.empty-state', ['title' => __('store.no_results'), 'hint' => __('store.no_results_suggestion'), 'action_url' => $action, 'action_label' => __('store.clear_filters')])
@else
    <div class="grid-products">
        @foreach ($products as $product)@include('store.partials.product-card')@endforeach
    </div>
    <div class="mt-10">{{ $products->links() }}</div>
@endif
