<!DOCTYPE html>
<html lang="en">
<head>
    @include('demo._head')
    <meta name="robots" content="noindex">
    <title>{{ $store ? __('platform.edit_store') : __('platform.new_store') }} · GaMaWorks</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
</head>
<body class="site platform">
@include('demo._brand')
<main id="main" class="wrap page">
    <form method="POST" action="{{ $store ? route('platform.stores.update', ['ref' => $store->ref_code]) : route('platform.stores.store') }}" class="sheet plat-login">
        @csrf
        @if ($store) @method('PUT') @endif
        <h1>{{ $store ? __('platform.edit_store').' '.$store->ref_code : __('platform.new_store') }}</h1>
        <p>
            <label class="field-label" for="plat-name">{{ __('platform.name') }}</label>
            <input id="plat-name" class="input @error('name') is-invalid @enderror" type="text" name="name" value="{{ old('name', $store?->name) }}" maxlength="120" required>
            @error('name')<span class="error" role="alert">{{ $message }}</span>@enderror
        </p>
        <p>
            <label class="field-label" for="plat-tag">{{ __('platform.tag') }}</label>
            <input id="plat-tag" class="input @error('tag') is-invalid @enderror" type="text" name="tag" value="{{ old('tag', $store?->prospect_tag) }}" maxlength="64" aria-describedby="plat-tag-hint">
            <span id="plat-tag-hint" class="hint">{{ __('platform.tag_hint') }}</span>
            @error('tag')<span class="error" role="alert">{{ $message }}</span>@enderror
        </p>
        <p>
            <label class="field-label" for="plat-keep">{{ __('platform.keep_until') }}</label>
            <input id="plat-keep" class="input @error('keep_until') is-invalid @enderror" type="date" name="keep_until" value="{{ old('keep_until', $keepUntil) }}" aria-describedby="plat-keep-hint">
            <span id="plat-keep-hint" class="hint">{{ __('platform.keep_until_hint', ['hours' => config('store.demo.ttl_hours')]) }}</span>
            @error('keep_until')<span class="error" role="alert">{{ $message }}</span>@enderror
        </p>
        @unless ($store)
            <p>
                <label><input type="hidden" name="empty" value="0"><input type="checkbox" name="empty" value="1" @checked(old('empty'))> {{ __('platform.empty_catalog') }}</label>
            </p>
        @endunless
        <button type="submit" class="btn btn-ink btn-wide">{{ __('platform.save') }}</button>
        <a href="{{ route('platform.index') }}" class="link">{{ __('platform.cancel') }}</a>
    </form>
</main>
</body>
</html>
