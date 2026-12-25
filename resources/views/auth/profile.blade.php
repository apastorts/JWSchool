@extends('layouts.app')

@section('title', __('ui.nav.people'))

@section('content')
<main class="page">
    <div class="page-head">
        <div>
            <h1>{{ __('ui.nav.people') }}</h1>
            <p>{{ optional(Auth::user()->congregation)->name }}
                @if(Auth::user()->congregation)<a href="{{ route('congregation.edit', Auth::user()) }}">{{ __('ui.people.rename') }}</a>@endif</p>
        </div>
        <div class="page-actions">
            <a class="button quiet" href="{{ route('roles') }}">{{ __('ui.role.title') }}</a>
            <a class="button second" href="{{ route('people.import') }}">{{ __('ui.import.link') }}</a>
            <a class="button main" href="{{ route('user.create') }}">{{ __('ui.people.add') }}</a>
        </div>
    </div>
    <ul class="list">
        @foreach($users as $user)
            <li>
                <a href="{{ route('user.edit', $user) }}">
                    <canvas class="band swatch" data-cloth="prayer" data-people="{{ $user->id }}" aria-hidden="true"></canvas>
                    <span><strong>{{ $user->name }}</strong><br><small>{{ $user->email }}</small></span>
                    <span class="end">{{ $user->roles->implode('name', ', ') }}</span>
                </a>
            </li>
        @endforeach
    </ul>
    {{ $users->links() }}
</main>
@endsection
