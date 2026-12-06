@php
    $bal = (float) $customer['balance'];
    $first = explode(' ', trim((string) $customer['name']))[0];
@endphp
@extends('layouts.app', ['header' => 'home', 'title' => 'Home'])
@section('content')
@if ($preview)<div class="preview-bar">Preview — sample member</div>@endif
<div class="band"></div>
<section class="member">
    <div class="cols">
        <div style="min-width:0;">
            <div class="lbl">Member name</div>
            <div class="name">{{ $customer['name'] }}</div>
        </div>
        <div>
            <div class="lbl" data-bal-label>{{ $theme->balance_label }}</div>
            <div class="bal" data-amount="{{ $bal }}">{{ \App\Support\Balance::format($theme, $bal) }}</div>
        </div>
    </div>
    @include('app._tierbar')
    <div class="hello" data-welcome style="{{ $theme->welcome_text ? '' : 'display:none' }}">{{ $theme->welcome_text }}</div>
    <button class="btn" type="button" data-open="qrsheet">@include('app._icon', ['n' => 'qr', 'size' => 20]) Show my member QR</button>
</section>

<div class="install" id="install">
    <div class="ti">@include('app._icon', ['n' => 'install'])</div>
    <div class="m"><b>Add to your home screen</b><span id="installHint">Open {{ $client->name }} like an app.</span></div>
    <button type="button" id="installBtn">Add</button>
</div>

<nav class="pills" role="tablist">
    <button type="button" class="on" data-tab="foryou">For You</button>
    @if ($tier['tiers']->isNotEmpty())<button type="button" data-tab="tier">Tier &amp; Benefit</button>@endif
    <button type="button" data-tab="recent">History</button>
</nav>

<div class="pane on" id="pane-foryou">
    <div class="tiles">
        <a class="tile" href="{{ route('app.vouchers') }}"><span class="ti">@include('app._icon', ['n' => 'ticket'])</span>My Voucher</a>
        <a class="tile" href="{{ route('app.history') }}"><span class="ti">@include('app._icon', ['n' => 'wallet'])</span>History</a>
        <a class="tile" href="{{ route('app.profile') }}"><span class="ti">@include('app._icon', ['n' => 'user'])</span>Profile</a>
    </div>

    <div id="bannerWrap" style="{{ $banners->isEmpty() ? 'display:none' : '' }}">
        <div style="height:18px"></div>
        <div class="rail" id="banners" data-dots="bannerDots">
            @foreach ($banners as $b)
                @if ($b->link_url)
                    <a class="banner" href="{{ $b->link_url }}" target="_blank" rel="noopener"><img src="{{ asset($b->image_path) }}" alt=""></a>
                @else
                    <div class="banner"><img src="{{ asset($b->image_path) }}" alt=""></div>
                @endif
            @endforeach
        </div>
        @if ($banners->count() > 1)
            <div class="dots" id="bannerDots">@foreach ($banners as $i => $b)<i class="{{ $i === 0 ? 'on' : '' }}"></i>@endforeach</div>
        @endif
    </div>

    <div class="sechead"><h2>Special offers for you!</h2>@if ($vouchers->isNotEmpty())<a href="{{ route('app.vouchers') }}">See all</a>@endif</div>
    @if ($vouchers->isEmpty())
        <div class="card empty">@include('app._icon', ['n' => 'gift', 'size' => 40, 'stroke' => 1.5])No offers right now. We'll let you know when there's something for you.</div>
    @else
        <div class="rail">
            @foreach ($vouchers as $v)@include('app._vcard')@endforeach
        </div>
    @endif
</div>

@if ($tier['tiers']->isNotEmpty())
<div class="pane" id="pane-tier">
    @include('app._tierlist')
</div>
@endif

<div class="pane" id="pane-recent">
    <div class="card">
        @forelse ($recent as $tx)@include('app._tx')@empty
            <div class="empty">@include('app._icon', ['n' => 'clock', 'size' => 40, 'stroke' => 1.5])No transactions yet.</div>
        @endforelse
    </div>
    @if (count($recent))<div class="center"><a class="linkbtn" href="{{ route('app.history') }}">See full history</a></div>@endif
</div>

<div class="foot-note">{{ $client->name }} · Member {{ $customer['code'] }}</div>
@endsection

@section('after')
    @include('app._memberqr')
@endsection

@push('scripts')
<script>
(function () {
    @unless ($preview)
    var box = document.getElementById('install'), btn = document.getElementById('installBtn'), deferred = null;
    var standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone;
    if (standalone || localStorage.getItem('pm-install-dismissed')) return;
    window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); deferred = e; box.classList.add('show'); });
    if (/iphone|ipad|ipod/i.test(navigator.userAgent)) {
        document.getElementById('installHint').textContent = 'Tap Share, then "Add to Home Screen".';
        btn.textContent = 'OK'; box.classList.add('show');
    }
    btn.addEventListener('click', function () {
        if (deferred) { deferred.prompt(); deferred.userChoice.finally(function () { box.classList.remove('show'); deferred = null; }); }
        else { localStorage.setItem('pm-install-dismissed', '1'); box.classList.remove('show'); }
    });
    @endunless
})();
</script>
@endpush
