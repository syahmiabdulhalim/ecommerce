@extends('store.layouts.app')
@section('title', ($q = trim(request('q', ''))) !== '' ? $q.' - '.$store->name : __('store.search').' - '.$store->name)
@section('content')
    <div class="wrap page">
        <div class="search-head">
            <h1 class="page-head page-head--s">{{ $q !== '' ? __('store.search_results_for', ['q' => $q]) : __('store.search') }}</h1>
            <p class="label">{{ trans_choice('store.results_count', $products->total(), ['count' => $products->total()]) }}</p>
        </div>
        @include('store.partials.listing', ['action' => route('store.search'), 'count_shown' => true])
    </div>
@endsection
