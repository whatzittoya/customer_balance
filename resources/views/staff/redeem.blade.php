@extends('layouts.staff', ['title' => 'Use voucher'])
@section('content')
<div class="card" style="max-width:520px;margin:0 auto;">
    @if ($voucher->imageUrl())
        <img src="{{ $voucher->imageUrl() }}" alt="" style="width:100%;border-radius:10px;margin-bottom:12px;aspect-ratio:16/9;object-fit:cover;">
    @endif
    <h1 style="margin-bottom:6px;">{{ $voucher->title }}</h1>
    @if ($voucher->description)<p class="muted" style="margin-top:0;">{{ $voucher->description }}</p>@endif

    <div class="kv" style="margin:14px 0;">
        <div class="k">Member</div>
        <div>@if ($customer)<a href="{{ route('staff.customer', $customer['id']) }}"><strong>{{ $customer['name'] }}</strong></a> · <code>{{ $code }}</code>@else<span class="muted">Not found or inactive ({{ $code }})</span>@endif</div>
        <div class="k">Valid</div>
        <div>{{ $voucher->valid_from?->format('j M Y') ?? 'Any time' }} – {{ $voucher->valid_until?->format('j M Y') ?? 'no end' }}</div>
        @if ($voucher->terms)<div class="k">Terms</div><div style="white-space:pre-line;">{{ $voucher->terms }}</div>@endif
    </div>

    @switch($status)
        @case('available')
            <form method="post" action="{{ route('staff.redeem') }}">
                @csrf
                <input type="hidden" name="voucher_id" value="{{ $voucher->id }}">
                <input type="hidden" name="code" value="{{ $code }}">
                <button class="btn btn-primary" style="width:100%;justify-content:center;padding:14px;font-size:16px;">Mark as used</button>
            </form>
            @break
        @case('used')
            <div class="big-ok">Used {{ $used?->redeemed_at?->format('j M Y H:i') }}{{ $used?->employee_name ? ' by ' . $used->employee_name : '' }}</div>
            @break
        @case('expired')<div class="big-bad">This voucher has expired.</div>@break
        @case('upcoming')<div class="big-bad">Not valid yet — starts {{ $voucher->valid_from->format('j M Y') }}.</div>@break
        @case('inactive')<div class="big-bad">This voucher is switched off.</div>@break
        @default<div class="big-bad">This voucher is not for this member.</div>
    @endswitch
</div>
@endsection
