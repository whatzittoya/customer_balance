@extends('layouts.app', ['title' => 'Voucher', 'back' => route('app.vouchers')])
@section('content')
<div class="hero">@if ($voucher->imageUrl())<img src="{{ $voucher->imageUrl() }}" alt="">@else @include('app._icon', ['n' => 'gift', 'size' => 64, 'stroke' => 1.4]) @endif</div>
<div class="vd">
    <span class="status {{ $voucher->status }}">{{ ['available' => 'Ready to use', 'used' => 'Used', 'expired' => 'Expired', 'upcoming' => 'Coming soon', 'inactive' => 'Not available'][$voucher->status] ?? '' }}</span>
    <h2 style="margin-top:8px;">{{ $voucher->title }}</h2>
    <div class="until">
        @if ($voucher->valid_from && $voucher->status === 'upcoming')Valid from {{ $voucher->valid_from->format('j F Y') }}@endif
        @if ($voucher->valid_until) Until {{ $voucher->valid_until->format('j F Y') }}@elseif ($voucher->status !== 'upcoming') No end date @endif
    </div>

    @if ($voucher->status === 'available')
        <div class="box" style="margin:18px 0 0;text-align:center;">
            <div class="k">Show this QR to the cashier</div>
            <img class="qr" src="{{ route('app.voucher.qr', $voucher->id) }}" alt="Voucher QR" style="display:block;width:min(240px,64vw);aspect-ratio:1;margin:12px auto 4px;">
            <div class="k small">One use · {{ $customer['code'] }}</div>
        </div>
    @elseif ($voucher->status === 'used')
        <div class="stamp">@include('app._icon', ['n' => 'check', 'size' => 18]) Used on {{ $used?->redeemed_at?->format('j F Y, H:i') }}</div>
    @endif

    @if ($voucher->description)<h4>About</h4><p>{{ $voucher->description }}</p>@endif
    @if ($voucher->terms)<h4>Terms &amp; conditions</h4><p>{{ $voucher->terms }}</p>@endif
</div>
@endsection
