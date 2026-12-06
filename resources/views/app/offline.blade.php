@extends('layouts.app', ['title' => 'Offline', 'header' => 'none'])
@section('content')
<div class="auth">
    <div class="logo"><div class="ph">!</div></div>
    <h2>You're offline</h2>
    <p class="sub">Your balance and vouchers need a connection so they're always up to date.</p>
    <button class="btn" type="button" onclick="location.reload()">Try again</button>
</div>
@endsection
