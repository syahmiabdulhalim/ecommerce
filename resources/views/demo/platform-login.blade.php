<!DOCTYPE html>
<html lang="en">
<head>
    @include('demo._head')
    <meta name="robots" content="noindex">
    <title>{{ __('platform.login_title') }}</title>
</head>
<body class="site">
<main id="main" class="wrap page grid gap-8">
    <h1>{{ __('platform.login_title') }}</h1>
    <form method="POST" action="{{ route('platform.login') }}" class="grid max-w-md gap-6">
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
