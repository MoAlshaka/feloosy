@if(session('status'))
    <div class="flash">
        <x-icon name="check" :size="16" />
        <span>{{ session('status') }}</span>
    </div>
@endif

@if($errors->any())
    <div class="flash flash-error">
        <x-icon name="alert" :size="16" />
        <span>{{ $errors->first() }}</span>
    </div>
@endif
