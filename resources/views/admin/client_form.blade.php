@php
    $isEdit = $store !== null;
    $logo = $isEdit ? $store->logoUrl() : null;
    $val = fn (string $k, $default = '') => old($k, $isEdit ? $store->{$k} : $default);
    $active = old('_token') !== null ? old('active') : ($isEdit ? $store->active : true);
    $posSync = old('_token') !== null ? old('pos_sync') : ($isEdit ? $store->pos_sync : false);
@endphp
@extends('layouts.admin', ['title' => $isEdit ? 'Edit ' . $store->name : 'New client'])
@section('content')
<div class="toolbar">
    <h1>{{ $isEdit ? 'Edit client' : 'New client' }}</h1>
    <a class="btn" href="{{ route('admin.clients') }}">Back</a>
</div>

<div class="card" style="max-width:720px;">
    <form method="post" action="{{ $isEdit ? route('admin.clients.update', $store->id) : route('admin.clients.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <div>
                <label for="name">Client name</label>
                <input id="name" type="text" name="name" value="{{ $val('name') }}" required maxlength="120" autofocus>
                @error('name')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="slug">URL slug</label>
                <input id="slug" type="text" name="slug" value="{{ $val('slug') }}" required maxlength="64"
                       pattern="[a-z0-9](?:[a-z0-9\-]*[a-z0-9])?" @unless($isEdit) data-auto="1" @endunless>
                <div class="hint">Staff sign in at <code>{{ url('/') }}/<span id="slugPreview">{{ $val('slug') ?: 'slug' }}</span></code>, customers use <code>…/app</code>.{{ $isEdit ? ' Changing it breaks printed QR codes.' : '' }}</div>
                @error('slug')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>

        <label for="db_name">Client database</label>
        @unless ($isEdit)
            @php $mode = old('db_mode', 'existing'); @endphp
            <label class="check" style="margin:4px 0;"><input type="radio" name="db_mode" value="existing" @checked($mode !== 'new')> Use an existing POS database</label>
            <label class="check" style="margin:4px 0 8px;"><input type="radio" name="db_mode" value="new" @checked($mode === 'new')> Create a new, empty database</label>
        @endunless
        <div id="dbExisting">
            <select id="db_name" name="db_name">
                <option value="">— pick the POS database —</option>
                @foreach ($databases as $db)
                    <option value="{{ $db }}" @selected($val('db_name') === $db)>{{ $db }}</option>
                @endforeach
            </select>
            <div class="hint">Same server and credentials as this app. It must have tbl_customers, tbl_employees and tbl_point_transactions.</div>
        </div>
        @unless ($isEdit)
            <div id="dbNew" class="hint" style="margin-top:0;">
                A database named <code>{{ $newDbPrefix }}<span id="dbPreview">{{ str_replace('-', '_', $val('slug')) ?: 'slug' }}</span></code> is created with empty customer, staff and point tables. Add the store's staff on the next page.
            </div>
        @endunless
        @error('db_name')<div class="error">{{ $message }}</div>@enderror

        <label class="check" style="margin-top:12px;">
            <input type="checkbox" name="pos_sync" value="1" @checked($posSync)>
            Data comes from the store's own POS (sync app)
        </label>
        <div class="hint">For a store whose Quinos POS runs on its own computer. The Point Member Sync app installed there sends customers, staff and points to this database. Staff are then managed in the POS. Usually paired with "Create a new, empty database".</div>

        <label for="logo">Logo</label>
        @if ($logo)
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
                <img src="{{ $logo }}" alt="" style="height:64px;max-width:160px;object-fit:contain;border:1px solid var(--line);border-radius:8px;background:#fff;padding:4px;">
                <label class="check" style="margin:0;"><input type="checkbox" name="remove_logo" value="1"> Remove logo</label>
            </div>
        @endif
        <input id="logo" type="file" name="logo" accept="image/png,image/jpeg,image/gif,image/webp">
        <div class="hint">PNG, JPG, GIF or WebP, up to 1 MB. Used in the QR codes, the customer app and its home-screen icon. A square logo on a transparent or white background works best.</div>
        @error('logo')<div class="error">{{ $message }}</div>@enderror

        <label class="check" style="margin-top:16px;">
            <input type="checkbox" name="active" value="1" @checked($active)>
            Active — when off, the store's staff login, customer app and QR links show "not found"
        </label>

        <div class="actions">
            <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Save changes' : 'Create client' }}</button>
            <a class="btn" href="{{ route('admin.clients') }}">Cancel</a>
        </div>
    </form>
</div>

@if ($isEdit && $store->pos_sync)
    @php
        $st = $store->last_sync_status;
        $pill = match ($st) { 'ok' => 'ok', 'error' => 'bad', 'running' => 'warn', default => 'off' };
    @endphp
    <div class="card" style="max-width:720px;">
        <h2 style="margin:0 0 10px;font-size:17px;">Local POS sync</h2>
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
@endif

<script>
(function () {
    var name = document.getElementById('name');
    var slug = document.getElementById('slug');
    var preview = document.getElementById('slugPreview');
    var auto = slug.hasAttribute('data-auto') && slug.value === '';
    function slugify(s) {
        return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '')
            .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 64);
    }
    var dbPreview = document.getElementById('dbPreview');
    function show() {
        preview.textContent = slug.value || 'slug';
        if (dbPreview) { dbPreview.textContent = (slug.value || 'slug').replace(/-/g, '_'); }
    }
    var modes = document.querySelectorAll('input[name="db_mode"]');
    function mode() {
        var isNew = document.querySelector('input[name="db_mode"]:checked');
        isNew = isNew && isNew.value === 'new';
        document.getElementById('dbExisting').style.display = isNew ? 'none' : '';
        document.getElementById('db_name').required = !isNew;
        var n = document.getElementById('dbNew');
        if (n) { n.style.display = isNew ? '' : 'none'; }
    }
    modes.forEach(function (r) { r.addEventListener('change', mode); });
    mode();
    name.addEventListener('input', function () { if (auto) { slug.value = slugify(name.value); show(); } });
    slug.addEventListener('input', function () { auto = false; show(); });
})();
</script>
@endsection
