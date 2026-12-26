@extends('layouts.guest')

@section('title', __('auth.login'))

@section('content')
    <div class="auth-card">
        <div class="auth-head">
            <div class="brand-mark">ف</div>
            <div class="auth-title">{{ __('auth.login') }}</div>
            <div class="auth-sub">{{ __('auth.login_subtitle') }}</div>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <div class="field">
                <label for="email">{{ __('auth.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" dir="ltr">
                @error('email')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="password">{{ __('auth.password') }}</label>
                <div class="pw-wrap">
                    <input id="password" type="password" name="password" required autocomplete="current-password" dir="ltr">
                    <button type="button" class="pw-toggle" data-pw-toggle="password" aria-label="Show password">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
                @error('password')<span class="error">{{ $message }}</span>@enderror
            </div>
            <label class="check" style="margin-bottom: 16px">
                <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                {{ __('auth.remember') }}
            </label>
            <button type="submit" class="btn btn-primary btn-block">{{ __('auth.login') }}</button>
        </form>

        <div class="auth-foot">
            @if (config('feloosy.registration_open'))
                {{ __('auth.no_account') }} <a class="link" href="{{ route('register') }}">{{ __('auth.register') }}</a>
            @endif
        </div>
    </div>
@endsection
