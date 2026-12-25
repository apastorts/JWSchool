<div class="language" role="group" aria-label="{{ __('ui.nav.language') }}">
    @foreach(['es' => 'Español', 'en' => 'English'] as $code => $language)
        <form method="POST" action="{{ route('language', $code) }}">
            @csrf
            <button type="submit" lang="{{ $code }}" aria-label="{{ $language }}" aria-pressed="{{ app()->getLocale() == $code ? 'true' : 'false' }}">{{ strtoupper($code) }}</button>
        </form>
    @endforeach
</div>
