@extends('layouts.app')

@section('title', __('ui.nav.weeks'))

@section('content')
<main class="page">
    <div class="page-head">
        <h1>{{ __('ui.weeks.title') }}</h1>
        <a class="button main" href="{{ route('home') }}">{{ __('ui.weeks.current') }}</a>
    </div>
    @if($filters || $meetings->isNotEmpty())
        <form class="filters" method="GET" action="{{ route('weeks') }}" role="search" aria-label="{{ __('ui.filters.label') }}">
            <div>
                <label for="person">{{ __('ui.filters.person') }}</label>
                <select id="person" name="person">
                    <option value="">{{ __('ui.filters.anyone') }}</option>
                    @foreach($people as $person)<option value="{{ $person->id }}" @selected(($filters['person'] ?? null) == $person->id)>{{ $person->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="state">{{ __('ui.filters.state') }}</label>
                <select id="state" name="state">
                    <option value="">{{ __('ui.filters.all') }}</option>
                    @foreach(['missing', 'complete'] as $state)<option value="{{ $state }}" @selected(($filters['state'] ?? null) === $state)>{{ __('ui.filters.'.$state) }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="from">{{ __('ui.filters.from') }}</label>
                <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div>
                <label for="to">{{ __('ui.filters.to') }}</label>
                <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}">
            </div>
            <button class="second" type="submit">{{ __('ui.filters.apply') }}</button>
        </form>
    @endif
    @if($filters || $meetings->isNotEmpty())
        <div class="found">
            <p>{{ trans_choice('ui.filters.found', $meetings->total()) }} @if($filters)<a href="{{ route('weeks') }}">{{ __('ui.filters.clear') }}</a>@endif</p>
            @if($meetings->total() > $limit)
                <p>{{ __('ui.filters.too_many', ['count' => $limit]) }}</p>
            @elseif($meetings->total() > 1)
                <a class="button second" href="{{ route('weeks.pdf', $filters) }}" target="_blank">{{ __('ui.filters.export', ['count' => $meetings->total()]) }}</a>
            @endif
        </div>
    @endif
    <ul class="list">
        @forelse($meetings as $meeting)
            @php
                $missing = \App\MeetingService::progress($meeting)['missing'];
                $date = carbon($meeting->date)->locale(app()->getLocale());
                $cloth = $meeting->talks->map(fn ($talk) => [$talk->type, array_values(array_filter([$talk->user_id, $talk->partner_id]))])
                    ->prepend(['prayer', array_filter([$meeting->open])])
                    ->push(['prayer', array_filter([$meeting->close])]);
            @endphp
            <li>
                <a href="{{ route('week', $date->toDateString()) }}">
                    <canvas class="strip" data-week="{{ json_encode($cloth) }}" aria-hidden="true"></canvas>
                    <strong>{{ __('ui.weeks.of', ['date' => $date->isoFormat('LL')]) }}</strong>
                    <span class="end {{ $missing ? 'gap' : 'done' }}">{{ $missing ? trans_choice('ui.weeks.missing', $missing) : __('ui.weeks.complete') }}</span>
                </a>
                <a class="button quiet" href="{{ route('meeting.pdf', $meeting) }}" target="_blank" aria-label="PDF: {{ $date->isoFormat('LL') }}">PDF</a>
            </li>
        @empty
            <li class="none"><p>{{ $filters ? __('ui.filters.none') : __('ui.weeks.none') }}</p></li>
        @endforelse
    </ul>
    {{ $meetings->links() }}
</main>
@endsection
