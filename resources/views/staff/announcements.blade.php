@extends('layouts.staff', ['title' => 'Messages'])
@section('content')
<div class="toolbar">
    <div>
        <h1>Messages</h1>
        <div class="muted" style="font-size:13px;margin-top:4px;">Appear under <em>Info</em> in every member's notifications. To message one member, open their page.</div>
    </div>
</div>
<div class="grid2">
    <div class="card flush table-wrap">
        <table class="list">
            <thead><tr><th>Message</th><th>To</th><th>Sent</th><th class="num"></th></tr></thead>
            <tbody>
            @forelse ($items as $a)
                <tr>
                    <td><strong>{{ $a->title }}</strong>@if ($a->body)<div class="hint" style="white-space:pre-line;">{{ $a->body }}</div>@endif</td>
                    <td>{!! $a->customer_code === null ? 'Everyone' : '<code>' . e($a->customer_code) . '</code>' !!}</td>
                    <td class="muted" style="white-space:nowrap;">{{ $a->created_at->format('j M Y H:i') }}</td>
                    <td class="num">
                        <form method="post" action="{{ route('staff.announcements.destroy', $a->id) }}" class="inline" data-confirm="Delete this message for everyone it was sent to?" data-confirm-ok="Delete" data-confirm-danger>
                            @csrf<button class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted" style="text-align:center;padding:30px;">No messages yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card">
        <h2>New message to every member</h2>
        <form method="post" action="{{ route('staff.announcements.store') }}">
            @csrf
            <label style="margin-top:0;">Title</label>
            <input type="text" name="title" maxlength="160" required value="{{ old('title') }}" placeholder="e.g. Open on public holiday">
            @error('title')<div class="error">{{ $message }}</div>@enderror
            <label>Message</label>
            <textarea name="body" rows="5" maxlength="2000">{{ old('body') }}</textarea>
            <div class="actions"><button class="btn btn-primary">Send</button></div>
        </form>
    </div>
</div>
@endsection
