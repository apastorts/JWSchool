@extends('layouts.app')

@section('title', __('ui.people.congregation'))

@section('content')
<main class="page narrow">
    <div class="page-head"><h1>{{ __('ui.people.congregation') }}</h1></div>
    <form method="POST" action="{{ route('congregation.update', $user->congregation->id) }}">
        @csrf
        <x-field name="name" :label="__('ui.form.name')" :value="$user->congregation->name" required autofocus />
        <div class="form-actions">
            <button type="submit" class="main">{{ __('ui.form.save') }}</button>
            <a class="button quiet" href="{{ route('people') }}">{{ __('ui.planner.cancel') }}</a>
        </div>
    </form>
</main>
@endsection
