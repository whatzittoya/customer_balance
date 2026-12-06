@extends('layouts.staff', ['title' => 'Tiers'])
@section('content')
<div class="toolbar">
    <div>
        <h1>Membership tiers</h1>
        <div class="muted" style="font-size:13px;margin-top:4px;">
            A member is in the highest tier whose spend they reached. Spend = purchases paid from the balance ({{ $theme->tier_window === '12m' ? 'last 12 months' : 'all time' }} — change on <a href="{{ route('staff.appearance') }}">Appearance</a>).
        </div>
    </div>
</div>

<div class="grid2">
    <div>
        @forelse ($tiers as $t)
            <div class="card">
                <form method="post" action="{{ route('staff.tiers.update', $t->id) }}">
                    @csrf
                    <div class="row">
                        <div><label style="margin-top:0;"><span class="dot" style="background:{{ $t->color }}"></span>Name</label><input type="text" name="name" value="{{ $t->name }}" maxlength="40" required></div>
                        <div><label style="margin-top:0;">Starts at spend</label><input type="text" name="min_spend" value="{{ money()->number((float) $t->min_spend) }}" inputmode="numeric" required></div>
                        <div style="max-width:110px;"><label style="margin-top:0;">Colour</label><input type="color" name="color" value="{{ $t->color }}" style="height:40px;padding:3px;"></div>
                    </div>
                    <label>Benefits <span class="muted" style="font-weight:400;">(one per line)</span></label>
                    <textarea name="benefits" rows="3" maxlength="2000">{{ $t->benefits }}</textarea>
                    <div class="actions" style="justify-content:space-between;">
                        <button class="btn btn-primary btn-sm">Save</button>
                        <button class="btn btn-sm btn-danger" form="del-{{ $t->id }}">Remove</button>
                    </div>
                </form>
                <form id="del-{{ $t->id }}" method="post" action="{{ route('staff.tiers.destroy', $t->id) }}" data-confirm="Remove the {{ $t->name }} tier?" data-confirm-ok="Remove" data-confirm-danger>@csrf</form>
            </div>
        @empty
            <div class="card muted" style="text-align:center;padding:30px;">No tiers yet — the member app hides the tier bar until you add one.</div>
        @endforelse
    </div>
    <div class="card sticky">
        <h2>Add a tier</h2>
        <form method="post" action="{{ route('staff.tiers.store') }}">
            @csrf
            <label style="margin-top:0;">Name</label>
            <input type="text" name="name" maxlength="40" required value="{{ old('name') }}" placeholder="e.g. Silver">
            @error('name')<div class="error">{{ $message }}</div>@enderror
            <label>Starts at spend</label>
            <input type="text" name="min_spend" inputmode="numeric" required value="{{ old('min_spend', $tiers->isEmpty() ? '0' : '') }}" placeholder="e.g. 1.000.000">
            @error('min_spend')<div class="error">{{ $message }}</div>@enderror
            <div class="hint">Use 0 for the starting tier every member has.</div>
            <label>Colour</label>
            <input type="color" name="color" value="{{ old('color', ['#b45309', '#94a3b8', '#d4a017', '#0f766e'][min($tiers->count(), 3)]) }}" style="height:40px;padding:3px;max-width:110px;">
            <label>Benefits <span class="muted" style="font-weight:400;">(one per line)</span></label>
            <textarea name="benefits" rows="3" maxlength="2000">{{ old('benefits') }}</textarea>
            <div class="actions"><button class="btn btn-primary">Add tier</button></div>
        </form>
    </div>
</div>
@endsection
