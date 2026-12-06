@extends('layouts.app', ['title' => 'Tier & Benefit'])
@section('content')
@if ($tier['tiers']->isEmpty())
    <div class="empty">@include('app._icon', ['n' => 'award', 'size' => 44, 'stroke' => 1.5])This store has no membership tiers yet.</div>
@else
    <section class="box">@include('app._tierbar')</section>
    @include('app._tierlist')
@endif
@endsection
