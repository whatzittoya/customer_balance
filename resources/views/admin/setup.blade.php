@extends('layouts.admin', ['title' => 'Set up'])
@section('content')
<div class="login-wrap">
    <div class="login-head">
        <div class="brand" style="font-size:22px;justify-content:center;">{{ brand() }}</div>
        <div class="muted" style="font-size:13px;margin-top:4px;">First-time setup — create the super admin</div>
    </div>
    <div class="card">
        <form method="post" action="{{ route('admin.setup') }}">
            @csrf
            <label>Username</label>
            <input type="text" name="username" value="{{ old('username') }}" autofocus required autocomplete="username">
            @error('username')<div class="error">{{ $message }}</div>@enderror
            <label>Password</label>
            <input type="password" name="password" required autocomplete="new-password">
            @error('password')<div class="error">{{ $message }}</div>@enderror
            <label>Repeat password</label>
            <input type="password" name="password_confirmation" required autocomplete="new-password">
            <div class="actions">
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Create super admin</button>
            </div>
        </form>
    </div>
    <p class="muted" style="text-align:center;font-size:12px;">This page closes once a super admin exists.</p>
</div>
@endsection
