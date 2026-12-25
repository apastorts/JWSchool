<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('layouts.head')
</head>
<body>
    <header class="bar">
        <div class="bar-top">
            <a class="brand" href="{{ route('home') }}"><img src="{{ asset('logo.svg') }}" alt="" width="44" height="44">{{ config('app.name') }}</a>
            <nav aria-label="{{ __('ui.nav.label') }}">
                <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>{{ __('ui.nav.week') }}</a>
                <a href="{{ route('weeks') }}" @if(request()->routeIs('weeks')) aria-current="page" @endif>{{ __('ui.nav.weeks') }}</a>
                <a href="{{ route('people') }}" @if(request()->routeIs('people', 'people.*', 'role*', 'user.*', 'congregation.*')) aria-current="page" @endif>{{ __('ui.nav.people') }}</a>
            </nav>
            @include('layouts.language')
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">{{ __('ui.nav.logout') }}</button>
            </form>
        </div>
        @yield('weeks')
    </header>
    @yield('content')
    @include('components.notice')
</body>
</html>
