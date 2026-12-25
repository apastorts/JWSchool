@foreach($meetings as $meeting)
    <div @if(!$loop->last) style="page-break-after: always;" @endif>
        @include('pdf.midweek', ['sections' => $meeting->talks->groupBy('type')])
    </div>
@endforeach
