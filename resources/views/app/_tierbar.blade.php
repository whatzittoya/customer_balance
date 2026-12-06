{{-- $tier from Tiers::for/place, $theme --}}
@if ($tier['tiers']->isNotEmpty())
    <div class="tierrow">
        <span class="cur">
            <span class="medal" style="--c:{{ $tier['current']->color ?? '#c4c4cf' }}"></span>
            {{ $tier['current']->name ?? 'Member' }}
        </span>
        @if ($tier['next'])
            <a class="nxt" href="{{ route('app.tiers') }}">{{ $tier['next']->name }} <span class="chip-arrow">@include('app._icon', ['n' => 'chev', 'size' => 16, 'stroke' => 2.5])</span></a>
        @else
            <a class="nxt" href="{{ route('app.tiers') }}">Top tier <span class="chip-arrow">@include('app._icon', ['n' => 'chev', 'size' => 16, 'stroke' => 2.5])</span></a>
        @endif
    </div>
    <div class="bar"><i style="width:{{ round($tier['progress'] * 100, 1) }}%"></i></div>
    <div class="spendnote">
        @if ($tier['next'])
            Spend <b>{{ money()->format($tier['remaining']) }}</b> to reach <b>{{ strtoupper($tier['next']->name) }}</b>
        @else
            You're at our highest tier. Thank you!
        @endif
    </div>
@endif
