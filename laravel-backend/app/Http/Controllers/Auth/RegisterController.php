<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * IUserManager.register() per SDD 5.1.1 - creates a PENDING account then
 * hands off to the onboarding rules-acceptance screen.
 */
class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'in:student,lecturer,admin'],
            'agree_rules' => ['accepted'],
        ], [
            'email.unique' => 'Email already registered', // per Table 1 IUserManager.register() 409 case
            'agree_rules.accepted' => 'You must accept the platform rules to register.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $user = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'password_hash' => Hash::make($request->password),
            'role' => $request->role,
            'account_status' => 'ACTIVE', // rules already agreed to in this single-step form
            'last_active_at' => now(),
        ]);

        Auth::login($user);

        return redirect()->route('dashboard')->with('toast', [
            'type' => 'success',
            'message' => 'Account registered successfully. Welcome to the Smart Discussion Forum.',
        ]);
    }

    /** API equivalent for the Java Desktop Client */
    public function apiRegister(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:student,lecturer,admin'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 409);
        }

        $user = User::create([
            ...$validator->validated(),
            'password_hash' => Hash::make($request->password),
            'account_status' => 'PENDING',
        ]);

        return response()->json([
            'status' => 'PENDING',
            'user_id' => $user->id,
            'message' => 'Registered. Call /api/onboard to accept platform rules.',
        ], 201);
    }
}
