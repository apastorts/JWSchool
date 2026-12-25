<?php

namespace App\Http\Controllers;

use App\Role;
use App\Talk;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index()
    {
        return view('auth.roles', ['roles' => Role::withCount('users')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $role = Role::create($this->validated($request));

        return redirect()->route('roles')->with('status', __('ui.role.added', ['name' => $role->name]));
    }

    public function edit(Role $role)
    {
        return view('auth.role', ['role' => $role->loadCount('users')]);
    }

    public function update(Role $role, Request $request)
    {
        $role->update($this->validated($request, $role));

        return redirect()->route('roles')->with('status', __('ui.people.saved'));
    }

    public function delete(Role $role)
    {
        if ($role->users()->exists()) {
            return redirect()->route('role.edit', $role);
        }

        // Without the role, nobody could do the parts kept for it.
        Talk::where('only_role_id', $role->id)->update(['only_role_id' => null]);
        $role->delete();

        return redirect()->route('roles')->with('status', __('ui.role.deleted', ['name' => $role->name]));
    }

    private function validated(Request $request, ?Role $current = null): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:255', function ($attribute, $name, $fail) use ($current) {
            $same = Role::named($name);
            if ($same && ! $same->is($current)) {
                $fail(__('ui.role.repeated', ['name' => $same->name]));
            }
        }]]);
    }
}
