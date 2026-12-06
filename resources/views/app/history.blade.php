@php
    $byMonth = [];
    foreach ($history as $tx) { $byMonth[$tx['date'] ? \Carbon\Carbon::parse($tx['date'])->format('F Y') : '—'][] = $tx; }
@endphp
@extends('layouts.app', ['title' => 'History'])
@section('content')
<section class="box" style="display:flex;align-items:center;justify-content:space-between;">
    <div><div class="k">{{ $theme->balance_label }}</div><div class="v" style="color:var(--primary);font-size:20px;">{{ \App\Support\Balance::format($theme, (float) $customer['balance']) }}</div></div>
    <span class="avatar" style="width:44px;height:44px;font-size:18px;">@include('app._icon', ['n' => 'wallet'])</span>
</section>
@forelse ($byMonth as $month => $rows)
    <div class="muted small" style="padding:10px 20px 0;font-weight:600;">{{ $month }}</div>
    <div class="card" style="margin-top:6px;">@foreach ($rows as $tx)@include('app._tx')@endforeach</div>
@empty
    <div class="empty">@include('app._icon', ['n' => 'clock', 'size' => 44, 'stroke' => 1.5])No transactions yet.</div>
@endforelse
@endsection
