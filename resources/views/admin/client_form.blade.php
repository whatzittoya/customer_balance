@php
    $isEdit = $store !== null;
    $logo = $isEdit ? $store->logoUrl() : null;
    $val = fn (string $k, $default = '') => old($k, $isEdit ? $store->{$k} : $default);
@endphp
@extends('layouts.admin', ['title' => $isEdit ? 'Edit ' . $store->name : 'New client'])
@section('content')
@if ($isEdit)
    @include('admin.partials.client_tabs')
@else
    <div class="toolbar">
        <h1>New client</h1>
        <a class="btn" href="{{ route('admin.clients') }}">Back</a>
    </div>
@endif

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
                A database named <code>{{ $newDbPrefix }}<span id="dbPreview">{{ str_replace('-', '_', $val('slug')) ?: 'slug' }}</span></code> is created with empty customer, staff and point tables. The sync app on the store's POS computer fills it.
            </div>
        @endunless
        @error('db_name')<div class="error">{{ $message }}</div>@enderror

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

        <div class="actions">
            <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Save changes' : 'Create client' }}</button>
            @unless ($isEdit)<a class="btn" href="{{ route('admin.clients') }}">Cancel</a>@endunless
        </div>
    </form>
</div>

@if ($isEdit)
    <div class="card" style="max-width:720px;">
        <h2 style="margin:0 0 6px;font-size:17px;">{{ $store->active ? 'Active' : 'Inactive' }}</h2>
        <p class="hint" style="margin:0 0 12px;">
            {{ $store->active
                ? 'Staff can sign in, and customers can use the app and QR links.'
                : 'Staff sign-in, the customer app and QR links show "not found". Nothing is deleted; activate to bring it all back.' }}
        </p>
        <form method="post" action="{{ route('admin.clients.active', $store->id) }}" class="inline"
              @if ($store->active) data-confirm="{{ $store->name }}'s staff and customers lose access until you activate it again. Data is kept." data-confirm-title="Deactivate {{ $store->name }}?" data-confirm-ok="Deactivate" data-confirm-danger @endif>
            @csrf
            <input type="hidden" name="active" value="{{ $store->active ? '0' : '1' }}">
            <button class="btn {{ $store->active ? 'btn-danger' : 'btn-primary' }}">{{ $store->active ? 'Deactivate' : 'Activate' }}</button>
        </form>
    </div>

    <div class="card danger-zone" style="max-width:720px;">
        <h2 style="margin:0 0 6px;font-size:17px;">Delete client</h2>
        <p class="hint" style="margin:0 0 12px;">Removes {{ $store->name }} from Point Member: staff access, vouchers, tiers, banners, appearance, messages and customer sign-ins. Printed QR codes stop working. This can't be undone.</p>
        <form method="post" action="{{ route('admin.clients.destroy', $store->id) }}" autocomplete="off"
              data-confirm="{{ $store->name }} and everything Point Member keeps for it will be deleted. This can't be undone." data-confirm-title="Delete {{ $store->name }}?" data-confirm-ok="Delete" data-confirm-danger>
            @csrf
            <label class="check" style="margin:0 0 10px;">
                <input type="checkbox" name="drop_db" value="1">
                Also delete the database <code>{{ $store->db_name }}</code> (its customers, staff and points)
            </label>
            @if ($sharedDb ?? false)
                <div class="hint" style="margin:-4px 0 10px;">Another client uses this database too, so it is kept either way.</div>
            @endif
            <label for="confirm_slug" style="margin-top:0;">Type <code>{{ $store->slug }}</code> to confirm</label>
            <input id="confirm_slug" type="text" name="confirm_slug" required autocomplete="off" style="max-width:260px;" pattern="{{ preg_quote($store->slug, '/') }}">
            @error('confirm_slug')<div class="error">{{ $message }}</div>@enderror
            <div class="actions"><button class="btn btn-danger">Delete client</button></div>
        </form>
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
