@extends('layouts.app')

@section('title', __('ui.import.title'))

@section('content')
<main class="page narrow">
    <div class="page-head"><h1>{{ __('ui.import.title') }}</h1></div>
    @error('rows')
        <div class="problems" role="alert">
            <p><strong>{{ __('ui.import.wrong') }}</strong></p>
            <ul>
                @foreach(array_slice($errors->get('rows'), 0, 20) as $problem)
                    <li>{{ $problem }}</li>
                @endforeach
            </ul>
            @if(count($errors->get('rows')) > 20)
                <p>{{ __('ui.import.more', ['count' => count($errors->get('rows')) - 20]) }}</p>
            @endif
        </div>
    @enderror
    <form method="POST" action="{{ route('people.import') }}" enctype="multipart/form-data">
        @csrf
        <x-field name="file" type="file" :label="__('ui.import.file')" :hint="__('ui.import.file_hint')" accept=".csv,.txt,text/csv" required />
        <div class="form-actions">
            <button type="submit" class="main">{{ __('ui.import.submit') }}</button>
            <a class="button quiet" href="{{ route('people') }}">{{ __('ui.planner.cancel') }}</a>
        </div>
    </form>
    <section class="guide">
        <h2>{{ __('ui.import.how') }}</h2>
        <p>{{ __('ui.import.intro') }} <a href="{{ route('people.template') }}" download>{{ __('ui.import.template') }}</a></p>
        <dl>
            <dt>{{ __('ui.form.name') }}</dt>
            <dd>{{ __('ui.import.name_help') }}</dd>
            <dt>{{ __('ui.form.email') }}</dt>
            <dd>{{ __('ui.import.email_help') }}</dd>
            <dt>{{ __('ui.form.role') }}</dt>
            <dd>{{ $roles->implode(', ') }}. {{ __('ui.import.role_help') }} <a href="{{ route('roles') }}">{{ __('ui.role.add') }}</a></dd>
            <dt>{{ __('ui.form.sex') }}</dt>
            <dd>{{ __('ui.form.male') }}, {{ __('ui.form.female') }}</dd>
        </dl>
        <p>{{ __('ui.import.password') }}</p>
    </section>
</main>
@endsection
