<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('platform.login_title') }}</title>
</head>
<body>
    <h1>{{ __('platform.login_title') }}</h1>
    <form method="POST" action="{{ route('platform.login') }}">
        @csrf
        <p>
            <label>{{ __('platform.email') }} <input type="email" name="email" value="{{ old('email') }}" maxlength="255" required></label>
            @error('email')<br><span role="alert">{{ $message }}</span>@enderror
        </p>
        <p>
            <label>{{ __('platform.password') }} <input type="password" name="password" maxlength="255" required></label>
            @error('password')<br><span role="alert">{{ $message }}</span>@enderror
        </p>
        <button type="submit">{{ __('platform.sign_in') }}</button>
    </form>
</body>
</html>
