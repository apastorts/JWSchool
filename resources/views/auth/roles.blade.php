@extends('layouts.app')

@section('title', __('ui.role.title'))

@section('content')
<main class="page narrow">
    <div class="page-head"><h1>{{ __('ui.role.title') }}</h1></div>
    <form class="add-row" method="POST" action="{{ route('roles') }}">
        @csrf
        <x-field name="name" :label="__('ui.role.new')" autocomplete="off" maxlength="255" required />
        <button type="submit" class="main">{{ __('ui.role.add') }}</button>
    </form>
    <ul class="list">
        @foreach($roles as $role)
            <li>
                <a href="{{ route('role.edit', $role) }}">
                    <strong>{{ $role->name }}</strong>
                    <span class="end">{{ trans_choice('ui.role.people', $role->users_count) }}</span>
                </a>
            </li>
        @endforeach
    </ul>
    <p class="back"><a href="{{ route('people') }}">{{ __('ui.role.back') }}</a></p>
</main>
@endsection
