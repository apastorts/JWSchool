@csrf
<x-field name="name" :label="__('ui.form.name')" :value="$user->name ?? null" autocomplete="off" required autofocus />
<x-field name="email" type="email" :label="__('ui.form.email')" :value="$user->email ?? null" :hint="__('ui.form.email_hint')" autocomplete="off" required />
<x-field name="role" type="select" :label="__('ui.form.role')">
    @foreach($roles as $role)
        <option value="{{ $role->id }}" @selected(old('role', $user->role_id ?? null) == $role->id)>{{ $role->name }}</option>
    @endforeach
    <option value="{{ App\Role::NEW }}" @selected(old('role') == App\Role::NEW)>{{ __('ui.role.other') }}</option>
</x-field>
<div class="new-role"><x-field name="new_role" :label="__('ui.role.new')" autocomplete="off" maxlength="255" /></div>
<x-field name="sex" type="select" :label="__('ui.form.sex')">
    @foreach(['male', 'female'] as $sex)
        <option value="{{ $sex }}" @selected(old('sex', $user->sex ?? null) == $sex)>{{ __('ui.form.'.$sex) }}</option>
    @endforeach
</x-field>
<x-field name="password" type="password" :label="__('ui.form.password')" :hint="__(isset($user) ? 'ui.form.password_keep' : 'ui.form.password_optional')" autocomplete="new-password" />
<x-field name="password_confirmation" type="password" :label="__('ui.form.password_again')" autocomplete="new-password" />
