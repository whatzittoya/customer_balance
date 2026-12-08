@php
    $isEdit = $employee !== null;
    $hasPin = $isEdit && trim((string) ($employee['pin'] ?? '')) !== '';
    $v = fn (string $k) => old($k, $data[$k] ?? '');
    $chk = fn (string $k) => old('_token') !== null ? (bool) old($k) : !empty($data[$k]);
    $access = (string) old('access', $data['access'] ?? '');
@endphp
@extends('layouts.admin', ['title' => $isEdit ? 'Edit ' . $employee['name'] : 'New staff — ' . $store->name])
@section('content')
<div class="toolbar">
    <div>
        <h1>{{ $isEdit ? 'Edit ' . $employee['name'] : 'New staff' }}</h1>
        <div class="muted" style="font-size:13px;margin-top:4px;">{{ $store->name }} · saved to <code>{{ $store->db_name }}.tbl_employees</code></div>
    </div>
    <a class="btn" href="{{ route('admin.employees', $store->id) }}">Back</a>
</div>

@if ($store->pos_sync && $isEdit)
<div class="card" style="max-width:720px;">
    <div class="note">Details come from the store's POS. Change them there; the next sync brings them here.</div>
    <table class="list" style="margin-bottom:8px;">
        <tr><th style="width:140px;">Name</th><td>{{ $employee['name'] }}</td></tr>
        <tr><th>Code</th><td>{{ $employee['code'] ?: '—' }}</td></tr>
        <tr><th>Job title</th><td>{{ $employee['jobTitle'] ?: '—' }}</td></tr>
        <tr><th>Status</th><td>{{ (int) $employee['resigned'] === 1 ? 'Resigned' : ((int) $employee['active'] === 1 ? 'Working' : 'Inactive') }}</td></tr>
        <tr><th>PIN</th><td>{{ $hasPin ? 'Set' : 'None' }}</td></tr>
    </table>

    <form method="post" action="{{ route('admin.employees.update', [$store->id, $employee['id']]) }}">
        @csrf
        <label>Point Member access</label>
        <select name="access">
            <option value="" @selected($access === '')>No access</option>
            <option value="cashier" @selected($access === 'cashier')>Cashier</option>
            <option value="admin" @selected($access === 'admin')>Admin</option>
        </select>
        <div class="actions"><button type="submit" class="btn btn-primary">Save access</button></div>
    </form>
</div>

<div class="card" style="max-width:720px;">
    <h2 style="margin:0 0 6px;font-size:17px;">Reset PIN</h2>
    <p class="hint" style="margin:0 0 10px;">For signing in to Point Member. It stays until the PIN is changed in the POS, then the POS PIN applies again.</p>
    <form method="post" action="{{ route('admin.employees.pin', [$store->id, $employee['id']]) }}" autocomplete="off">
        @csrf
        <input type="password" name="pin" required inputmode="numeric" autocomplete="new-password" style="max-width:240px;" placeholder="New PIN">
        @error('pin')<div class="error">{{ $message }}</div>@enderror
        <div class="actions"><button type="submit" class="btn">Set new PIN</button></div>
    </form>
</div>
@else
<div class="card" style="max-width:720px;">
    <form method="post" action="{{ $isEdit ? route('admin.employees.update', [$store->id, $employee['id']]) : route('admin.employees.store', $store->id) }}" autocomplete="off">
        @csrf
        <div class="row">
            <div>
                <label>Name</label>
                <input type="text" name="name" value="{{ $v('name') }}" required autofocus>
                @error('name')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div>
                <label>Code <span class="muted" style="font-weight:400;">(optional)</span></label>
                <input type="text" name="code" value="{{ $v('code') }}">
                @error('code')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="hint">Staff sign in with their name <em>or</em> code, plus PIN.</div>

        <div class="row">
            <div>
                <label>PIN</label>
                <input type="password" name="pin" value="" inputmode="numeric" autocomplete="new-password"
                       placeholder="{{ $hasPin ? 'Leave blank to keep current PIN' : '' }}">
                @error('pin')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div>
                <label>Job title</label>
                <input type="text" name="jobTitle" value="{{ $v('jobTitle') }}">
            </div>
        </div>

        <div class="row">
            <div>
                <label>Phone</label>
                <input type="text" name="phone" value="{{ $v('phone') }}">
            </div>
            <div>
                <label>Email</label>
                <input type="email" name="email" value="{{ $v('email') }}">
            </div>
        </div>

        <div class="row" style="margin-top:6px;">
            <div><label class="check"><input type="checkbox" name="active" value="1" @checked($chk('active'))> Active</label></div>
            <div><label class="check"><input type="checkbox" name="resigned" value="1" @checked($chk('resigned'))> Resigned</label></div>
        </div>

        <label>Point Member access</label>
        <select name="access">
            <option value="" @selected($access === '')>No access</option>
            <option value="cashier" @selected($access === 'cashier')>Cashier</option>
            <option value="admin" @selected($access === 'admin')>Admin</option>
        </select>
        <div class="hint">Stored in the parent database. Only staff with access can sign in at <code>/{{ $store->slug }}</code>. Admins also manage the customer app.</div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Save changes' : 'Add staff' }}</button>
            <a class="btn" href="{{ route('admin.employees', $store->id) }}">Cancel</a>
        </div>
    </form>
</div>
@endif
@endsection
