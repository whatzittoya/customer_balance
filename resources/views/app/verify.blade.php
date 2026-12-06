@extends('layouts.app', ['title' => 'Enter code', 'header' => 'none'])
@section('content')
<div class="auth">
    <div class="logo"><div class="ph">@include('app._icon', ['n' => 'mail', 'size' => 36])</div></div>
    @if ($masked !== '')
        <h2>Check your e-mail</h2>
        <p class="sub">Hi {{ $name }}, we sent a 6-digit code to<br><strong>{{ $masked }}</strong>.<br>No e-mail yet? Ask our staff for the code.</p>
    @else
        <h2>Ask our staff</h2>
        <p class="sub">Hi {{ $name }}, your 6-digit code is ready.<br>Our staff can see it — ask them at the counter.</p>
    @endif
    @include('app._flash')
    <form method="post" action="{{ route('app.verify') }}">
        @csrf
        <label class="field"><span class="center">Code</span>
            <input class="otp" type="text" name="otp" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" required autofocus>
        </label>
        <button class="btn" type="submit">Sign in</button>
    </form>
    <form method="post" action="{{ route('app.resend') }}" class="center" style="margin-top:14px;">
        @csrf
        <button class="linkbtn" id="resend" @disabled($wait > 0) data-wait="{{ $wait }}">Send a new code</button>
    </form>
    <p class="center small"><a class="muted" href="{{ route('app.restart') }}">Not you? Use another account</a></p>
    @if ($masked !== '')<p class="center muted small">Can't find it? Look in your spam folder.</p>@endif
</div>
<script>
(function () {
    var b = document.getElementById('resend'), s = parseInt(b.getAttribute('data-wait'), 10) || 0, label = b.textContent;
    function tick() { if (s <= 0) { b.disabled = false; b.textContent = label; return; } b.textContent = label + ' (' + s + 's)'; s--; setTimeout(tick, 1000); }
    tick();
    var i = document.querySelector('.otp');
    i.addEventListener('input', function () { if (i.value.replace(/\D/g, '').length === 6) i.form.submit(); });
})();
</script>
@endsection
