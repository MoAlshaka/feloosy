<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ __('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='26' fill='%232DD4BF'/><text x='50' y='68' font-size='54' text-anchor='middle' fill='%2304231F' font-family='sans-serif' font-weight='bold'>ف</text></svg>">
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
