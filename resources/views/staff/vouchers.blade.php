@extends('layouts.staff', ['title' => 'Vouchers'])
@section('content')
<div class="toolbar">
    <div>
        <h1>Vouchers</h1>
        <div class="muted" style="font-size:13px;margin-top:4px;">Shown in the member app. Members show the voucher QR at the till; scan it while signed in here, or use <em>Mark used</em> on the customer's page.</div>
    </div>
    <a class="btn btn-primary" href="{{ route('staff.vouchers.create') }}">+ New voucher</a>
</div>

@if ($vouchers->isEmpty())
    <div class="card" style="text-align:center;padding:40px 18px;">
        <p style="margin:0 0 14px;">No vouchers yet. Create one for every member or just for chosen ones, with a picture.</p>
        <a class="btn btn-primary" href="{{ route('staff.vouchers.create') }}">+ New voucher</a>
    </div>
@else
    <div class="card flush table-wrap">
        <table class="list">
            <thead><tr><th style="width:136px;"></th><th>Voucher</th><th>For</th><th>Valid</th><th>Used</th><th>Status</th><th class="num"></th></tr></thead>
            <tbody>
            @foreach ($vouchers as $v)
                <tr>
                    <td>@if ($v->imageUrl())<img class="thumb lg" src="{{ $v->imageUrl() }}" alt="">@else<span class="thumb lg" style="display:inline-block;"></span>@endif</td>
                    <td><strong>{{ $v->title }}</strong>@if ($v->description)<div class="hint">{{ \Illuminate\Support\Str::limit($v->description, 80) }}</div>@endif</td>
                    <td>{{ $v->audience === 'all' ? 'Everyone' : $v->targets_count . ' member' . ($v->targets_count === 1 ? '' : 's') }}</td>
                    <td class="muted" style="white-space:nowrap;">{{ $v->valid_from?->format('j M Y') ?? '—' }} → {{ $v->valid_until?->format('j M Y') ?? '—' }}</td>
                    <td>{{ $v->redemptions_count }}</td>
                    <td>
                        @if (!$v->active)<span class="pill off">Off</span>
                        @elseif ($v->isExpired())<span class="pill off">Expired</span>
                        @elseif ($v->notStartedYet())<span class="pill violet">Scheduled</span>
                        @else<span class="pill ok">Live</span>@endif
                    </td>
                    <td class="num" style="white-space:nowrap;">
                        <a class="btn btn-sm" href="{{ route('staff.vouchers.edit', $v->id) }}">Edit</a>
                        <form method="post" action="{{ route('staff.vouchers.destroy', $v->id) }}" class="inline" data-confirm="Delete &quot;{{ $v->title }}&quot;? Members lose it, including its usage history." data-confirm-ok="Delete" data-confirm-danger>
                            @csrf<button class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
