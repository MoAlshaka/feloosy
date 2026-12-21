@extends('layouts.app')

@section('title', $debt->counterparty)
@section('subtitle', __('debts.'.$debt->direction).' · '.money($debt->total_minor, $debt->currency_code))

@section('actions')
    <a href="{{ route('debts.index') }}" class="btn btn-ghost">
        <x-icon name="arrow-{{ is_rtl() ? 'right' : 'left' }}" :size="15" /> {{ __('common.back') }}
    </a>
@endsection

@section('content')
    @php
        $paid = $debt->installments->whereNotNull('paid_at')->sum('amount_minor');
        $remaining = $debt->total_minor - $paid;
    @endphp

    <div class="grid cols-3">
        <div class="card">
            <div class="stat-label">{{ __('debts.total') }}</div>
            <div class="stat-value sm">{{ money($debt->total_minor, $debt->currency_code) }}</div>
        </div>
        <div class="card">
            <div class="stat-label">{{ __('debts.paid') }}</div>
            <div class="stat-value sm pos">{{ money($paid, $debt->currency_code) }}</div>
        </div>
        <div class="card">
            <div class="stat-label">{{ __('debts.remaining') }}</div>
            <div class="stat-value sm">{{ money($remaining, $debt->currency_code) }}</div>
        </div>
    </div>

    <div class="card flush mt-16">
        <div class="row-between" style="padding: 16px 18px 10px">
            <div class="card-title">{{ __('debts.schedule') }}</div>
            <span class="badge">{{ $debt->installments->count() }}</span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('debts.due_date') }}</th>
                    <th class="num">{{ __('common.amount') }}</th>
                    <th>{{ __('common.status') }}</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @foreach($debt->installments as $installment)
                    <tr>
                        <td class="muted">{{ $installment->sequence }}</td>
                        <td class="nowrap">{{ $installment->due_date->format('Y-m-d') }}</td>
                        <td class="num">{{ money($installment->amount_minor, $debt->currency_code) }}</td>
                        <td>
                            @if($installment->isPaid())
                                <span class="badge badge-ok">{{ __('debts.paid') }}</span>
                            @elseif($installment->isOverdue())
                                <span class="badge badge-danger">{{ __('debts.overdue') }}</span>
                            @else
                                <span class="badge">{{ __('debts.unpaid') }}</span>
                            @endif
                        </td>
                        <td class="right">
                            @if($installment->isPaid())
                                <form method="POST" action="{{ route('debts.unpay', $installment->id) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-ghost">{{ __('common.cancel') }}</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('debts.pay', $installment->id) }}" class="row" style="gap: 8px; justify-content: flex-end">
                                    @csrf
                                    <select name="account_id" style="width: auto; padding: 6px 10px; font-size: 12px">
                                        @foreach($accounts as $account)
                                            <option value="{{ $account->id }}">{{ $account->name }}</option>
                                        @endforeach
                                    </select>
                                    <label class="check tiny" style="gap: 5px">
                                        <input type="checkbox" name="create_transaction" value="1" checked>
                                        {{ __('debts.create_transaction') }}
                                    </label>
                                    <button class="btn btn-sm btn-primary">{{ __('debts.pay') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <form method="POST" action="{{ route('debts.destroy', $debt->id) }}" data-confirm="{{ __('common.confirm_delete') }}" class="mt-16">
        @csrf
        @method('DELETE')
        <button class="btn btn-danger">{{ __('common.delete') }}</button>
    </form>
@endsection
