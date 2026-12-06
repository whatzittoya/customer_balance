@extends('layouts.staff', ['title' => 'Sign in'])
@section('content')
@php($logo = $client->logoUrl())
<div class="login-wrap">
    <div class="login-head">
        @if ($logo)<img src="{{ $logo }}" alt="">@endif
        <div class="brand" style="font-size:22px;justify-content:center;">{{ brand($client->name) }}</div>
        <div class="muted" style="font-size:13px;margin-top:4px;">Point Member · staff sign in</div>
    </div>
    <div class="card">
        @if (!empty($error))<div class="flash err">{{ $error }}</div>@endif
        <form method="post" action="{{ route('staff.login') }}">
            @csrf
            <label>Name or code</label>
            <input type="text" name="username" value="{{ $username ?? '' }}" autofocus required autocomplete="username">
            <label>PIN</label>
            <input type="password" name="pin" required inputmode="numeric" autocomplete="current-password">
            <div class="actions">
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Sign in</button>
            </div>
        </form>
    </div>
    <p class="muted" style="text-align:center;font-size:12px;">Use your POS employee name/code and PIN.<br>Members: open <a href="{{ route('app.login') }}">the member app</a>.</p>
</div>
@endsection
