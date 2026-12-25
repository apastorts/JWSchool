@php
    $helper = $talk->type == 'ministry' ? 'partner' : 'reader';
@endphp
@component('mail::message')
# {{ __('ui.mail.subject') }}

{{ __('ui.mail.intro', ['date' => $meeting->locale(app()->getLocale())->isoFormat('LL')]) }}

{{ __('ui.mail.asked') }}

@if($talk->user && $recipient->id == $talk->user->id)
- **{{ $talk->title }}**
@if($talk->partner)
- {{ __('ui.mail.'.$helper, ['name' => $talk->partner->name]) }}
@endif
@endif
@if($talk->partner && $recipient->id == $talk->partner->id)
@if($talk->user)
- {{ __('ui.mail.as_'.$helper, ['name' => $talk->user->name, 'title' => $talk->title]) }}
@else
- {{ __('ui.mail.as_'.$helper.'_alone', ['title' => $talk->title]) }}
@endif
@endif

> {{ __('ui.mail.important') }}

{{ __('ui.mail.thanks') }}<br>
{{ config('app.name') }}
@endcomponent
