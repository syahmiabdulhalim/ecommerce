@extends('store.layouts.app')
@section('title', $page->title.' - '.$store->name)
@section('content')
    <div class="wrap page">
    <h1 class="page-head">{{ $page->title }}</h1>
    <div class="prose">{!! \Illuminate\Support\Str::markdown($page->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
    </div>
@endsection
