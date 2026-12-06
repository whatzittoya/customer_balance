@if (session('ok'))
    <div class="flash">{{ session('ok') }}</div>
@endif
@if (session('err'))
    <div class="flash err">{{ session('err') }}</div>
@endif
