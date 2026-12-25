@extends('layouts.app')

@section('title', $planner['date'] == $planner['today'] ? __('ui.nav.week') : __('ui.weeks.of', ['date' => carbon($planner['date'])->locale(app()->getLocale())->isoFormat('LL')]))

@section('weeks')
    <div class="weeks">
    <nav aria-label="{{ __('ui.nav.weeks') }}">
        @foreach($planner['weeks'] as $week)
            @php
                $from = carbon($week['date'])->locale(app()->getLocale());
                $to = $from->copy()->addDays(6);
            @endphp
            <a href="{{ route('week', $week['date']) }}" @if($week['date'] == $planner['date']) aria-current="page" @endif>
                {{ $from->isoFormat($from->month == $to->month ? 'D' : 'D MMM') }}–{{ $to->isoFormat('D MMM') }}
                <small>{{ $week['state'] == 'saved' ? ($week['missing'] ? trans_choice('ui.weeks.missing', $week['missing']) : __('ui.weeks.complete')) : __('ui.weeks.'.$week['state']) }}</small>
            </a>
        @endforeach
    </nav>
    <label>
        <span>{{ __('ui.weeks.other') }}</span>
        <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M3 5h14v12H3zM3 9h14M7 3v4M13 3v4" /></svg>
        <input type="date" value="{{ $planner['date'] }}" data-go-week>
    </label>
    </div>
@endsection

@section('content')
    <main id="planner"></main>
    <script type="application/json" id="planner-data">@json($planner)</script>
    <script type="application/json" id="planner-text">@json($text)</script>
@endsection
