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
                    <input id="password" type="password" name="password" required autocomplete="new-password" dir="ltr">
                </div>
                <div class="field">
                    <label for="password_confirmation">{{ __('auth.password_confirm') }}</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" dir="ltr">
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
