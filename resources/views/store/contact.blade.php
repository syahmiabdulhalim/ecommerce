@extends('store.layouts.app')
@section('title', __('pages.contact_title').' - '.$store->name)
@section('content')
    <div class="wrap page">
    <div class="product">
    <div class="product__media">
    <h1 class="page-head">{{ $page->title ?? __('pages.contact_title') }}</h1>
    @if ($page)<div class="prose">{!! \Illuminate\Support\Str::markdown($page->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>@endif
    </div>
    <dl class="dl-rows product__info">
        @if ($settings->address)<div><dt>{{ __('pages.address') }}</dt><dd>{{ $settings->address }}</dd></div>@endif
        @if ($settings->plus_code)<div><dt>{{ __('pages.plus_code') }}</dt><dd>{{ $settings->plus_code }}</dd></div>@endif
        @if ($settings->phone)<div><dt>{{ __('pages.phone') }}</dt><dd><a href="tel:{{ $settings->phone }}" class="link">{{ $settings->phone }}</a></dd></div>@endif
        @if ($settings->whatsapp_number)<div><dt>{{ __('pages.whatsapp') }}</dt><dd><a href="{{ \App\Services\WhatsApp::link($settings->whatsapp_number, __('store.shop_question_text', ['shop' => $store->name])) }}" rel="noopener" class="link">{{ __('pages.whatsapp_chat') }}</a></dd></div>@endif
        @if ($settings->email)<div><dt>{{ __('pages.email') }}</dt><dd><a href="mailto:{{ $settings->email }}" class="link">{{ $settings->email }}</a></dd></div>@endif
        @if ($settings->opening_hours)<div><dt>{{ __('pages.hours') }}</dt><dd class="whitespace-pre-line">{{ $settings->opening_hours }}</dd></div>@endif
    </dl>
    </div>
    </div>
@endsection
