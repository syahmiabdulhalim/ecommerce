@extends('store.layouts.app')
@section('title', ($q = trim(request('q', ''))) !== '' ? $q.' - '.$store->name : __('store.search').' - '.$store->name)
@section('content')
    <h1 class="mb-3 text-xl font-bold">{{ $q !== '' ? $q : __('store.search') }}</h1>
    @include('store.partials.listing', ['action' => route('store.search')])
@endsection
