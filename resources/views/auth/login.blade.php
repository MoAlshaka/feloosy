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
                <input id="password" type="password" name="password" required autocomplete="current-password" dir="ltr">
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
