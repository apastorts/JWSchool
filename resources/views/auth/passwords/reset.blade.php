@extends('layouts.guest')

@section('title', __('ui.login.reset'))

@section('content')
<h1>{{ __('ui.login.reset') }}</h1>
<form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <x-field name="email" type="email" :label="__('ui.form.email')" :value="$email ?? null" autocomplete="username" required autofocus />
    <x-field name="password" type="password" :label="__('ui.form.password_new')" autocomplete="new-password" required />
    <x-field name="password_confirmation" type="password" :label="__('ui.form.password_again')" autocomplete="new-password" required />
    <button type="submit" class="main">{{ __('ui.login.reset_save') }}</button>
</form>
@endsection
