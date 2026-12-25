@extends('layouts.app')

@section('title', __('ui.role.edit'))

@section('content')
<main class="page narrow">
    <div class="page-head"><h1>{{ __('ui.role.edit') }}</h1></div>
    <form method="POST" action="{{ route('role.update', $role) }}">
        @csrf
        <x-field name="name" :label="__('ui.form.name')" :value="$role->name" :hint="$role->users_count ? __('ui.role.rename_hint') : null" autocomplete="off" maxlength="255" required autofocus />
        <div class="form-actions">
            <button type="submit" class="main">{{ __('ui.form.save') }}</button>
            <a class="button quiet" href="{{ route('roles') }}">{{ __('ui.planner.cancel') }}</a>
        </div>
    </form>
    <section class="guide">
        <h2>{{ __('ui.role.delete') }}</h2>
        @if($role->users_count)
            <p>{{ trans_choice('ui.role.in_use', $role->users_count) }}</p>
        @else
            <p>{{ __('ui.role.unused') }}</p>
            <form class="form-actions" method="POST" action="{{ route('role.delete', $role) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="second">{{ __('ui.role.delete') }}</button>
            </form>
        @endif
    </section>
</main>
@endsection
