@csrf
<x-field name="name" :label="__('ui.form.name')" :value="$user->name ?? null" autocomplete="off" required autofocus />
<x-field name="email" type="email" :label="__('ui.form.email')" :value="$user->email ?? null" :hint="__('ui.form.email_hint')" autocomplete="off" required />
@php($chosen = old('_token') ? (array) old('roles') : (isset($user) ? $user->roles->modelKeys() : []))
<fieldset class="field" @error('roles') aria-describedby="roles-help" @enderror>
    <legend>{{ __('ui.form.roles') }}</legend>
    @foreach($roles as $role)
        <label class="check"><input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked(in_array($role->id, $chosen))>{{ $role->name }}</label>
    @endforeach
    <label class="check"><input type="checkbox" name="roles[]" value="{{ App\Role::NEW }}" @checked(in_array(App\Role::NEW, $chosen))>{{ __('ui.role.other') }}</label>
    @if($errors->has('roles') || $errors->has('roles.*'))
        <small class="error" id="roles-help">{{ $errors->first('roles') ?: $errors->first('roles.*') }}</small>
    @endif
</fieldset>
<div class="new-role"><x-field name="new_role" :label="__('ui.role.new')" autocomplete="off" maxlength="255" /></div>
<x-field name="sex" type="select" :label="__('ui.form.sex')">
    @foreach(['male', 'female'] as $sex)
        <option value="{{ $sex }}" @selected(old('sex', $user->sex ?? null) == $sex)>{{ __('ui.form.'.$sex) }}</option>
    @endforeach
</x-field>
<x-field name="password" type="password" :label="__('ui.form.password')" :hint="__(isset($user) ? 'ui.form.password_keep' : 'ui.form.password_optional')" autocomplete="new-password" />
<x-field name="password_confirmation" type="password" :label="__('ui.form.password_again')" autocomplete="new-password" />
