{{-- "Add to your home screen": Android/Chrome install prompt, or the Share hint on iPhone. --}}
@unless ($preview ?? false)
<div class="install" id="install">
    <div class="ti">@include('app._icon', ['n' => 'install'])</div>
    <div class="m"><b>Add to your home screen</b><span id="installHint">Open {{ $client->name }} like an app.</span></div>
    <button type="button" id="installBtn">Add</button>
</div>
@push('scripts')
<script>
(function () {
    var box = document.getElementById('install'), btn = document.getElementById('installBtn'), deferred = null;
    var standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone;
    if (standalone || localStorage.getItem('pm-install-dismissed')) return;
    window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); deferred = e; box.classList.add('show'); });
    if (/iphone|ipad|ipod/i.test(navigator.userAgent)) {
        document.getElementById('installHint').textContent = 'Tap Share, then "Add to Home Screen".';
        btn.textContent = 'OK'; box.classList.add('show');
    }
    btn.addEventListener('click', function () {
        if (deferred) { deferred.prompt(); deferred.userChoice.finally(function () { box.classList.remove('show'); deferred = null; }); }
        else { localStorage.setItem('pm-install-dismissed', '1'); box.classList.remove('show'); }
    });
})();
</script>
@endpush
@endunless
