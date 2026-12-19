@extends('store.layouts.app')
@section('title', __('pages.contact_title').' - '.$store->name)
@section('content')
    <h1 class="text-2xl font-bold">{{ $page->title ?? __('pages.contact_title') }}</h1>
    @if ($page)<div class="prose mt-3 max-w-none">{!! \Illuminate\Support\Str::markdown($page->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>@endif
    <dl class="mt-4 space-y-2">
        @if ($settings->address)<div><dt class="font-medium">{{ __('pages.address') }}</dt><dd>{{ $settings->address }}</dd></div>@endif
        @if ($settings->plus_code)<div><dt class="font-medium">{{ __('pages.plus_code') }}</dt><dd>{{ $settings->plus_code }}</dd></div>@endif
        @if ($settings->phone)<div><dt class="font-medium">{{ __('pages.phone') }}</dt><dd><a href="tel:{{ $settings->phone }}" class="underline">{{ $settings->phone }}</a></dd></div>@endif
        @if ($settings->whatsapp_number)<div><dt class="font-medium">{{ __('pages.whatsapp') }}</dt><dd><a href="{{ \App\Services\WhatsApp::link($settings->whatsapp_number, __('store.shop_question_text', ['shop' => $store->name])) }}" rel="noopener" class="underline">{{ __('pages.whatsapp_chat') }}</a></dd></div>@endif
        @if ($settings->email)<div><dt class="font-medium">{{ __('pages.email') }}</dt><dd><a href="mailto:{{ $settings->email }}" class="underline">{{ $settings->email }}</a></dd></div>@endif
        @if ($settings->opening_hours)<div><dt class="font-medium">{{ __('pages.hours') }}</dt><dd class="whitespace-pre-line">{{ $settings->opening_hours }}</dd></div>@endif
    </dl>
@endsection
