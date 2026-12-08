@extends('layouts.admin', ['title' => 'Clients'])
@section('content')
@if ($missing !== [])
    <div class="note">PHP extension missing on this server: {{ implode(', ', $missing) }}. Enable it in cPanel → Select PHP Version → Extensions.</div>
@endif

<div class="toolbar">
    <h1>Clients <span class="muted" style="font-size:14px;font-weight:400;">({{ $clients->count() }})</span></h1>
    <a class="btn btn-primary" href="{{ route('admin.clients.create') }}">+ New client</a>
</div>

@if ($clients->isEmpty())
    <div class="card" style="text-align:center;padding:40px 18px;">
        <p style="margin:0 0 14px;">No clients yet. Create one, pair it with its POS database, then give its staff access.</p>
        <a class="btn btn-primary" href="{{ route('admin.clients.create') }}">+ New client</a>
    </div>
@else
    <div class="filterbar">
        <input type="search" placeholder="Search clients…" data-filter=".js-client" autocomplete="off">
        <span class="count"></span>
    </div>
    <div class="card flush table-wrap">
        <table class="list">
            <thead>
            <tr>
                <th style="width:56px;"></th>
                <th>Client</th>
                <th>Staff login</th>
                <th>Customer app</th>
                <th>Database</th>
                <th>Users</th>
                <th>Sync</th>
                <th>Status</th>
                <th class="num">Actions</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($clients as $cl)
                @php($logo = $cl->logoUrl())
                <tr class="js-client">
                    <td>
                        @if ($logo)<img class="logo-thumb" src="{{ $logo }}" alt="">
                        @else<span class="logo-ph">{{ $cl->initial() }}</span>@endif
                    </td>
                    <td><strong>{{ $cl->name }}</strong></td>
                    <td><a href="{{ $cl->url('/login') }}" target="_blank" rel="noopener">/{{ $cl->slug }}</a></td>
                    <td><a href="{{ $cl->url('/app/') }}" target="_blank" rel="noopener">/{{ $cl->slug }}/app</a></td>
                    <td><code>{{ $cl->db_name }}</code></td>
                    <td>{{ $cl->users_count }}</td>
                    <td>
                        @if (!$cl->pos_sync)
                            <span class="muted">—</span>
                        @elseif (!$cl->last_sync_at)
                            <span class="pill off">Never</span>
                        @else
                            <span class="pill {{ $cl->last_sync_status === 'error' ? 'bad' : ($cl->last_sync_at->lt(now()->subDay()) ? 'warn' : 'ok') }}"
                                  title="{{ $cl->last_sync_at->format('j M Y H:i') }}{{ $cl->last_sync_message ? ' — ' . $cl->last_sync_message : '' }}">
                                {{ $cl->last_sync_status === 'error' ? 'Error · ' : '' }}{{ $cl->last_sync_at->diffForHumans(null, true) }}
                            </span>
                        @endif
                    </td>
                    <td>
                        @if ($cl->active)<span class="pill ok">Active</span>
                        @else<span class="pill off">Disabled</span>@endif
                    </td>
                    <td class="num">
                        @if ($cl->pos_sync)
                            <a class="btn btn-sm" href="{{ route('admin.clients.sync.zip', $cl->id) }}" title="Download the sync app for this store">Sync app</a>
                        @endif
                        <a class="btn btn-sm" href="{{ route('admin.employees', $cl->id) }}">Staff</a>
                        <a class="btn btn-sm" href="{{ route('admin.clients.edit', $cl->id) }}">Edit</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
