<a class="vcard" href="{{ route('app.voucher', $v->id) }}">
    <div class="img">@if ($v->imageUrl())<img src="{{ $v->imageUrl() }}" alt="" loading="lazy">@else @include('app._icon', ['n' => 'gift', 'size' => 44, 'stroke' => 1.5]) @endif</div>
    <div class="body">
        <div class="t">{{ $v->title }}</div>
        <div class="d">
            @if ($v->status === 'upcoming') From {{ $v->valid_from->format('j F Y') }}
            @elseif ($v->valid_until) Until {{ $v->valid_until->format('j F Y') }}
            @else No end date @endif
        </div>
        <div class="foot">@include('app._icon', ['n' => 'ticket', 'size' => 16])
            @switch($v->status)
                @case('used') Used @break
                @case('expired') Expired @break
                @case('upcoming') Coming soon @break
                @default {{ $v->audience === 'selected' ? 'Just for you' : 'For all members' }}
            @endswitch
        </div>
    </div>
</a>
