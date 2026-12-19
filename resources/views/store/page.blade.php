@extends('store.layouts.app')
@section('title', $page->title.' - '.$store->name)
@section('content')
    <h1 class="text-2xl font-bold">{{ $page->title }}</h1>
    <div class="prose mt-3 max-w-none">{!! \Illuminate\Support\Str::markdown($page->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
@endsection
