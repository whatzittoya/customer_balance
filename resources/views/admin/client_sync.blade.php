@extends('layouts.admin', ['title' => $store->name . ' — Sync'])
@section('content')
@include('admin.partials.client_tabs')
    @php
        $st = $store->last_sync_status;
        $pill = match ($st) { 'ok' => 'ok', 'error' => 'bad', 'running' => 'warn', default => 'off' };
    @endphp
    <div class="card" style="max-width:720px;">
        <h2 style="margin:0 0 10px;font-size:17px;">Sync from the store's POS</h2>
        <p style="margin:0 0 12px;">
            Last sync:
            @if ($store->last_sync_at)
                <strong>{{ $store->last_sync_at->diffForHumans() }}</strong>
                <span class="muted">({{ $store->last_sync_at->format('j M Y H:i') }})</span>
                <span class="pill {{ $pill }}">{{ $st === 'ok' ? 'OK' : ($st === 'error' ? 'Error' : ucfirst((string) $st)) }}</span>
            @else
                <span class="pill off">Never</span>
            @endif
        </p>
        @if ($store->last_sync_message)
            <div class="{{ $st === 'error' ? 'note' : 'hint' }}" style="white-space:pre-wrap;">{{ $store->last_sync_message }}</div>
        @endif

        <div class="actions" style="margin-top:12px;">
            <a class="btn btn-primary" href="{{ route('admin.clients.sync.zip', $store->id) }}">Download sync app (.zip)</a>
            <form method="post" action="{{ route('admin.clients.sync.key', $store->id) }}" class="inline"
                  data-confirm="The sync app already installed at {{ $store->name }} stops working until you send them the new zip." data-confirm-title="Make a new key?" data-confirm-ok="Make new key" data-confirm-danger>
                @csrf
                <button class="btn btn-danger">Rotate key</button>
            </form>
        </div>

        <ol class="hint" style="margin:14px 0 0;padding-left:18px;line-height:1.7;">
            <li>On the store's POS computer, install XAMPP and start Apache.</li>
            <li>Unzip into <code>C:\xampp\htdocs\</code> so you get <code>C:\xampp\htdocs\{{ \App\Support\SyncAgentZip::FOLDER }}</code>.</li>
            <li>Open <code>http://localhost/{{ \App\Support\SyncAgentZip::FOLDER }}/</code> on that computer, enter the POS MySQL login and pick the POS database.</li>
            <li>Install the scheduled task (button in the app, or right-click <code>install-task.bat</code> → Run as administrator), choose how often to sync and switch it on.</li>
        </ol>
        <p class="hint">The zip holds this store's key: send it to the store privately.</p>
    </div>
@endsection
