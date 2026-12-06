@php
    $v = fn (string $k) => old($k, $theme->{$k});
    $color = fn (string $k) => old($k, $theme->color($k));
@endphp
@extends('layouts.staff', ['title' => 'Appearance'])
@push('head')
<style>
    .icon-grid{display:grid;grid-template-columns:290px 1fr;gap:20px;align-items:start;margin-top:12px;}
    @media (max-width:700px){.icon-grid{grid-template-columns:1fr;}}
    .homescreen{border-radius:18px;padding:22px 16px 14px;display:flex;justify-content:space-around;align-items:flex-start;
        background:radial-gradient(circle at 20% 15%,#fbbf24 0,transparent 45%),radial-gradient(circle at 85% 80%,#3b82f6 0,transparent 50%),linear-gradient(160deg,#1e293b,#4c1d95);}
    .hs-app{display:flex;flex-direction:column;align-items:center;gap:6px;color:#fff;font-size:11.5px;text-shadow:0 1px 2px rgba(0,0,0,.5);width:72px;text-align:center;}
    .hs-app span{max-width:68px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .hs-ios,.hs-android{position:relative;width:62px;height:62px;overflow:hidden;box-shadow:0 4px 10px rgba(0,0,0,.35);background:#fff;}
    .hs-ios{border-radius:22.5%;}
    .hs-android{border-radius:50%;}
    .hs-app.small .hs-ios{width:34px;height:34px;margin-top:14px;}
    .hs-ios img,.hs-android img{width:100%;height:100%;object-fit:cover;display:block;}
    .hs-android img{transform:scale(1.12);} /* Android shows a bit less than the full square */
    .safe{display:none;position:absolute;inset:10%;border:1.5px dashed #ef4444;border-radius:50%;}
    .homescreen.guides .safe{display:block;}
    .rules{margin:8px 0 12px;padding:0;list-style:none;display:grid;gap:7px;font-size:13.5px;color:var(--ink);}
    .rules li{position:relative;padding-left:24px;line-height:1.4;}
    .rules li::before{content:"•";position:absolute;left:8px;color:var(--muted);}
    .rules li.ok::before{content:"✓";left:4px;color:#15803d;font-weight:700;}
    .rules li.bad{color:var(--danger);}
    .rules li.bad::before{content:"✕";left:4px;color:var(--danger);font-weight:700;}
</style>
@endpush
@section('content')
<div class="toolbar">
    <div>
        <h1>Member app appearance</h1>
        <div class="muted" style="font-size:13px;margin-top:4px;">
            Colours, wording and banners of <a href="{{ route('app.home') }}" target="_blank" rel="noopener">{{ $client->url('/app') }}</a>. The layout is the same for every store. Logo: set by your Point Member provider.
        </div>
    </div>
</div>

<div class="grid2">
    <div>
        <form class="card" method="post" action="{{ route('staff.appearance.update') }}" id="themeForm">
            @csrf
            <h2>Colours &amp; text</h2>
            <div class="row">
                <div>
                    <label style="margin-top:0;">Main colour</label>
                    <div class="swatch"><input type="color" data-for="primary_color" value="{{ $color('primary_color') }}"><input type="text" name="primary_color" value="{{ $color('primary_color') }}" maxlength="7" pattern="#[0-9a-fA-F]{6}"></div>
                    @error('primary_color')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label style="margin-top:0;">Second colour</label>
                    <div class="swatch"><input type="color" data-for="secondary_color" value="{{ $color('secondary_color') }}"><input type="text" name="secondary_color" value="{{ $color('secondary_color') }}" maxlength="7" pattern="#[0-9a-fA-F]{6}"></div>
                    @error('secondary_color')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="hint">The member card uses a gradient from the main to the second colour. Text colour on top is picked automatically.</div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:10px;" id="presets">
                @foreach ([['#6d28d9','#4f46e5'],['#0f766e','#0891b2'],['#be123c','#f97316'],['#1d4ed8','#0ea5e9'],['#166534','#65a30d'],['#111827','#4b5563'],['#9d174d','#db2777'],['#b45309','#eab308']] as [$a, $b])
                    <button type="button" class="btn btn-sm" data-p="{{ $a }}" data-s="{{ $b }}" title="{{ $a }} → {{ $b }}" style="width:42px;height:28px;padding:0;background:linear-gradient(135deg,{{ $a }},{{ $b }});border:0;"></button>
                @endforeach
            </div>

            <div class="row">
                <div>
                    <label>Balance label</label>
                    <input type="text" name="balance_label" value="{{ $v('balance_label') }}" maxlength="40" required>
                    @error('balance_label')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label>Show balance as</label>
                    <select name="balance_format">
                        <option value="money" @selected($v('balance_format') === 'money')>Money (Rp 250.000)</option>
                        <option value="number" @selected($v('balance_format') === 'number')>Points (250.000)</option>
                    </select>
                </div>
            </div>
            <label>Welcome line</label>
            <input type="text" name="welcome_text" value="{{ $v('welcome_text') }}" maxlength="200" placeholder="e.g. Thanks for being a member!">
            <label>Tier spend counts</label>
            <select name="tier_window">
                <option value="lifetime" @selected($v('tier_window') === 'lifetime')>All time</option>
                <option value="12m" @selected($v('tier_window') === '12m')>Last 12 months</option>
            </select>
            <div class="actions">
                <button class="btn btn-primary">Save appearance</button>
                <span class="hint" id="dirty" style="display:none;margin:0;">Preview shows unsaved changes.</span>
            </div>
        </form>

        <div class="card" id="app-icon">
            <h2>App icon</h2>
            <div class="hint" style="margin-top:-6px;">What members see on their phone's home screen after "Add to home screen".
                {{ $theme->icon_path ? 'You are using your own icon.' : 'Now: made automatically from your logo.' }}</div>

            <div class="icon-grid">
                <div>
                    <div class="homescreen" id="homescreen">
                        <div class="hs-app"><div class="hs-ios"><img class="js-icon" src="{{ $iconUrl }}" alt=""><i class="safe"></i></div><span>{{ \Illuminate\Support\Str::limit($client->name, 11, '…') }}</span></div>
                        <div class="hs-app"><div class="hs-android"><img class="js-icon" src="{{ $iconUrl }}" alt=""><i class="safe"></i></div><span>{{ \Illuminate\Support\Str::limit($client->name, 11, '…') }}</span></div>
                        <div class="hs-app small"><div class="hs-ios"><img class="js-icon" src="{{ $iconUrl }}" alt=""></div><span>small</span></div>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;">
                        <span class="hint" style="margin:0;">iPhone · Android · small size</span>
                        <label class="check" style="margin:0;font-size:13px;"><input type="checkbox" id="safeToggle"> Show safe zone</label>
                    </div>
                </div>
                <div>
                    <strong style="font-size:14px;">What to upload</strong>
                    <ul class="rules" id="iconRules">
                        <li data-rule="format"><b>PNG</b> (best), JPG or WebP — up to <b>2 MB</b></li>
                        <li data-rule="square"><b>Square</b>, at least <b>512 × 512 px</b> — 1024 × 1024 px is ideal</li>
                        <li data-rule="fill"><b>Fill the whole square</b> with your background colour. No transparent or rounded corners — phones round the corners themselves, and transparent parts become white.</li>
                        <li><b>Keep the logo in the middle 80%</b> (about 10% empty space on every side). Android may cut the icon into a circle; anything outside the dashed circle can be lost.</li>
                        <li><b>Simple and bold</b>: your logo mark or first letter. No photos or small text — it must still read at the size of a fingertip.</li>
                    </ul>
                    <form method="post" action="{{ route('staff.icon.store') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="icon" id="iconFile" accept="image/png,image/jpeg,image/webp" required>
                        @error('icon')<div class="error">{{ $message }}</div>@enderror
                        <div class="hint" id="iconCheck" style="display:none;"></div>
                        <div class="actions" style="margin-top:10px;">
                            <button class="btn btn-primary btn-sm" id="iconSave">Use this icon</button>
                        </div>
                    </form>
                    @if ($theme->icon_path)
                        <form method="post" action="{{ route('staff.icon.destroy') }}" data-confirm="Stop using your own icon? The app goes back to an icon made from your logo." data-confirm-ok="Remove" data-confirm-danger style="margin-top:8px;">
                            @csrf<button class="btn btn-sm btn-danger">Remove my icon</button>
                        </form>
                    @endif
                    <div class="hint">Members who already added the app may need to remove it and add it again to see a new icon (iPhone keeps the old one).</div>
                </div>
            </div>
        </div>

        <div class="card">
            <h2>Banners</h2>
            <div class="hint" style="margin-top:-6px;">Slide on the member home page. Wide pictures (about 2:1, e.g. 1200×600) look best.</div>
            @if ($banners->isNotEmpty())
                <table class="list" style="margin-top:8px;">
                    <tbody>
                    @foreach ($banners as $i => $b)
                        <tr>
                            <td style="width:136px;"><img class="thumb lg" src="{{ asset($b->image_path) }}" alt="" style="{{ $b->active ? '' : 'opacity:.4' }}"></td>
                            <td class="muted" style="font-size:13px;word-break:break-all;">{{ $b->link_url ?: 'No link' }}</td>
                            <td class="num" style="white-space:nowrap;">
                                <form method="post" action="{{ route('staff.banners.update', $b->id) }}" class="inline">@csrf
                                    <button class="btn btn-sm" name="action" value="up" @disabled($i === 0) title="Move up">↑</button>
                                    <button class="btn btn-sm" name="action" value="down" @disabled($i === $banners->count() - 1) title="Move down">↓</button>
                                    <button class="btn btn-sm" name="action" value="toggle">{{ $b->active ? 'Hide' : 'Show' }}</button>
                                </form>
                                <form method="post" action="{{ route('staff.banners.destroy', $b->id) }}" class="inline" data-confirm="Remove this banner?" data-confirm-ok="Remove" data-confirm-danger>@csrf
                                    <button class="btn btn-sm btn-danger">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
            <form method="post" action="{{ route('staff.banners.store') }}" enctype="multipart/form-data" style="margin-top:12px;">
                @csrf
                <div class="row">
                    <div><label>Picture</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp" required id="bannerFile">
                        @error('image')<div class="error">{{ $message }}</div>@enderror</div>
                    <div><label>Link (optional)</label><input type="url" name="link_url" placeholder="https://…">
                        @error('link_url')<div class="error">{{ $message }}</div>@enderror</div>
                </div>
                <div class="actions"><button class="btn btn-primary btn-sm">Add banner</button></div>
            </form>
        </div>
    </div>

    <div class="sticky">
        <div class="phone"><iframe id="preview" src="{{ route('app.preview') }}" title="Member app preview"></iframe></div>
        <div class="phone-cap">Live preview · sample member · tap around</div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    var form = document.getElementById('themeForm');
    var frame = document.getElementById('preview');
    var dirty = document.getElementById('dirty');
    var hex = /^#[0-9a-fA-F]{6}$/;
    function send(extra) {
        var d = {
            type: 'pm-theme',
            primary: form.primary_color.value, secondary: form.secondary_color.value,
            balanceLabel: form.balance_label.value, balanceFormat: form.balance_format.value,
            welcome: form.welcome_text.value
        };
        if (extra) for (var k in extra) d[k] = extra[k];
        if (frame.contentWindow) frame.contentWindow.postMessage(d, location.origin);
    }
    function changed() { dirty.style.display = ''; send(); }
    document.querySelectorAll('input[type=color][data-for]').forEach(function (c) {
        var t = form.elements[c.getAttribute('data-for')];
        c.addEventListener('input', function () { t.value = c.value; changed(); });
        t.addEventListener('input', function () { if (hex.test(t.value)) { c.value = t.value; changed(); } });
    });
    ['balance_label', 'balance_format', 'welcome_text'].forEach(function (n) {
        form.elements[n].addEventListener('input', changed);
        form.elements[n].addEventListener('change', changed);
    });
    document.querySelectorAll('#presets [data-p]').forEach(function (b) {
        b.addEventListener('click', function () {
            form.primary_color.value = b.getAttribute('data-p');
            form.secondary_color.value = b.getAttribute('data-s');
            document.querySelector('[data-for=primary_color]').value = form.primary_color.value;
            document.querySelector('[data-for=secondary_color]').value = form.secondary_color.value;
            changed();
        });
    });
    var file = document.getElementById('bannerFile');
    file.addEventListener('change', function () {
        if (file.files && file.files[0]) send({ banner: URL.createObjectURL(file.files[0]) });
    });
    frame.addEventListener('load', function () { if (dirty.style.display === '') send(); });

    // ---- App icon: check the chosen file against the rules and preview it.
    document.getElementById('safeToggle').addEventListener('change', function (e) {
        document.getElementById('homescreen').classList.toggle('guides', e.target.checked);
    });
    var iconFile = document.getElementById('iconFile'), check = document.getElementById('iconCheck'), save = document.getElementById('iconSave');
    function mark(rule, ok) { var li = document.querySelector('#iconRules [data-rule=' + rule + ']'); li.classList.toggle('ok', ok === true); li.classList.toggle('bad', ok === false); }
    iconFile.addEventListener('change', function () {
        var f = iconFile.files && iconFile.files[0];
        ['format', 'square', 'fill'].forEach(function (r) { mark(r, null); });
        check.style.display = 'none'; save.disabled = false;
        if (!f) return;
        var problems = [];
        var fmtOk = /^image\/(png|jpeg|webp)$/.test(f.type) && f.size <= 2 * 1024 * 1024;
        mark('format', fmtOk); if (!fmtOk) problems.push(f.size > 2 * 1024 * 1024 ? 'File is larger than 2 MB.' : 'Use a PNG, JPG or WebP file.');
        var url = URL.createObjectURL(f), img = new Image();
        img.onload = function () {
            var w = img.naturalWidth, h = img.naturalHeight, sqOk = w === h && w >= 512;
            mark('square', sqOk);
            if (!sqOk) problems.push('This picture is ' + w + ' × ' + h + ' px' + (w !== h ? ' — not square.' : ' — too small.'));
            // transparent corners?
            var c = document.createElement('canvas'); c.width = c.height = 64;
            var x = c.getContext('2d'); x.drawImage(img, 0, 0, 64, 64);
            var d = x.getImageData(0, 0, 64, 64).data, see = false;
            for (var i = 3; i < d.length; i += 4) if (d[i] < 250) { see = true; break; }
            mark('fill', !see);
            document.querySelectorAll('.js-icon').forEach(function (el) { el.src = url; });
            var msg = problems.length ? problems.join(' ') + ' Fix it before uploading.' : (see ? 'Works, but it has transparent parts — they will be white on phones.' : 'Looks good — this is how it will appear.');
            check.textContent = msg; check.style.display = ''; check.style.color = problems.length ? 'var(--danger)' : (see ? 'var(--warn-ink)' : '#15803d');
            save.disabled = problems.length > 0;
        };
        img.onerror = function () { mark('format', false); check.textContent = 'This file is not a readable image.'; check.style.display = ''; check.style.color = 'var(--danger)'; save.disabled = true; };
        img.src = url;
    });
})();
</script>
@endpush
@endsection
