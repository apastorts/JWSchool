@extends('layouts.app')

@section('title', __('ui.people.edit'))

@section('content')
<main class="page narrow">
    <div class="page-head"><h1>{{ __('ui.people.edit') }}</h1></div>
    <form method="POST" action="{{ route('user.update', $user) }}">
        @include('auth.person-fields')
        <div class="form-actions">
            <button type="submit" class="main">{{ __('ui.form.save') }}</button>
            <a class="button quiet" href="{{ route('people') }}">{{ __('ui.planner.cancel') }}</a>
        </div>
    </form>
</main>
@endsection
