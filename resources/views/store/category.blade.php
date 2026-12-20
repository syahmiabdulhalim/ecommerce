@extends('store.layouts.app')
@section('title', $category->name.' - '.$store->name)
@section('description', $category->description)
@section('content')
    <div class="wrap page">
        <h1 class="page-head">{{ $category->name }}</h1>
        @if ($products->isEmpty() && ! request()->query())
            @include('store.partials.empty-state', ['icon' => 'package', 'title' => __('store.category_empty_title', ['name' => $category->name]), 'title_class' => 'empty__title--s', 'hint' => __('store.category_empty_ask_whatsapp'), 'action_url' => route('store.home'), 'action_label' => __('store.back_home')])
        @else
            @include('store.partials.listing', ['action' => route('store.category', $category->slug)])
        @endif
    </div>
@endsection
