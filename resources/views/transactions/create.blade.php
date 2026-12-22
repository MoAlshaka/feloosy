@extends('layouts.app')

@section('title', __('transactions.new'))
@section('subtitle', __('transactions.new_hint'))

@section('content')
    <div class="grid cols-3">
        <div class="card span-2">
            @include('transactions._form', ['transaction' => $transaction])
        </div>
        <div class="card">
            <div class="row-between" style="margin-bottom: 12px">
                <div class="card-title">{{ __('nav.accounts') }}</div>
                <a href="{{ route('accounts.index') }}" class="btn btn-sm btn-primary">
                    <x-icon name="plus" :size="14" /> {{ __('accounts.new') }}
                </a>
            </div>
            @if($accounts->isEmpty())
                <div class="flash flash-error" style="margin-bottom: 12px">
                    <x-icon name="alert" :size="16" />
                    <span>{{ app()->getLocale() === 'ar' ? 'مفيش حسابات لسه — ضيف حساب الأول عشان تسجّل عليه الحركات.' : 'No accounts yet — add an account first to record transactions.' }}</span>
                </div>
            @else
                <div class="list">
                    @foreach($accounts as $account)
                        <div class="list-item">
                            <span class="tx-icon" style="color: {{ $account->color }}; background: {{ $account->color }}1A">
                                <x-icon :name="$account->icon === 'cash' ? 'wallet' : $account->icon" :size="15" />
                            </span>
                            <div class="grow">
                                <div class="list-title">{{ $account->name }}</div>
                                <div class="list-sub">{{ __('accounts.types.'.$account->type) }} · {{ strtoupper($account->currency_code) }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
            <div class="divider"></div>
            <div class="small muted">{{ __('accounts.currency_hint') }}</div>
        </div>
    </div>
@endsection
