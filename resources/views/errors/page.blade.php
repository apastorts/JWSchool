@extends('layouts.guest')

@php($code = in_array($exception->getStatusCode(), [403, 404, 419, 429, 503]) ? $exception->getStatusCode() : 500)
@section('plain', true)
@section('title', __("ui.errors.$code.title"))

@section('content')
<h1>{{ __("ui.errors.$code.title") }}</h1>
<p class="lead">{{ __("ui.errors.$code.text") }}</p>
<a class="button main" href="{{ url('/') }}">{{ __('ui.errors.back') }}</a>
@endsection
