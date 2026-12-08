@php $granted = count($roles); @endphp
@extends('layouts.admin', ['title' => $store->name . ' — Staff'])
@section('content')
@include('admin.partials.client_tabs')
<div class="toolbar" style="margin-bottom:10px;">
    <div class="muted" style="font-size:13px;">
        {{ count($employees) }} staff from <code>{{ $store->db_name }}.tbl_employees</code> · {{ $granted }} with access
    </div>
    @unless ($store->pos_sync)
        <a class="btn btn-primary" href="{{ route('admin.employees.create', $store->id) }}">+ New staff</a>
    @endunless
</div>

@if ($store->pos_sync)
    <div class="note">Staff come from {{ $store->name }}'s own POS through the sync app. Add or change them in the POS; here you set their access and can reset a PIN.</div>
@endif

<div class="filterbar">
    <input type="search" placeholder="Search staff by name, code, job title or access…" data-filter=".js-staff" autocomplete="off">
    <label class="check" style="margin:0;"><input type="checkbox" id="onlyAccess"> Only with access</label>
    <span class="count"></span>
</div>

<div class="card flush table-wrap">
    <table class="list">
        <thead>
        <tr>
            <th>Name</th>
            <th>Code</th>
            <th class="hide-sm">Job title</th>
            <th>PIN</th>
            <th>Status</th>
            <th>App access</th>
            <th class="num"></th>
        </tr>
        </thead>
        <tbody>
        @foreach ($employees as $emp)
            @php
                $id = (int) $emp['id'];
                $role = $roles[$id] ?? '';
                $hasPin = trim((string) ($emp['pin'] ?? '')) !== '';
                $working = (int) $emp['active'] === 1 && (int) $emp['resigned'] === 0;
            @endphp
            <tr class="js-staff" data-access="{{ $role !== '' ? '1' : '0' }}">
                <td><strong>{{ $emp['name'] }}</strong></td>
                <td class="muted">{{ $emp['code'] ?: '—' }}</td>
                <td class="hide-sm">{!! $emp['jobTitle'] ? e($emp['jobTitle']) : '<span class="muted">—</span>' !!}</td>
                <td>{!! $hasPin ? '<span class="pill ok">Set</span>' : '<span class="pill off">None</span>' !!}</td>
                <td>
                    @if ($working)<span class="pill ok">Working</span>
                    @else<span class="pill off">{{ (int) $emp['resigned'] === 1 ? 'Resigned' : 'Inactive' }}</span>@endif
                </td>
                <td>
                    <form method="post" action="{{ route('admin.employees.access', [$store->id, $id]) }}" class="inline">
                        @csrf
                        <select name="access" data-autosubmit style="width:auto;padding:5px 8px;font-size:13px;{{ $role !== '' ? 'border-color:var(--accent);' : '' }}">
                            <option value="" @selected($role === '')>No access</option>
                            <option value="cashier" @selected($role === 'cashier')>Cashier</option>
                            <option value="admin" @selected($role === 'admin')>Admin</option>
                        </select>
                        <noscript><button class="btn btn-sm">Set</button></noscript>
                    </form>
                    @if ($role !== '' && (!$working || !$hasPin))
                        <div class="hint" style="color:var(--warn-ink);">Can't sign in: {{ !$hasPin ? 'no PIN' : 'not working' }}</div>
                    @endif
                </td>
                <td class="num"><a class="btn btn-sm" href="{{ route('admin.employees.edit', [$store->id, $id]) }}">{{ $store->pos_sync ? 'Access / PIN' : 'Edit' }}</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<p class="hint">Admins also manage the store's customer app: vouchers, messages, tiers and appearance. Cashiers can look up customers, set their e-mail and redeem vouchers.</p>

<script>
(function () {
    var only = document.getElementById('onlyAccess');
    var box = document.querySelector('input[data-filter=".js-staff"]');
    function apply() {
        document.querySelectorAll('.js-staff').forEach(function (r) {
            r.style.display = only.checked && r.getAttribute('data-access') !== '1' ? 'none' : '';
        });
    }
    only.addEventListener('change', apply);
    box.addEventListener('filtered', apply);
})();
</script>
@endsection
