@php
    $theme = $theme ?? $client->theme();
    $logo = $client->logoUrl();
    $preview = $preview ?? false;
    $me = $customer ?? null;
    $unread = $unread ?? null;
    $header = $header ?? 'page';   // 'home' | 'page' | 'none'
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="{{ $theme->color('primary_color') }}">
    <title>{{ isset($title) ? $title . ' · ' . $client->name : $client->name }}</title>
    @unless ($preview)
        <link rel="manifest" href="{{ route('app.manifest') }}">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="{{ \Illuminate\Support\Str::limit($client->name, 14, '') }}">
        @php $iv = \App\Http\Controllers\CustomerApp\PwaController::iconVersion(); @endphp
        <link rel="apple-touch-icon" href="{{ route('app.icon', ['size' => 180]) }}?v={{ $iv }}">
        <link rel="icon" type="image/png" href="{{ route('app.icon', ['size' => 192]) }}?v={{ $iv }}">
    @endunless
    <style id="themeVars">:root{ {{ $theme->cssVars() }} }</style>
    @include('app._styles')
</head>
<body>
<div class="shell">
    @if ($header === 'home')
        <header class="top">
            <a class="logo" href="{{ route('app.home') }}">
                @if ($logo)<img src="{{ $logo }}" alt="{{ $client->name }}">@else{{ $client->name }}@endif
            </a>
            <a class="iconbtn" href="{{ route('app.notifications') }}" aria-label="Notifications">
                @include('app._icon', ['n' => 'bell', 'size' => 24])
                @if ($unread)<span class="badge">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
            </a>
            <button class="iconbtn" type="button" data-open="drawer" aria-label="Menu">@include('app._icon', ['n' => 'menu', 'size' => 26])</button>
        </header>
    @elseif ($header === 'page')
        <header class="top">
            <a class="iconbtn" href="{{ $back ?? route('app.home') }}" aria-label="Back">@include('app._icon', ['n' => 'back', 'size' => 26])</a>
            <h1>{{ $title ?? '' }}</h1>
            @if ($me)
                <button class="iconbtn" type="button" data-open="drawer" aria-label="Menu">@include('app._icon', ['n' => 'menu', 'size' => 26])</button>
            @else
                <span style="width:42px"></span>
            @endif
        </header>
    @endif

    @yield('content')
</div>

<div class="scrim" id="scrim"></div>
@if ($me)
    <nav class="drawer" id="drawer" aria-label="Menu">
        <div class="dh">{{ $client->name }}<button class="iconbtn" type="button" data-close aria-label="Close">@include('app._icon', ['n' => 'x'])</button></div>
        <div class="navlist" style="border-top:0;margin-top:0;">
            @foreach ([['app.home', 'home', 'Home'], ['app.vouchers', 'ticket', 'My vouchers'], ['app.notifications', 'bell', 'Notifications'], ['app.history', 'clock', 'History'], ['app.tiers', 'award', 'Tiers & benefits'], ['app.profile', 'user', 'Profile']] as [$r, $i, $l])
                <a href="{{ route($r) }}" class="{{ request()->routeIs($r) ? 'on' : '' }}">@include('app._icon', ['n' => $i]){{ $l }}@include('app._icon', ['n' => 'chev', 'size' => 18])</a>
            @endforeach
            @unless ($preview)
                <form method="post" action="{{ route('app.logout') }}">@csrf
                    <button class="danger">@include('app._icon', ['n' => 'logout']) Sign out</button>
                </form>
            @endunless
        </div>
    </nav>
@endif
@yield('after')

<script>
(function () {
    var scrim = document.getElementById('scrim');
    var openEl = null;
    function close() { if (openEl) openEl.classList.remove('open'); if (scrim) scrim.classList.remove('open'); openEl = null; }
    document.addEventListener('click', function (e) {
        var o = e.target.closest('[data-open]');
        if (o) { var el = document.getElementById(o.getAttribute('data-open')); if (el) { close(); el.classList.add('open'); if (scrim) scrim.classList.add('open'); openEl = el; } return; }
        if (e.target === scrim || e.target.closest('[data-close]')) close();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    // client-side tabs: <button data-tab="x"> shows #pane-x
    document.querySelectorAll('[data-tab]').forEach(function (b) {
        b.addEventListener('click', function () {
            var group = b.parentElement;
            group.querySelectorAll('[data-tab]').forEach(function (x) { x.classList.toggle('on', x === b); document.getElementById('pane-' + x.getAttribute('data-tab')).classList.toggle('on', x === b); });
        });
    });
    // carousel dots
    document.querySelectorAll('[data-dots]').forEach(function (rail) {
        var dots = document.getElementById(rail.getAttribute('data-dots'));
        if (!dots) return;
        rail.addEventListener('scroll', function () {
            var i = Math.round(rail.scrollLeft / Math.max(1, rail.firstElementChild.offsetWidth + 12));
            Array.prototype.forEach.call(dots.children, function (d, k) { d.classList.toggle('on', k === i); });
        }, { passive: true });
    });
})();
</script>
@if ($preview)
<script>
/* Store admin's Appearance page drives this preview with postMessage. */
(function () {
    document.addEventListener('click', function (e) {
        var a = e.target.closest('a[href]');
        if (a && !a.hasAttribute('data-preview-ok')) e.preventDefault();
    }, true);
    function on(hex) {
        var r = parseInt(hex.substr(1, 2), 16), g = parseInt(hex.substr(3, 2), 16), b = parseInt(hex.substr(5, 2), 16);
        return (0.299 * r + 0.587 * g + 0.114 * b) / 255 > 0.62 ? '#111827' : '#ffffff';
    }
    var hex = /^#[0-9a-fA-F]{6}$/;
    var fmt = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    window.addEventListener('message', function (e) {
        if (e.origin !== location.origin || !e.data || e.data.type !== 'pm-theme') return;
        var d = e.data, root = document.documentElement.style;
        if (hex.test(d.primary)) { root.setProperty('--primary', d.primary); root.setProperty('--on-primary', on(d.primary)); }
        if (hex.test(d.secondary)) { root.setProperty('--secondary', d.secondary); root.setProperty('--on-secondary', on(d.secondary)); }
        document.querySelectorAll('[data-bal-label]').forEach(function (el) { el.textContent = d.balanceLabel || ''; });
        document.querySelectorAll('[data-amount]').forEach(function (el) {
            var n = fmt.format(parseFloat(el.getAttribute('data-amount')));
            el.textContent = d.balanceFormat === 'number' ? n : 'Rp ' + n;
        });
        document.querySelectorAll('[data-welcome]').forEach(function (el) { el.textContent = d.welcome || ''; el.style.display = d.welcome ? '' : 'none'; });
        if (d.banner) {
            var rail = document.getElementById('banners');
            if (rail) {
                document.getElementById('bannerWrap').style.display = '';
                var a = document.createElement('a'); a.className = 'banner';
                var img = document.createElement('img'); img.src = d.banner; a.appendChild(img);
                var old = rail.querySelector('.banner.draft'); if (old) old.remove();
                a.classList.add('draft'); rail.appendChild(a); rail.scrollTo({ left: rail.scrollWidth, behavior: 'smooth' });
            }
        }
    });
})();
</script>
@else
<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () { navigator.serviceWorker.register('{{ route('app.sw') }}', { scope: '{{ parse_url($client->url('/app/'), PHP_URL_PATH) }}' }).catch(function () {}); });
}
</script>
@endif
@stack('scripts')
</body>
</html>
