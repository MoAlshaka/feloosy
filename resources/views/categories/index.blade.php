@extends('layouts.app')

@section('title', __('categories.title'))

@section('content')
    <div class="grid cols-3">
        @foreach(['expense', 'income'] as $type)
            <div class="card">
                <div class="card-head">
                    <div class="card-title">{{ __('transactions.'.$type) }}</div>
                    <span class="badge">{{ $categories->where('type', $type)->count() }}</span>
                </div>
                <div class="list">
                    @foreach($categories->where('type', $type) as $category)
                        <div class="list-item">
                            <span class="tx-icon" style="color: {{ $category->color }}; background: {{ $category->color }}1F">
                                <x-icon :name="$category->icon" :size="15" />
                            </span>
                            <div class="grow">
                                <div class="list-title">{{ $category->label() }}</div>
                                <div class="list-sub">{{ __('categories.usage', ['count' => $category->transactions_count]) }}</div>
                            </div>
                            <form method="POST" action="{{ route('categories.destroy', $category->id) }}" data-confirm="{{ __('common.confirm_delete') }}">
                                @csrf
                                @method('DELETE')
                                <button class="icon-btn" style="width: 30px; height: 30px" aria-label="{{ __('common.delete') }}">
                                    <x-icon name="x" :size="14" />
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        <div class="stack">
            <details class="panel" open>
                <summary><x-icon name="plus" :size="16" /> {{ __('categories.new') }}</summary>
                <div class="panel-body">
                    <form method="POST" action="{{ route('categories.store') }}">
                        @csrf
                        <div class="field">
                            <label for="name_ar">{{ __('categories.name_ar') }}</label>
                            <input id="name_ar" type="text" name="name_ar" required>
                        </div>
                        <div class="field">
                            <label for="name_en">{{ __('categories.name_en') }} <span class="mute">({{ __('common.optional') }})</span></label>
                            <input id="name_en" type="text" name="name_en" dir="ltr">
                        </div>
                        <div class="form-grid">
                            <div class="field">
                                <label for="cat_type">{{ __('categories.type') }}</label>
                                <select id="cat_type" name="type">
                                    <option value="expense">{{ __('transactions.expense') }}</option>
                                    <option value="income">{{ __('transactions.income') }}</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="color">{{ __('categories.color') }}</label>
                                <select id="color" name="color">
                                    @foreach(['#2DD4BF', '#F97316', '#38BDF8', '#A78BFA', '#F472B6', '#FBBF24', '#34D399', '#FB7185', '#94A3B8'] as $color)
                                        <option value="{{ $color }}">{{ $color }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="field">
                            <label for="icon">{{ __('categories.icon') }}</label>
                            <select id="icon" name="icon">
                                @foreach(['tag' => 'tag', 'food' => 'food', 'car' => 'car', 'bolt' => 'bolt', 'house' => 'house', 'heart' => 'heart', 'sparkles' => 'sparkles', 'book' => 'book', 'bag' => 'bag', 'briefcase' => 'briefcase', 'laptop' => 'laptop', 'gift' => 'gift', 'coins' => 'coins'] as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button class="btn btn-primary btn-block">{{ __('common.add') }}</button>
                    </form>
                </div>
            </details>

            <div class="card">
                <div class="small muted">{{ __('transactions.new_hint') }}</div>
            </div>
        </div>
    </div>
@endsection
