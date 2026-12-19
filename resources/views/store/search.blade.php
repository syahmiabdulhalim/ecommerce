@extends('store.layouts.app')
@section('title', ($q = trim(request('q', ''))) !== '' ? $q.' - '.$store->name : __('store.search').' - '.$store->name)
@section('content')
    <div class="wrap page">
        <h1 class="page-head">{{ $q !== '' ? $q : __('store.search') }}</h1>
        @include('store.partials.listing', ['action' => route('store.search')])
    </div>
@endsection
