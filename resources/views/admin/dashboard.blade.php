@extends('layouts.app')

@section('title', __('admin.title'))

@section('content')
    <div class="grid cols-4">
        <div class="card">
            <div class="stat-label">{{ __('admin.total_users') }}</div>
            <div class="stat-value sm">{{ number_format($stats['users']) }}</div>
            <div class="tiny mute mt-8">{{ __('admin.suspended_count') }}: {{ $stats['suspended'] }}</div>
        </div>
        <div class="card">
            <div class="stat-label">{{ __('admin.active_last_7') }}</div>
            <div class="stat-value sm">{{ number_format($stats['active_last_7']) }}</div>
            <div class="tiny mute mt-8">{{ __('admin.active') }}: {{ $stats['active_users'] }}</div>
        </div>
        <div class="card">
            <div class="stat-label">{{ __('admin.total_transactions') }}</div>
            <div class="stat-value sm">{{ number_format($stats['transactions']) }}</div>
        </div>
        <div class="card">
            <div class="stat-label">{{ __('admin.total_accounts') }}</div>
            <div class="stat-value sm">{{ number_format($stats['accounts']) }}</div>
        </div>
    </div>

    <div class="card flush mt-16">
        <div class="row-between wrap" style="padding: 16px 18px 10px">
            <div class="card-title">{{ __('admin.users') }}</div>
            <form method="GET" action="{{ route('admin.dashboard') }}" class="row" style="gap: 8px">
                <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('admin.search') }}" style="width: 220px">
                <button class="btn btn-sm btn-soft">{{ __('common.search') }}</button>
            </form>
        </div>

        @if($users->isEmpty())
            <x-empty-state icon="user" :text="__('admin.no_users')" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th>{{ __('common.name') }}</th>
                        <th>{{ __('admin.plan') }}</th>
                        <th>{{ __('admin.status') }}</th>
                        <th class="num">{{ __('admin.accounts') }}</th>
                        <th class="num">{{ __('admin.transactions') }}</th>
                        <th>{{ __('admin.last_active') }}</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($users as $user)
                        <tr>
                            <td>
                                <div class="list-title">{{ $user->name }}</div>
                                <div class="list-sub">{{ $user->email }}</div>
                            </td>
                            <td><span class="badge">{{ $user->plan }}</span></td>
                            <td>
                                <span class="badge {{ $user->status === 'active' ? 'badge-ok' : 'badge-danger' }}">
                                    {{ $user->status === 'active' ? __('admin.active') : __('admin.suspended') }}
                                </span>
                            </td>
                            <td class="num">{{ $user->accounts_count }}</td>
                            <td class="num">{{ $user->transactions_count }}</td>
                            <td class="small muted">{{ $user->last_active_at?->diffForHumans() ?? '—' }}</td>
                            <td class="right"><a href="{{ route('admin.user', $user->id) }}" class="btn btn-sm btn-ghost">{{ __('admin.view') }}</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{ $users->links('partials.pagination') }}
@endsection
