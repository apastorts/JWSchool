@extends('layouts.guest')

@section('title', __('ui.login.title'))

@section('content')
<h1>{{ __('ui.login.title') }}</h1>
<p class="lead">{{ __('ui.login.lead') }}</p>
<form method="POST" action="{{ route('login') }}">
    @csrf
    <x-field name="email" type="email" :label="__('ui.form.email')" autocomplete="username" required autofocus />
    <x-field name="password" type="password" :label="__('ui.form.password')" autocomplete="current-password" required />
    <label class="check"><input type="checkbox" name="remember" @checked(old('remember'))> {{ __('ui.login.remember') }}</label>
    <button type="submit" class="main">{{ __('ui.login.enter') }}</button>
</form>
<p class="more"><a href="{{ route('password.request') }}">{{ __('ui.login.forgot') }}</a></p>
@endsection
