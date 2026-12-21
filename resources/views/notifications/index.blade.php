@extends('layouts.app')

@section('title', __('notifications.title'))

@section('actions')
    <form method="POST" action="{{ route('notifications.read-all') }}">
        @csrf
        <button class="btn btn-soft">
            <x-icon name="check" :size="15" /> {{ __('notifications.mark_all_read') }}
        </button>
    </form>
@endsection

@section('content')
    <div class="card flush">
        @if($notifications->isEmpty())
            <x-empty-state icon="bell" :text="__('notifications.empty')" />
        @else
            <div class="list" style="padding: 6px 18px">
                @foreach($notifications as $notification)
                    <div class="list-item">
                        <span class="tx-icon" style="color: {{ $notification->read_at ? 'var(--text-mute)' : 'var(--gold)' }}; background: {{ $notification->read_at ? 'var(--surface-3)' : 'var(--gold-soft)' }}">
                            <x-icon name="bell" :size="15" />
                        </span>
                        <div class="grow">
                            <div class="list-title">{{ $notification->data['title'] ?? '' }}</div>
                            <div class="list-sub">{{ $notification->data['body'] ?? '' }}</div>
                        </div>
                        <div class="right">
                            <div class="tiny mute">{{ $notification->created_at?->diffForHumans() }}</div>
                            @if(! $notification->read_at)
                                <span class="badge badge-gold tiny">{{ __('notifications.unread') }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{ $notifications->links('partials.pagination') }}
@endsection
