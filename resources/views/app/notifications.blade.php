@php
    $count = fn (?string $type) => count(array_filter($items, fn ($i) => $i['unread'] && ($type === null || $i['type'] === $type)));
    $shown = array_values(array_filter($items, fn ($i) => $tab === 'all' || $i['type'] === $tab));
@endphp
@extends('layouts.app', ['title' => 'Notification'])
@section('content')
<nav class="ntabs">
    @foreach (['all' => ['All', null], 'info' => ['Info', 'info'], 'transaction' => ['Transaction', 'transaction']] as $k => [$label, $type])
        <a href="{{ route('app.notifications', $k === 'all' ? [] : ['tab' => $k]) }}" class="{{ $tab === $k ? 'on' : '' }}">{{ $label }}@if ($n = $count($type))<span class="n">{{ $n }}</span>@endif</a>
    @endforeach
</nav>
@forelse ($shown as $it)
    @php $tag = $it['url'] ? 'a' : 'div'; @endphp
    <{{ $tag }} class="note {{ $it['unread'] ? 'unread' : '' }}" @if ($it['url']) href="{{ $it['url'] }}" @endif>
        <div class="meta">@include('app._icon', ['n' => $it['icon'] === 'voucher' ? 'ticket' : ($it['type'] === 'info' ? 'info' : 'wallet'), 'size' => 17])
            {{ $it['type'] === 'info' ? 'Info' : 'Transaction' }} • {{ $it['at']->format('l, j F Y | H.i') }}</div>
        <div class="t">{{ $it['title'] }}</div>
        @if ($it['body'])<div class="b">{{ $it['body'] }}</div>@endif
    </{{ $tag }}>
@empty
    <div class="empty">@include('app._icon', ['n' => 'bell', 'size' => 44, 'stroke' => 1.5])Nothing here yet.</div>
@endforelse
@endsection
