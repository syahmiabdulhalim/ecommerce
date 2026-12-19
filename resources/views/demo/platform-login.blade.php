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
<main id="main" class="wrap page grid gap-8">
    <h1>{{ __('platform.login_title') }}</h1>
    <form method="POST" action="{{ route('platform.login') }}" class="grid max-w-md gap-5">
        @csrf
        <p>
            <label class="field-label">{{ __('platform.email') }} <input class="input" type="email" name="email" value="{{ old('email') }}" maxlength="255" required></label>
            @error('email')<br><span role="alert">{{ $message }}</span>@enderror
        </p>
        <p>
            <label class="field-label">{{ __('platform.password') }} <input class="input" type="password" name="password" maxlength="255" required></label>
            @error('password')<br><span role="alert">{{ $message }}</span>@enderror
        </p>
        <button type="submit" class="btn btn-ink">{{ __('platform.sign_in') }}</button>
    </form>
</main>
</body>
</html>
