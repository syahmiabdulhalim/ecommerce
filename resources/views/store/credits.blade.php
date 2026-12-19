@extends('store.layouts.app')
@section('title', __('pages.credits_title').' - '.$store->name)
@section('content')
    <div class="wrap page">
        <h1 class="page-head">{{ __('pages.credits_title') }}</h1>
        <p class="lead mb-8">{{ __('pages.credits_intro') }}</p>
        <div class="sheet overflow-x-auto">
            <table class="plain-table">
                <thead><tr><th scope="col">{{ __('pages.credits_photo') }}</th><th scope="col">{{ __('pages.credits_author') }}</th><th scope="col">{{ __('pages.credits_licence') }}</th><th scope="col">{{ __('pages.credits_source') }}</th></tr></thead>
                <tbody>
                    @foreach ($credits as $c)
                        <tr>
                            <td>{{ $c['subject'] }}</td>
                            <td>{{ $c['author'] }}</td>
                            <td>@if ($c['licence_url'])<a href="{{ $c['licence_url'] }}" class="link" rel="license noopener">{{ $c['licence'] }}</a>@else{{ $c['licence'] }}@endif</td>
                            <td><a href="{{ $c['source'] }}" class="link" rel="noopener">{{ __('pages.credits_source_link') }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
