@php($logo = $client->logoUrl())
@extends('layouts.app', ['title' => 'Sign in', 'header' => 'none'])
@section('content')
<div class="auth">
    <div class="logo">@if ($logo)<img src="{{ $logo }}" alt="{{ $client->name }}">@else<div class="ph">{{ $client->initial() }}</div>@endif</div>
    <h2>{{ $client->name }} Member</h2>
    <p class="sub">See your balance, vouchers and news.</p>
    @include('app._flash')
    <form method="post" action="{{ route('app.login') }}">
        @csrf
        <label class="field"><span>Member code or e-mail</span>
            <input type="text" name="identifier" value="{{ $identifier }}" required autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" {{ $identifier === '' ? 'autofocus' : '' }} placeholder="e.g. M00123 or you@mail.com">
        </label>
        <button class="btn" type="submit">@include('app._icon', ['n' => 'mail', 'size' => 20]) Send me a code</button>
    </form>
    <p class="center muted small" style="margin-top:18px;">We e-mail a 6-digit code to the address the store has for you.<br>No e-mail on file? Ask our staff at the counter.</p>
</div>
@include('app._install')
@endsection
