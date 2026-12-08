{{-- Header and tabs of one client's Manage pages: Client, Staff, Sync. --}}
@php($logo = $store->logoUrl())
<div class="toolbar">
    <div class="client-head">
        @if ($logo)<img class="logo-thumb" src="{{ $logo }}" alt="">
        @else<span class="logo-ph">{{ $store->initial() }}</span>@endif
        <div>
            <h1 style="margin:0;">{{ $store->name }}
                @if ($store->active)<span class="pill ok" style="vertical-align:middle;">Active</span>
                @else<span class="pill off" style="vertical-align:middle;">Inactive</span>@endif
            </h1>
            <div class="muted" style="font-size:13px;margin-top:2px;">
                <a href="{{ $store->url('/login') }}" target="_blank" rel="noopener">/{{ $store->slug }}</a> ·
                <a href="{{ $store->url('/app/') }}" target="_blank" rel="noopener">/{{ $store->slug }}/app</a> ·
                <code>{{ $store->db_name }}</code>
            </div>
        </div>
    </div>
    <a class="btn" href="{{ route('admin.clients') }}">All clients</a>
</div>
<nav class="tabs">
    <a class="{{ request()->routeIs('admin.clients.edit') ? 'active' : '' }}" href="{{ route('admin.clients.edit', $store->id) }}">Client</a>
    <a class="{{ request()->routeIs('admin.employees*') ? 'active' : '' }}" href="{{ route('admin.employees', $store->id) }}">Staff</a>
    @if ($store->pos_sync)
        <a class="{{ request()->routeIs('admin.clients.sync') ? 'active' : '' }}" href="{{ route('admin.clients.sync', $store->id) }}">Sync
            @if ($store->last_sync_status === 'error')<span class="pill bad" style="margin-left:4px;">!</span>@endif
        </a>
    @endif
</nav>
