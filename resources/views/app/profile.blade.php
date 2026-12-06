@php
    $phone = trim((string) ($customer['phone1'] ?? ''));
    $email = trim((string) ($customer['email'] ?? ''));
@endphp
@extends('layouts.app', ['title' => 'Profile'])
@section('content')
<div class="prof">
    <div class="avatar">{{ mb_strtoupper(mb_substr(trim((string) $customer['name']), 0, 1)) }}</div>
    <div style="min-width:0;">
        <div class="n">{{ $customer['name'] }}</div>
        @if ($phone !== '')<div class="s">@include('app._icon', ['n' => 'phone', 'size' => 15]){{ $phone }}</div>@endif
        @if ($email !== '')<div class="s">@include('app._icon', ['n' => 'mail', 'size' => 15]){{ \App\Support\CustomerAuth::maskEmail($email) }}</div>@endif
    </div>
</div>

<section class="box">
    <div class="row">
        <a class="split" href="{{ route('app.tiers') }}">
            @if ($tier['tiers']->isNotEmpty())<span class="medal" style="--c:{{ $tier['current']->color ?? '#c4c4cf' }}"></span>{{ strtoupper($tier['current']->name ?? 'Member') }}
            @else<span class="medal" style="--c:var(--primary)"></span>MEMBER @endif
            <span class="chip-arrow">@include('app._icon', ['n' => 'chev', 'size' => 16, 'stroke' => 2.5])</span>
        </a>
        <a class="split" href="{{ route('app.history') }}" style="color:var(--primary);">{{ \App\Support\Balance::format($theme, (float) $customer['balance']) }}
            <span class="chip-arrow">@include('app._icon', ['n' => 'chev', 'size' => 16, 'stroke' => 2.5])</span></a>
    </div>
    <hr>
    <div class="row">
        <div><div class="k">Member code</div><div class="v">{{ $customer['code'] }}</div></div>
        <button class="btn soft" type="button" data-open="qrsheet" style="width:auto;padding:9px 14px;font-size:14px;">@include('app._icon', ['n' => 'qr', 'size' => 18]) QR</button>
    </div>
</section>

<div class="stats3">
    <a href="{{ route('app.vouchers') }}"><div class="k">Vouchers</div><div class="v">{{ $voucherCount }}</div></a>
    <a href="{{ route('app.history') }}"><div class="k">History</div><div class="v">{{ $txCount }}</div></a>
    <a href="{{ route('app.notifications') }}"><div class="k">New</div><div class="v">{{ $unread }}</div></a>
</div>

<div class="navlist">
    <div class="cap">Navigation</div>
    @foreach ([['app.home', 'home', 'Home'], ['app.vouchers', 'ticket', 'My Voucher'], ['app.notifications', 'bell', 'Notifications'], ['app.tiers', 'award', 'Tier & Benefit']] as [$r, $i, $l])
        <a href="{{ route($r) }}">@include('app._icon', ['n' => $i]){{ $l }}@include('app._icon', ['n' => 'chev', 'size' => 18])</a>
    @endforeach
</div>
<div class="navlist" style="margin-top:0;">
    <div class="cap">Information</div>
    <a href="{{ route('app.history') }}">@include('app._icon', ['n' => 'clock'])Balance history @include('app._icon', ['n' => 'chev', 'size' => 18])</a>
    <form method="post" action="{{ route('app.logout') }}">@csrf
        <button class="danger">@include('app._icon', ['n' => 'logout'])Sign out</button>
    </form>
</div>
<p class="center muted small" style="padding:0 24px;">To change your name, phone or e-mail, ask our staff.</p>
@endsection
@section('after')
    @include('app._memberqr')
@endsection
