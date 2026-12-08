@php
    $id = (int) $customer['id'];
    $bal = (float) $customer['balance'];
    $code = trim((string) $customer['code']);
    $isAdmin = ($staff['role'] ?? null) === 'admin';
@endphp
@extends('layouts.staff', ['title' => $customer['name']])
@section('content')
<div class="toolbar">
    <div>
        <h1>{{ $customer['name'] }}</h1>
        <div class="muted" style="font-size:13px;margin-top:4px;">
            Code @if ($code !== '')<code>{{ $code }}</code>@else — @endif
            @if ($customer['phone1']) · {{ $customer['phone1'] }}@endif
            @if ((int) $customer['active'] !== 1) · <span class="pill off">Inactive</span>@endif
        </div>
    </div>
    <a class="btn" href="{{ route('staff.customers') }}">← Customers</a>
</div>

@if ($sharedWith > 1)
    <div class="note">{{ $sharedWith }} active customers share the code <code>{{ $code }}</code>. Their history below is combined, and the QR code and member app open the oldest of them. Give each customer a unique code in the POS.</div>
@endif

<div class="row" style="align-items:flex-start;">
    <div style="flex:2;min-width:280px;">
        <div class="stats" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr));">
            <div class="stat hero">
                <div class="k">Current balance</div>
                <div class="v" style="font-size:28px;">{{ money()->format($bal) }}</div>
            </div>
            <div class="stat">
                <div class="k">Transactions</div>
                <div class="v">{{ count($history) }}</div>
            </div>
            @if ($tier && $tier['tiers']->isNotEmpty())
                <div class="stat">
                    <div class="k">Tier</div>
                    <div class="v" style="font-size:18px;">
                        @if ($tier['current'])<span class="dot" style="background:{{ $tier['current']->color }}"></span>{{ $tier['current']->name }}@else<span class="muted">None yet</span>@endif
                    </div>
                    <div class="hint">Spend {{ money()->format($tier['spend']) }}{{ $tier['window'] === '12m' ? ' (12 months)' : '' }}</div>
                </div>
            @endif
        </div>

        @if ($code !== '')
            <div class="card flush">
                <div style="padding:14px 16px 0;display:flex;justify-content:space-between;align-items:center;">
                    <h2>Vouchers</h2>
                    @if ($isAdmin)<a class="btn btn-sm" href="{{ route('staff.vouchers.create') }}">+ New voucher</a>@endif
                </div>
                <div class="table-wrap">
                    <table class="list">
                        <tbody>
                        @forelse ($vouchers as $v)
                            @php $status = $v->redemptions->isNotEmpty() ? 'used' : ($v->isExpired() ? 'expired' : ($v->notStartedYet() ? 'upcoming' : ($v->active ? 'available' : 'inactive'))); @endphp
                            <tr>
                                <td style="width:76px;">@if ($v->imageUrl())<img class="thumb" src="{{ $v->imageUrl() }}" alt="">@endif</td>
                                <td><strong>{{ $v->title }}</strong>
                                    <div class="hint">{{ $v->audience === 'all' ? 'For everyone' : 'For selected members' }}@if ($v->valid_until) · until {{ $v->valid_until->format('j M Y') }}@endif</div></td>
                                <td>
                                    @switch($status)
                                        @case('used')<span class="pill off">Used {{ $v->redemptions->first()->redeemed_at->format('j M Y') }}</span>@break
                                        @case('available')<span class="pill ok">Available</span>@break
                                        @case('upcoming')<span class="pill violet">From {{ $v->valid_from->format('j M') }}</span>@break
                                        @default<span class="pill off">{{ ucfirst($status) }}</span>
                                    @endswitch
                                </td>
                                <td class="num">
                                    @if ($status === 'available')
                                        <form method="post" action="{{ route('staff.redeem') }}" class="inline"
                                              data-confirm="Mark &quot;{{ $v->title }}&quot; as used for {{ $customer['name'] }}?" data-confirm-ok="Mark as used">
                                            @csrf
                                            <input type="hidden" name="voucher_id" value="{{ $v->id }}">
                                            <input type="hidden" name="code" value="{{ $code }}">
                                            <button class="btn btn-sm btn-primary">Mark used</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td class="muted" style="text-align:center;padding:20px;">No vouchers for this member.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="card flush">
            <div style="padding:14px 16px 0;"><h2>History</h2></div>
            <div class="table-wrap">
                <table class="list">
                    <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th class="hide-sm">Payment</th>
                        <th class="hide-sm">Outlet</th>
                        <th class="hide-sm">By</th>
                        <th class="num">Amount</th>
                    </tr>
                    </thead>
                    <tbody>
                    @if ($history === [])
                        <tr><td colspan="6" class="muted" style="text-align:center;padding:26px;">No transactions yet.</td></tr>
                    @endif
                    @foreach ($history as $tx)
                        @php $amt = (float) $tx['amount']; @endphp
                        <tr>
                            <td style="white-space:nowrap;">{{ $tx['date'] ? date('d M Y H:i', strtotime((string) $tx['date'])) : '—' }}</td>
                            <td><span class="pill violet">{{ $tx['remark'] ?: '—' }}</span></td>
                            <td class="hide-sm muted">{{ trim($tx['paymentMethod'] . ' ' . $tx['paymentRemark']) ?: '—' }}</td>
                            <td class="hide-sm muted">{{ $tx['outlet'] ?: '—' }}</td>
                            <td class="hide-sm muted">{{ $tx['employeeName'] ?: '—' }}</td>
                            <td class="num"><strong class="{{ $amt < 0 ? 'neg' : 'pos' }}">{{ money()->signed($amt) }}</strong></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div style="flex:1;min-width:260px;max-width:360px;">
        <div class="card">
            <h2>Member app</h2>
            @if ($otp)
                <div style="border:1px solid #c7d2fe;background:#eef2ff;border-radius:10px;padding:10px 12px;margin-bottom:14px;">
                    <div class="muted" style="font-size:13px;">Sign-in code waiting</div>
                    <div style="font-size:28px;font-weight:700;letter-spacing:.18em;font-family:ui-monospace,Menlo,monospace;">{{ substr($otp->code, 0, 3) }} {{ substr($otp->code, 3) }}</div>
                    <div class="muted" style="font-size:13px;">Valid until {{ \Carbon\Carbon::parse($otp->expires_at)->format('H:i') }}. Only give it to the member in person.</div>
                </div>
            @endif
            @if ($code === '')
                <p class="muted" style="font-size:14px;margin:0;">No member code in the POS, so this customer can't use the app. Set a code on the customer in the POS first.</p>
            @else
                <form method="post" action="{{ route('staff.customer.email', $id) }}">
                    @csrf
                    <label style="margin-top:0;">E-mail for sign-in codes</label>
                    <input type="email" name="email" value="{{ old('email', $customer['email']) }}" placeholder="name@example.com">
                    @error('email')<div class="error">{{ $message }}</div>@enderror
                    <div class="hint">Members sign in with their code <code>{{ $code }}</code> or this e-mail, then a 6-digit code sent here (also shown on this page while it is valid). Saved in the POS.</div>
                    <div class="actions" style="margin-top:10px;"><button class="btn btn-primary btn-sm">Save e-mail</button></div>
                </form>
            @endif
        </div>

        <div class="card" style="text-align:center;">
            <h2>Member QR code</h2>
            @if ($memberUrl !== null)
                <img src="{{ route('staff.customer.qr', $id) }}" alt="QR code for {{ $customer['name'] }}"
                     style="width:100%;max-width:240px;border:1px solid var(--line);border-radius:10px;">
                <div class="actions" style="justify-content:center;margin-top:12px;">
                    <a class="btn btn-primary" href="{{ route('staff.customer.qr', ['customer' => $id, 'dl' => 1]) }}">Download PNG</a>
                </div>
                <div style="display:flex;gap:6px;margin-top:10px;">
                    <input type="text" readonly value="{{ $memberUrl }}" id="memberUrl" style="font-size:12px;" onclick="this.select()">
                    <button type="button" class="btn btn-sm" onclick="navigator.clipboard&&navigator.clipboard.writeText(document.getElementById('memberUrl').value);this.textContent='Copied'">Copy</button>
                </div>
                <div class="hint" style="margin-top:10px;">Opens the member app for the customer. Scanned on a phone where you're signed in as staff, it opens this page.</div>
            @else
                <p class="muted" style="font-size:14px;">No member code, so there is no QR code.</p>
            @endif
        </div>

        @if ($isAdmin && $code !== '')
            <div class="card">
                <h2>Message this member</h2>
                <form method="post" action="{{ route('staff.customer.message', $id) }}">
                    @csrf
                    <input type="text" name="title" maxlength="160" placeholder="Title, e.g. Happy birthday!" required>
                    <textarea name="body" rows="3" maxlength="2000" placeholder="Message (optional)" style="margin-top:8px;"></textarea>
                    <div class="actions" style="margin-top:10px;"><button class="btn btn-sm btn-primary">Send to their notifications</button></div>
                </form>
                @foreach ($messages as $m)
                    <div class="hint" style="border-top:1px solid var(--line);padding-top:8px;margin-top:8px;"><strong>{{ $m->title }}</strong> · {{ $m->created_at->format('j M Y H:i') }}</div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
