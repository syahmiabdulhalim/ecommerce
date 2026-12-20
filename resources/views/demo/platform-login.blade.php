<!DOCTYPE html>
<html lang="en">
<head>
    @include('demo._head')
    <meta name="robots" content="noindex">
    <title>{{ __('platform.login_title') }} · GaMaWorks</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
</head>
<body class="site platform">
@include('demo._brand')
<main id="main" class="wrap page">
    <form method="POST" action="{{ route('platform.login') }}" class="sheet plat-login">
        @csrf
        <h1>{{ __('platform.login_title') }}</h1>
        <p>
            <label class="field-label" for="plat-email">{{ __('platform.email') }}</label>
            <input id="plat-email" class="input @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="username" required>
            @error('email')<span class="error" role="alert">{{ $message }}</span>@enderror
        </p>
        <p>
            <label class="field-label" for="plat-password">{{ __('platform.password') }}</label>
            <input id="plat-password" class="input @error('password') is-invalid @enderror" type="password" name="password" maxlength="255" autocomplete="current-password" required>
            @error('password')<span class="error" role="alert">{{ $message }}</span>@enderror
        </p>
        <button type="submit" class="btn btn-ink btn-wide">{{ __('platform.sign_in') }}</button>
    </form>
</main>
</body>
</html>
