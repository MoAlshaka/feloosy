@extends('layouts.app')

@section('title', __('transactions.new'))
@section('subtitle', __('transactions.new_hint'))

@section('content')
    <div class="grid cols-3">
        <div class="card span-2">
            @include('transactions._form', ['transaction' => $transaction])
        </div>
        <div class="card">
            <div class="card-title" style="margin-bottom: 12px">{{ __('nav.accounts') }}</div>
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
            <div class="divider"></div>
            <div class="small muted">{{ __('accounts.currency_hint') }}</div>
        </div>
    </div>
@endsection
