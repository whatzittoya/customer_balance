@php($sa = auth('admin')->user())
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) && $title !== '' ? $title . ' · ' . config('pointmember.name') : config('pointmember.name') }}</title>
    @include('partials.styles')
</head>
<body>
@if ($sa)
    <header>
        <div class="bar">
            <a class="brand" href="{{ route('admin.clients') }}">{{ brand() }}</a>
            <nav class="main">
                <a class="navlink{{ request()->routeIs('admin.*') ? ' active' : '' }}" href="{{ route('admin.clients') }}">Clients</a>
            </nav>
            <div class="userbox">
                <span>{{ $sa->username }}</span>
                <span class="role admin">super admin</span>
                <a href="{{ route('admin.logout') }}">Logout</a>
            </div>
        </div>
    </header>
@endif
<main>
    @include('partials.flash')
    @yield('content')
</main>
@include('partials.scripts')
</body>
</html>
