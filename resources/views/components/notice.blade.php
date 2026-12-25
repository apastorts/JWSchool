@if(session('status'))
    <div class="notice pop" role="status" data-notice>
        <p>
            {{ session('status') }}
            <button type="button" class="icon" aria-label="{{ __('ui.close') }}"><svg viewBox="0 0 20 20"><path d="M4.5 4.5l11 11M15.5 4.5l-11 11" /></svg></button>
        </p>
    </div>
@endif
