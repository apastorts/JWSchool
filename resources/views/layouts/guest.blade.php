<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('layouts.head')
</head>
<body class="guest">
    <div class="loom" aria-hidden="true">
        @foreach([['prayer', '0'], ['treasures', '1'], ['prayer', '4'], ['ministry', '2,6'], ['treasures', '7'], ['christianLiving', '3'], ['prayer', '5']] as [$kind, $people])
            <div><canvas class="band" data-cloth="{{ $kind }}" data-people="{{ $people }}" data-weave></canvas></div>
        @endforeach
    </div>
    <main>
        <div class="top">
            <a class="brand" href="{{ url('/') }}"><img src="{{ asset('logo.svg') }}" alt="" width="44" height="44">{{ config('app.name') }}</a>
            @hasSection('plain') @else @include('layouts.language') @endif
        </div>
        @yield('content')
    </main>
</body>
</html>
