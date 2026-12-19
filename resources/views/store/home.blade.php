@extends('store.layouts.app')
@section('content')
    @if ($creds = session('demo_credentials'))
        <div>
            <h2>{{ __('store.demo_welcome_title') }}</h2>
            <p>{{ __('store.demo_welcome_login', $creds) }}</p>
            <p>{{ __('store.demo_welcome_cart') }}</p>
            <p><a href="{{ route('admin.home') }}">{{ __('store.demo_welcome_admin') }}</a></p>
        </div>
    @endif
    <h1>{{ $store->name }}</h1>
@endsection
