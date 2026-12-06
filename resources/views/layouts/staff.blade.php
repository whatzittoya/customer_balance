@php
    $staff = $staff ?? null;
    $logo = $client->logoUrl();
    $isAdmin = ($staff['role'] ?? null) === 'admin';
    $nav = fn (string $route, string $label, string $match) => '<a class="navlink' . (request()->routeIs($match) ? ' active' : '') . '" href="' . e(route($route)) . '">' . e($label) . '</a>';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) && $title !== '' ? $title . ' · ' . $client->name : $client->name }}</title>
    @if ($logo)<link rel="icon" href="{{ $logo }}">@endif
    @include('partials.styles')
    @stack('head')
</head>
<body>
@if ($staff)
    <header>
        <div class="bar">
            <a class="brand" href="{{ route('staff.customers') }}">
                @if ($logo)<img src="{{ $logo }}" alt="">@endif
                {{ brand($client->name) }}
            </a>
            <nav class="main">
                {!! $nav('staff.customers', 'Customers', 'staff.customer*') !!}
                {!! $nav('staff.qr', 'QR codes', 'staff.qr*') !!}
                @if ($isAdmin)
                    {!! $nav('staff.vouchers', 'Vouchers', 'staff.vouchers*') !!}
                    {!! $nav('staff.announcements', 'Messages', 'staff.announcements*') !!}
                    {!! $nav('staff.tiers', 'Tiers', 'staff.tiers*') !!}
                    {!! $nav('staff.appearance', 'Appearance', 'staff.appearance*') !!}
                @endif
            </nav>
            <div class="userbox">
                <span>{{ $staff['name'] }}</span>
                <span class="role {{ $isAdmin ? 'admin' : '' }}">{{ $staff['role'] }}</span>
                <a href="{{ route('staff.logout') }}">Logout</a>
            </div>
        </div>
    </header>
@endif
<main>
    @include('partials.flash')
    @yield('content')
</main>
@include('partials.scripts')
@stack('scripts')
</body>
</html>
