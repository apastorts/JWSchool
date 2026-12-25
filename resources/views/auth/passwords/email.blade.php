@extends('layouts.guest')

@section('title', __('ui.login.reset'))

@section('content')
<h1>{{ __('ui.login.reset') }}</h1>
<p class="lead">{{ __('ui.login.reset_lead') }}</p>
@if(session('status'))<p class="status" role="status">{{ session('status') }}</p>@endif
<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <x-field name="email" type="email" :label="__('ui.form.email')" autocomplete="username" required autofocus />
    <button type="submit" class="main">{{ __('ui.login.reset_send') }}</button>
</form>
<p class="more"><a href="{{ route('login') }}">{{ __('ui.login.back') }}</a></p>
@endsection
