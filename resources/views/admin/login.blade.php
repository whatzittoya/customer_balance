@extends('layouts.admin', ['title' => 'Super admin sign in'])
@section('content')
<div class="login-wrap">
    <div class="login-head">
        <div class="brand" style="font-size:22px;justify-content:center;">{{ brand() }}</div>
        <div class="muted" style="font-size:13px;margin-top:4px;">Super admin sign in</div>
    </div>
    <div class="card">
        @if (!empty($error))<div class="flash err">{{ $error }}</div>@endif
        @if ($errors->any())<div class="flash err">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('admin.login') }}">
            @csrf
            <label>Username</label>
            <input type="text" name="username" value="{{ $username ?? old('username') }}" autofocus required autocomplete="username">
            <label>Password</label>
            <input type="password" name="password" required autocomplete="current-password">
            <div class="actions">
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Sign in</button>
            </div>
        </form>
    </div>
    <p class="muted" style="text-align:center;font-size:12px;">Store staff sign in at their own address, e.g. <code>/your-store</code>.</p>
</div>
@endsection
