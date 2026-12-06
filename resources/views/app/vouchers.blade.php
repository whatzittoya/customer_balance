@extends('layouts.app', ['title' => 'My Voucher'])
@section('content')
<nav class="pills">
    @foreach (['available' => 'Available', 'used' => 'Used', 'expired' => 'Expired'] as $k => $l)
        <a href="{{ route('app.vouchers', $k === 'available' ? [] : ['tab' => $k]) }}" class="{{ $tab === $k ? 'on' : '' }}">{{ $l }}@if ($groups[$k]->count()) ({{ $groups[$k]->count() }})@endif</a>
    @endforeach
</nav>
@if ($groups[$tab]->isEmpty())
    <div class="empty">@include('app._icon', ['n' => 'ticket', 'size' => 44, 'stroke' => 1.5])
        {{ ['available' => 'No vouchers for you right now.', 'used' => "You haven't used a voucher yet.", 'expired' => 'No expired vouchers.'][$tab] }}</div>
@else
    <div class="vlist">@foreach ($groups[$tab] as $v)@include('app._vcard')@endforeach</div>
@endif
@endsection
