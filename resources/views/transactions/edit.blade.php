@extends('layouts.app')

@section('title', __('transactions.edit'))

@section('content')
    <div class="card" style="max-width: 820px">
        @include('transactions._form', ['transaction' => $transaction])
    </div>
@endsection
