@php
    $isEdit = $transaction->exists;
    $currentType = old('type', $transaction->type ?? 'expense');
    $currentAccount = old('account_id', $transaction->account_id);
    $currentCategory = old('category_id', $transaction->category_id);
    $amountValue = old('amount', $isEdit ? money_input($transaction->amount_minor, $transaction->currency_code) : '');
@endphp

<form method="POST" action="{{ $isEdit ? route('transactions.update', $transaction->id) : route('transactions.store') }}">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="segmented" style="margin-bottom: 18px">
        @foreach(['expense', 'income', 'transfer'] as $type)
            <input type="radio" id="type-{{ $type }}" name="type" value="{{ $type }}"
                   {{ $currentType === $type ? 'checked' : '' }}>
            <label for="type-{{ $type }}" data-tone="{{ $type }}">
                <x-icon :name="$type === 'income' ? 'trend-up' : ($type === 'expense' ? 'trend-down' : 'transfer')" :size="14" />
                {{ __('transactions.'.$type) }}
            </label>
        @endforeach
    </div>

    <div class="form-grid">
        <div class="field">
            <label for="amount">{{ __('transactions.amount') }}</label>
            <input id="amount" type="text" name="amount" value="{{ $amountValue }}" data-amount required
                   placeholder="0.00" autocomplete="off" style="font-size: 20px; font-weight: 700">
            @error('amount')<span class="error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="account_id">{{ __('transactions.account') }}</label>
            <select id="account_id" name="account_id" required>
                @foreach($accounts as $account)
                    <option value="{{ $account->id }}" {{ (string) $currentAccount === (string) $account->id ? 'selected' : '' }}>
                        {{ $account->name }} · {{ strtoupper($account->currency_code) }}
                    </option>
                @endforeach
            </select>
            @error('account_id')<span class="error">{{ $message }}</span>@enderror
        </div>

        <div class="field" data-type-only="transfer">
            <label for="transfer_account_id">{{ __('transactions.to_account') }}</label>
            <select id="transfer_account_id" name="transfer_account_id">
                @foreach($accounts as $account)
                    <option value="{{ $account->id }}" {{ (string) old('transfer_account_id', $transaction->transfer_account_id) === (string) $account->id ? 'selected' : '' }}>
                        {{ $account->name }} · {{ strtoupper($account->currency_code) }}
                    </option>
                @endforeach
            </select>
            @error('transfer_account_id')<span class="error">{{ $message }}</span>@enderror
        </div>

        <div class="field" data-type-only="transfer">
            <label for="transfer_amount">{{ __('transactions.transfer_amount') }}</label>
            <input id="transfer_amount" type="text" name="transfer_amount" data-amount
                   value="{{ old('transfer_amount', $isEdit && $transaction->transfer_amount_minor !== null ? money_input($transaction->transfer_amount_minor, $transaction->transfer_currency_code) : '') }}"
                   placeholder="{{ __('common.optional') }}">
            <span class="hint">{{ __('transactions.converted_hint') }}</span>
        </div>

        <div class="field">
            <label for="occurred_on">{{ __('transactions.date') }}</label>
            <input id="occurred_on" type="text" dir="ltr" inputmode="numeric" placeholder="dd/mm/yyyy" data-date name="occurred_on" required
                   value="{{ \App\Support\Dates::toInput(old('occurred_on', $isEdit ? $transaction->occurred_on : now())) }}">
            @error('occurred_on')<span class="error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="note">{{ __('transactions.note') }}</label>
            <input id="note" type="text" name="note" value="{{ old('note', $transaction->note) }}"
                   placeholder="{{ __('common.note_placeholder') }}" maxlength="255">
            @error('note')<span class="error">{{ $message }}</span>@enderror
        </div>
    </div>

    <div class="field" data-type-only="income,expense">
        <label>{{ __('transactions.category') }}</label>
        <div class="cat-grid">
            @foreach($categories as $category)
                <div class="cat-option" data-category-type="{{ $category->type }}">
                    <input type="radio" id="cat-{{ $category->id }}" name="category_id" value="{{ $category->id }}"
                           {{ (string) $currentCategory === (string) $category->id ? 'checked' : '' }}>
                    <label for="cat-{{ $category->id }}">
                        <span class="cat-dot" style="background: {{ $category->color }}"></span>
                        {{ $category->label() }}
                    </label>
                </div>
            @endforeach
        </div>
        @error('category_id')<span class="error">{{ $message }}</span>@enderror
    </div>

    <div class="row mt-16" style="gap: 10px">
        <button type="submit" class="btn btn-primary">
            <x-icon name="check" :size="16" /> {{ $isEdit ? __('common.save') : __('common.add') }}
        </button>
        <a href="{{ route('transactions.index') }}" class="btn btn-ghost">{{ __('common.cancel') }}</a>
        @if($isEdit)
            <button type="submit" form="delete-transaction" class="btn btn-danger" style="margin-inline-start: auto">
                <x-icon name="x" :size="15" /> {{ __('common.delete') }}
            </button>
        @endif
    </div>
</form>

@if($isEdit)
    <form id="delete-transaction" method="POST" action="{{ route('transactions.destroy', $transaction->id) }}"
          data-confirm="{{ __('transactions.delete_confirm') }}">
        @csrf
        @method('DELETE')
    </form>
@endif
