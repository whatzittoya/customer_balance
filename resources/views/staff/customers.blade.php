@php($pageUrl = fn (int $p) => route('staff.customers', array_filter(['q' => $q, 'page' => $p > 1 ? $p : null])))
@extends('layouts.staff', ['title' => 'Customers'])
@section('content')
<div class="stats">
    <div class="stat hero">
        <div class="k">Total balance held</div>
        <div class="v">{{ money()->format($total) }}</div>
    </div>
    <div class="stat">
        <div class="k">{{ $q === '' ? 'Active customers' : 'Matching customers' }}</div>
        <div class="v">{{ number_format($list['total'], 0, ',', '.') }}</div>
    </div>
</div>

<div class="toolbar">
    <h1>Customers</h1>
    <a class="btn" href="{{ route('staff.qr') }}">QR codes</a>
</div>

@php($appUrl = \App\Support\Store::get()->url('/app/'))
<div class="card app-link">
    <img src="{{ route('staff.app.qr') }}" alt="QR code of the member app" class="app-link-qr">
    <div style="flex:1;min-width:0;">
        <h2 style="margin:0 0 4px;">Member app for customers</h2>
        <div class="hint" style="margin:0 0 8px;">Customers open this on their phone (or scan the QR code), sign in with their member code and see their balance, vouchers and history.</div>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">
            <input type="text" readonly value="{{ $appUrl }}" id="appUrl" style="flex:1;min-width:200px;font-size:13px;" onclick="this.select()">
            <button type="button" class="btn btn-sm" onclick="navigator.clipboard&&navigator.clipboard.writeText(document.getElementById('appUrl').value);this.textContent='Copied'">Copy</button>
            <a class="btn btn-sm" href="{{ $appUrl }}" target="_blank" rel="noopener">Open</a>
            <a class="btn btn-sm" href="{{ route('staff.app.qr', ['dl' => 1]) }}">Download QR</a>
        </div>
    </div>
</div>

<form class="filterbar" method="get" action="{{ route('staff.customers') }}">
    <input type="search" name="q" value="{{ $q }}" placeholder="Search name, code or phone…" data-filter=".js-cust" data-noun="match" autocomplete="off">
    <button class="btn" type="submit">Search all</button>
    @if ($q !== '')<a class="btn" href="{{ route('staff.customers') }}">Clear</a>@endif
    <span class="count"></span>
</form>
@if ($list['pages'] > 1)
    <div class="hint" style="margin:-8px 0 12px;">Typing filters this page instantly; press Enter or <em>Search all</em> to search every customer.</div>
@endif

<div class="card flush table-wrap">
    <table class="list">
        <thead>
        <tr>
            <th>Customer</th>
            <th>Code</th>
            <th class="hide-sm">Phone</th>
            <th class="hide-sm">App</th>
            <th class="num">Balance</th>
        </tr>
        </thead>
        <tbody>
        @if ($list['rows'] === [])
            <tr><td colspan="5" class="muted" style="text-align:center;padding:30px;">No customers{{ $q !== '' ? ' match "' . $q . '"' : '' }}.</td></tr>
        @endif
        @foreach ($list['rows'] as $row)
            @php($bal = (float) $row['balance'])
            @php($code = trim((string) $row['code']))
            @php($url = route('staff.customer', $row['id']))
            <tr class="js-cust" style="cursor:pointer;" onclick="location.href='{{ $url }}'">
                <td><a href="{{ $url }}"><strong>{{ $row['name'] }}</strong></a></td>
                <td>
                    @if ($code !== '')<code>{{ $code }}</code>@else<span class="muted">—</span>@endif
                    @if ($code !== '' && isset($duplicates[$code]))
                        <span class="pill warn" title="{{ $duplicates[$code] }} active customers share this code">shared</span>
                    @endif
                </td>
                <td class="hide-sm muted">{{ $row['phone1'] ?: '—' }}</td>
                <td class="hide-sm">
                    @if ($code === '')<span class="pill off">no code</span>
                    @elseif (trim((string) $row['email']) === '')<span class="pill warn" title="Add an e-mail so they can sign in">no e-mail</span>
                    @else<span class="pill ok">ready</span>@endif
                </td>
                <td class="num"><strong class="{{ $bal < 0 ? 'neg' : '' }}">{{ money()->format($bal) }}</strong></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

@if ($list['pages'] > 1)
    <div class="pager">
        @if ($list['page'] > 1)<a class="btn btn-sm" href="{{ $pageUrl($list['page'] - 1) }}">← Prev</a>@endif
        <span class="muted">Page {{ $list['page'] }} of {{ $list['pages'] }}</span>
        @if ($list['page'] < $list['pages'])<a class="btn btn-sm" href="{{ $pageUrl($list['page'] + 1) }}">Next →</a>@endif
    </div>
@endif
@endsection
