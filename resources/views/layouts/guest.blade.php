<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ __('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <style>
        .pw-wrap { position: relative; display: flex; align-items: center; }
        .pw-wrap input { width: 100%; padding-right: 40px; }
        .pw-toggle { position: absolute; right: 8px; background: none; border: 0; color: var(--text-mute, #8A97A8); cursor: pointer; padding: 6px; display: inline-flex; align-items: center; justify-content: center; }
        .pw-toggle:hover { color: var(--text, #E6EDF3); }
    </style>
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
<script>
document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-pw-toggle]');
    if (!btn) return;
    const input = document.getElementById(btn.getAttribute('data-pw-toggle'));
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.innerHTML = show
        ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>'
        : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
});
</script>
</body>
</html>
