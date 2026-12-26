@extends('layouts.guest')

@section('title', __('auth.register'))

@section('content')
    <div class="auth-card">
        <div class="auth-head">
            <div class="brand-mark">ف</div>
            <div class="auth-title">{{ __('auth.create_account') }}</div>
            <div class="auth-sub">{{ __('auth.register_subtitle') }}</div>
        </div>

        <form method="POST" action="{{ route('register.store') }}">
            @csrf
            <div class="field">
                <label for="name">{{ __('auth.name') }}</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
                @error('name')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="email">{{ __('auth.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" dir="ltr">
                @error('email')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="password">{{ __('auth.password') }}</label>
                    <div class="pw-wrap">
                        <input id="password" type="password" name="password" required autocomplete="new-password" dir="ltr">
                        <button type="button" class="pw-toggle" data-pw-toggle="password" aria-label="Show password">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <div class="field">
                    <label for="password_confirmation">{{ __('auth.password_confirm') }}</label>
                    <div class="pw-wrap">
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" dir="ltr">
                        <button type="button" class="pw-toggle" data-pw-toggle="password_confirmation" aria-label="Show password">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
            </div>
            @error('password')<span class="error">{{ $message }}</span>@enderror
            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 8px">{{ __('auth.register') }}</button>
        </form>

        <div class="auth-foot">
            {{ __('auth.have_account') }} <a class="link" href="{{ route('login') }}">{{ __('auth.login') }}</a>
        </div>
    </div>
@endsection
