<div class="sheet" id="qrsheet" role="dialog" aria-label="Member QR">
    <div class="grab"></div>
    <h3>My member QR</h3>
    <p class="center muted small" style="margin:0;">Show this at the counter so staff can find you.</p>
    @if ($preview ?? false)
        <div class="qr" style="display:grid;place-items:center;color:#b3b3c2;">@include('app._icon', ['n' => 'qr', 'size' => 120, 'stroke' => 1])</div>
    @else
        <img class="qr" style="margin-bottom:18px" src="{{ route('app.qr') }}" alt="Member QR code" loading="lazy">
    @endif
    <button class="btn soft" type="button" data-close>Close</button>
</div>
