@php
    $date = carbon($meeting->date)->locale(app()->getLocale())->isoFormat('LL');
    $colors = ['treasures' => '#5A6A70', 'ministry' => '#C18626', 'christianLiving' => '#961525'];
    $nobody = __('ui.pdf.unassigned');
    $chairman = optional(optional($sections->get('ministry'))->first())->user;
@endphp
<h2>{{ __('ui.pdf.title', ['date' => $date]) }}</h2>
<table style="width:100%; margin-top: 1.2em; margin-bottom: 1.2em;">
    <tr>
        <td style="padding-top: 1em;">{{ __('ui.roles.open') }}</td>
        <td style="padding-top: 1em; text-align: right;">{{ optional($meeting->openPray)->name ?? $nobody }}</td>
    </tr>
    <tr>
        <td style="padding-top: 1em;">{{ __('ui.pdf.chairman') }}</td>
        <td style="padding-top: 1em; text-align: right;">{{ optional($chairman)->name ?? $nobody }}</td>
    </tr>
</table>
@foreach($colors as $type => $color)
    <table style="width:100%; margin-top: 1.2em; margin-bottom: 1.2em;">
        <tr>
            <th colspan="2" style="background-color: {{ $color }}; color: white; text-align: center; font-size: 1.5em;">{{ mb_strtoupper(__('ui.sections.'.$type)) }}</th>
        </tr>
        @foreach($sections->get($type) ?? [] as $talk)
            <tr>
                <td style="padding-top: 1em;">{{ $talk->title }}</td>
                <td style="padding-top: 1em; text-align: right;">
                    {{ optional($talk->user)->name ?? $nobody }}@if($talk->partner) / {{ $talk->partner->name }}@endif

                </td>
            </tr>
        @endforeach
    </table>
@endforeach
<table style="width:100%; margin-top: 1.2em; margin-bottom: 1.2em;">
    <tr>
        <td style="padding-top: 1em;">{{ __('ui.roles.close') }}</td>
        <td style="padding-top: 1em; text-align: right;">{{ optional($meeting->closePray)->name ?? $nobody }}</td>
    </tr>
</table>
