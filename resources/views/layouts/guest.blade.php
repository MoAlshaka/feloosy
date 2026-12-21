<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ __('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
</head>
<body>
<div class="auth-shell">
    <div style="width: 100%; max-width: 430px">
        <div class="row-between" style="margin-bottom: 14px">
            <a href="{{ route('locale', app()->getLocale() === 'ar' ? 'en' : 'ar') }}" class="pill">
                <x-icon name="flag" :size="14" />
                {{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}
            </a>
        </div>
        @if($errors->any())
            <div class="flash flash-error">
                <x-icon name="alert" :size="16" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif
        @yield('content')
    </div>
</div>
</body>
</html>
