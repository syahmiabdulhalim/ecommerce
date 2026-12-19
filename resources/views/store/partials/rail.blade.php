{{-- Needs $title and $products; optional $autoplay (home's Popular only): compact cards in a row that scrolls sideways. The arrow buttons and arrow keys come
     from main.js; with JS off the row still scrolls and swipes. --}}
<div class="rail" data-rail @if ($autoplay ?? false) data-autoplay @endif>
    <div class="rail__head">
        <h2 class="sect-head">{{ $title }}</h2>
        <div class="rail__nav" data-rail-nav hidden>
            @if ($autoplay ?? false)
                <button type="button" class="btn btn-2 icon-btn" data-rail-pause aria-pressed="false" aria-label="{{ __('store.rail_pause') }}" title="{{ __('store.rail_pause') }}" hidden><x-icon name="pause" /></button>
            @endif
            <button type="button" class="btn btn-2 icon-btn" aria-label="{{ __('store.rail_prev') }}" title="{{ __('store.rail_prev') }}"><x-icon name="chevron-left" /></button>
            <button type="button" class="btn btn-2 icon-btn" aria-label="{{ __('store.rail_next') }}" title="{{ __('store.rail_next') }}"><x-icon name="chevron-right" /></button>
        </div>
    </div>
    <div class="shelf shelf--compact" tabindex="0" role="region" aria-label="{{ $title }}">
        @foreach ($products as $product)@include('store.partials.product-card', ['compact' => true])@endforeach
    </div>
</div>
