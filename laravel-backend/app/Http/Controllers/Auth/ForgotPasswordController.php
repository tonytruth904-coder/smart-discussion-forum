<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

/**
 * /api/password/forgot and /api/password/reset were not enumerated in the
 * SDD's Appendix B endpoint list; they are added here so Forgot Password is
 * a fully working feature rather than a dead form. Uses Laravel's built-in
 * password broker (password_reset_tokens table, signed + expiring tokens).
 */
class ForgotPasswordController extends Controller
{
    public function create()
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('toast', ['type' => 'success', 'message' => __($status)])
            : back()->withErrors(['email' => __($status)]);
    }

    public function edit(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill(['password_hash' => bcrypt($password)])->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('toast', ['type' => 'success', 'message' => 'Password reset. Please sign in.'])
            : back()->withErrors(['email' => [__($status)]]);
    }

    /** API equivalents for the Java Desktop Client */
    public function apiForgot(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $status = Password::sendResetLink($request->only('email'));

        return response()->json(['status' => $status], $status === Password::RESET_LINK_SENT ? 200 : 422);
    }

    public function apiReset(Request $request)
    {
        $request->validate([
            'token' => 'required', 'email' => 'required|email', 'password' => 'required|min:8',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'token') + ['password_confirmation' => $request->password],
            function ($user, $password) {
                $user->forceFill(['password_hash' => bcrypt($password)])->save();
            }
        );

        return response()->json(['status' => $status], $status === Password::PASSWORD_RESET ? 200 : 422);
    }
}
