<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#070B10">
    <title>@yield('title', __('nav.dashboard')) · {{ __('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='26' fill='%232DD4BF'/><text x='50' y='68' font-size='54' text-anchor='middle' fill='%2304231F' font-family='sans-serif' font-weight='bold'>ف</text></svg>">
</head>
<body>
@php
    $user = auth()->user();
    $unread = $user->unreadNotifications()->count();
    $navGroups = [
        [
            'items' => [
                ['route' => 'dashboard', 'icon' => 'home', 'label' => __('nav.dashboard')],
                ['route' => 'transactions.index', 'icon' => 'list', 'label' => __('nav.transactions')],
                ['route' => 'accounts.index', 'icon' => 'wallet', 'label' => __('nav.accounts')],
            ],
        ],
        [
            'title' => __('nav.group_planning'),
            'items' => [
                ['route' => 'budgets.index', 'icon' => 'chart', 'label' => __('nav.budgets')],
                ['route' => 'goals.index', 'icon' => 'target', 'label' => __('nav.goals')],
                ['route' => 'debts.index', 'icon' => 'card', 'label' => __('nav.debts')],
                ['route' => 'bills.index', 'icon' => 'receipt', 'label' => __('nav.bills')],
            ],
        ],
        [
            'title' => __('nav.group_insights'),
            'items' => [
                ['route' => 'reports.index', 'icon' => 'trend-up', 'label' => __('nav.reports')],
                ['route' => 'categories.index', 'icon' => 'tags', 'label' => __('nav.categories')],
                ['route' => 'settings.index', 'icon' => 'settings', 'label' => __('nav.settings')],
            ],
        ],
    ];
@endphp
<div class="app">
    <aside class="sidebar">
        <a href="{{ route('dashboard') }}" class="brand">
            <span class="brand-mark">ف</span>
            <span>
                <span class="brand-name">{{ __('app.name') }}</span>
                <span class="brand-tag">{{ __('app.tagline') }}</span>
            </span>
        </a>

        @foreach($navGroups as $group)
            @if(!empty($group['title']))
                <div class="nav-section">{{ $group['title'] }}</div>
            @endif
            @foreach($group['items'] as $item)
                <a href="{{ route($item['route']) }}"
                   class="nav-link {{ request()->routeIs($item['route']) || request()->routeIs(str_replace('.index', '.*', $item['route'])) ? 'active' : '' }}">
                    <x-icon :name="$item['icon']" :size="18" />
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        @endforeach

        @if($user->isAdmin())
            <div class="nav-section">{{ __('nav.admin') }}</div>
            <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.*') ? 'active' : '' }}">
                <x-icon name="shield" :size="18" />
                <span>{{ __('nav.admin') }}</span>
            </a>
        @endif

        <div class="sidebar-footer">
            <a href="{{ route('notifications.index') }}" class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                <x-icon name="bell" :size="18" />
                <span>{{ __('nav.notifications') }}</span>
                @if($unread > 0)<span class="badge badge-primary">{{ $unread }}</span>@endif
            </a>
            <div class="user-chip">
                <span class="avatar">{{ mb_substr($user->name, 0, 1) }}</span>
                <span class="grow">
                    <span class="user-chip-name">{{ $user->name }}</span>
                    <span class="user-chip-mail">{{ $user->email }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="icon-btn" title="{{ __('auth.logout') }}" aria-label="{{ __('auth.logout') }}">
                        <x-icon name="logout" :size="16" />
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <main class="main">
        <div class="topbar">
            <div>
                <h1 class="page-title">@yield('title', __('nav.dashboard'))</h1>
                @hasSection('subtitle')
                    <p class="page-sub">@yield('subtitle')</p>
                @endif
            </div>
            <div class="topbar-actions">
                <a href="{{ route('locale', app()->getLocale() === 'ar' ? 'en' : 'ar') }}" class="pill">
                    <x-icon name="flag" :size="14" />
                    {{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}
                </a>
                <a href="{{ route('notifications.index') }}" class="icon-btn" aria-label="{{ __('nav.notifications') }}">
                    <x-icon name="bell" :size="17" />
                    @if($unread > 0)<span class="dot"></span>@endif
                </a>
                @hasSection('actions')
                    @yield('actions')
                @else
                    <a href="{{ route('transactions.create') }}" class="btn btn-primary">
                        <x-icon name="plus" :size="16" /> {{ __('dashboard.add_transaction') }}
                    </a>
                @endif
            </div>
        </div>

        @include('partials.flash')

        @yield('content')
    </main>
</div>

<nav class="bottom-nav">
    <a href="{{ route('dashboard') }}" class="bottom-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <x-icon name="home" :size="20" /><span>{{ __('nav.dashboard') }}</span>
    </a>
    <a href="{{ route('transactions.index') }}" class="bottom-link {{ request()->routeIs('transactions.*') ? 'active' : '' }}">
        <x-icon name="list" :size="20" /><span>{{ __('nav.transactions') }}</span>
    </a>
    <a href="{{ route('transactions.create') }}" class="bottom-fab" aria-label="{{ __('dashboard.add_transaction') }}">
        <x-icon name="plus" :size="22" />
    </a>
    <a href="{{ route('budgets.index') }}" class="bottom-link {{ request()->routeIs('budgets.*') ? 'active' : '' }}">
        <x-icon name="chart" :size="20" /><span>{{ __('nav.budgets') }}</span>
    </a>
    <a href="{{ route('settings.index') }}" class="bottom-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
        <x-icon name="settings" :size="20" /><span>{{ __('nav.settings') }}</span>
    </a>
</nav>

<script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
