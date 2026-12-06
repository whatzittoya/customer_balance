@php
    $amt = (float) $tx['amount'];
    $label = \App\Pos\PosTransactions::label($tx['remark'] ?? '');
    $when = $tx['date'] ? \Carbon\Carbon::parse($tx['date']) : null;
    $where = trim((string) ($tx['outlet'] ?? ''));
@endphp
<div class="tx">
    <span class="ti {{ $amt < 0 ? 'out' : 'in' }}">@include('app._icon', ['n' => $amt < 0 ? 'out' : 'in', 'size' => 20])</span>
    <div class="m"><b>{{ $label }}</b><small>{{ $when?->format('j M Y, H:i') }}{{ $where !== '' ? ' · ' . $where : '' }}</small></div>
    <div class="amt {{ $amt > 0 ? 'pos' : '' }}">{{ \App\Support\Balance::signed($theme, $amt) }}</div>
</div>
