@php
    $isEdit = $voucher->exists;
    $val = fn (string $k) => old($k, $voucher->{$k});
    $date = fn (string $k) => old($k, $voucher->{$k}?->format('Y-m-d'));
    $audience = old('audience', $voucher->audience);
    $sel = array_flip(array_map('strval', (array) old('codes', $selected)));
    $active = old('_token') !== null ? (bool) old('active') : (bool) $voucher->active;
@endphp
@extends('layouts.staff', ['title' => $isEdit ? 'Edit voucher' : 'New voucher'])
@section('content')
<div class="toolbar">
    <h1>{{ $isEdit ? 'Edit voucher' : 'New voucher' }}</h1>
    <a class="btn" href="{{ route('staff.vouchers') }}">Back</a>
</div>

<form method="post" action="{{ $isEdit ? route('staff.vouchers.update', $voucher->id) : route('staff.vouchers.store') }}" enctype="multipart/form-data">
    @csrf
    <div class="grid2">
        <div class="card">
            <label style="margin-top:0;">Title</label>
            <input type="text" name="title" value="{{ $val('title') }}" required maxlength="120" placeholder="e.g. Free iced tea" autofocus>
            @error('title')<div class="error">{{ $message }}</div>@enderror

            <label>Description</label>
            <textarea name="description" rows="3" maxlength="2000" placeholder="What the member gets">{{ $val('description') }}</textarea>

            <label>Terms &amp; conditions</label>
            <textarea name="terms" rows="4" maxlength="4000" placeholder="One rule per line">{{ $val('terms') }}</textarea>

            <div class="row">
                <div><label>Valid from</label><input type="date" name="valid_from" value="{{ $date('valid_from') }}"></div>
                <div><label>Valid until</label><input type="date" name="valid_until" value="{{ $date('valid_until') }}">
                    @error('valid_until')<div class="error">{{ $message }}</div>@enderror</div>
            </div>
            <div class="hint">Leave empty for no start or end date. Each member can use a voucher once.</div>

            <label>Picture</label>
            @if ($voucher->imageUrl())
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
                    <img class="thumb lg" src="{{ $voucher->imageUrl() }}" alt="">
                    <label class="check" style="margin:0;"><input type="checkbox" name="remove_image" value="1"> Remove picture</label>
                </div>
            @endif
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
            <div class="hint">JPG, PNG or WebP up to 3 MB. Wide pictures (about 16:9) look best.</div>
            @error('image')<div class="error">{{ $message }}</div>@enderror

            <label class="check" style="margin-top:16px;"><input type="checkbox" name="active" value="1" @checked($active)> Active — shown to members</label>

            <div class="actions">
                <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Save voucher' : 'Create voucher' }}</button>
                <a class="btn" href="{{ route('staff.vouchers') }}">Cancel</a>
            </div>
        </div>

        <div class="card">
            <h2>Who gets it</h2>
            <div class="seg">
                <label><input type="radio" name="audience" value="all" @checked($audience === 'all')> Every member</label>
                <label><input type="radio" name="audience" value="selected" @checked($audience === 'selected')> Chosen members</label>
            </div>
            @error('codes')<div class="error">{{ $message }}</div>@enderror
            <div id="picker" style="margin-top:14px;{{ $audience === 'selected' ? '' : 'display:none;' }}">
                <div class="filterbar" style="margin-bottom:8px;">
                    <input type="search" placeholder="Find by name or code…" data-filter=".js-pick" autocomplete="off">
                </div>
                <div class="hint" style="margin:0 0 8px;"><strong id="pickCount">0</strong> chosen · members without a code can't use the app</div>
                <div class="picker">
                    @foreach ($customers as $c)
                        @php $code = (string) $c['code']; @endphp
                        <label class="js-pick"><input type="checkbox" name="codes[]" value="{{ $code }}" @checked(isset($sel[$code]))>
                            <span>{{ $c['name'] }} <code>{{ $code }}</code></span></label>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</form>
<script>
(function () {
    var picker = document.getElementById('picker');
    var count = document.getElementById('pickCount');
    function upd() { count.textContent = document.querySelectorAll('input[name="codes[]"]:checked').length; }
    document.querySelectorAll('input[name=audience]').forEach(function (r) {
        r.addEventListener('change', function () { picker.style.display = r.value === 'selected' && r.checked ? '' : 'none'; });
    });
    document.addEventListener('change', function (e) { if (e.target.name === 'codes[]') upd(); });
    upd();
})();
</script>
@endsection
