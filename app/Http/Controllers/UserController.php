<?php

namespace App\Http\Controllers;

use App\Role;
use App\User;
use App\Congregation;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @param  array  $data
     * @return \App\User
     */
    public function update(User $user, Request $request)
    {
        $email = ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user)];

        $data = $request->validate(Role::rules() + [
            'name' => ['required', 'string', 'max:255'],
            'email' => $email,
            'password' => ['confirmed'],
            'sex' => 'required|in:male,female'
        ]);

        $user->name = request('name');
        $user->email = request('email');
        if(request('password')){
            $user->password = Hash::make(request('password'));
        }
        $user->sex = request('sex');
        $user->save();
        $user->roles()->sync(Role::idsFrom($data));

        return redirect('/profile')->with('status', __('ui.people.saved'));
    }

    public function congregation(Congregation $cong, Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255']
        ]);

        $cong->name = request('name');
        $cong->save();

        return redirect('/profile')->with('status', __('ui.people.saved'));
    }
}
