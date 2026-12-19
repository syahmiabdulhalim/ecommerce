@extends('store.layouts.app')
@section('title', $category->name.' - '.$store->name)
@section('description', $category->description)
@section('content')
    <h1 class="mb-3 text-xl font-bold">{{ $category->name }}</h1>
    @if ($products->isEmpty() && ! request()->query())
        @include('store.partials.empty-state', ['title' => __('store.category_empty_ask_whatsapp'), 'hint' => __('store.no_results_suggestion'), 'action_url' => route('store.home'), 'action_label' => __('store.back_home')])
    @else
        @include('store.partials.listing', ['action' => route('store.category', $category->slug)])
    @endif
@endsection
