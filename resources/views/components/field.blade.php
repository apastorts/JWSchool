@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])
<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    @if($type == 'select')
        <select id="{{ $name }}" name="{{ $name }}" {{ $attributes }}>{{ $slot }}</select>
    @else
        <input id="{{ $name }}" type="{{ $type }}" name="{{ $name }}" @if($type != 'password') value="{{ old($name, $value) }}" @endif
            @error($name) aria-invalid="true" @enderror @if($hint || $errors->has($name)) aria-describedby="{{ $name }}-help" @endif {{ $attributes }}>
    @endif
    @if($errors->has($name))
        <small class="error" id="{{ $name }}-help">{{ $errors->first($name) }}</small>
    @elseif($hint)
        <small id="{{ $name }}-help">{{ $hint }}</small>
    @endif
</div>
