<div class="tierlist">
    @foreach ($tier['tiers'] as $t)
        @php($isCur = $tier['current'] && $tier['current']->id === $t->id)
        <div class="tier {{ $isCur ? 'on' : '' }}">
            <div class="h"><span class="medal" style="--c:{{ $t->color }}"></span>{{ $t->name }}
                @if ($isCur)<span class="youare">You're here</span>@endif
                <small>{{ (float) $t->min_spend > 0 ? 'From ' . money()->format((float) $t->min_spend) : 'Every member' }}</small></div>
            @if ($t->benefitList())
                <ul>@foreach ($t->benefitList() as $line)<li>@include('app._icon', ['n' => 'check', 'size' => 16, 'stroke' => 2.5]){{ $line }}</li>@endforeach</ul>
            @endif
        </div>
    @endforeach
    <p class="center muted small" style="margin:4px 0 0;">Spend counted: {{ $tier['window'] === '12m' ? 'purchases in the last 12 months' : 'all purchases' }} — so far {{ money()->format($tier['spend']) }}.</p>
</div>
