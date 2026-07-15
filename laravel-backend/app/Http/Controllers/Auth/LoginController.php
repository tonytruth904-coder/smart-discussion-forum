<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** IUserManager.login() per SDD 5.1.2 */
class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user) {
            throw ValidationException::withMessages(['email' => 'Invalid credentials']);
        }

        if ($user->isBlacklisted()) {
            $expiry = optional($user->activeBlacklist)->expiry_date;
            throw ValidationException::withMessages([
                'email' => 'Account blacklisted until '.$expiry?->format('d M Y H:i'),
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Invalid credentials']);
        }

        $request->session()->regenerate();
        $user->update(['last_active_at' => now()]);

        if ($user->account_status === 'PENDING') {
            return redirect()->route('onboard.show');
        }

        return redirect()->intended(route('dashboard'));
    }

    /** API login used by the Java Desktop Client - returns a bearer token per Appendix C */
    public function apiLogin(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! \Hash::check($credentials['password'], $user->password_hash)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        if ($user->isBlacklisted()) {
            return response()->json([
                'message' => 'Account blacklisted until '.optional($user->activeBlacklist)->expiry_date,
            ], 401);
        }

        $user->update(['last_active_at' => now()]);
        $token = $user->createToken('desktop-client')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user,
            'requires_onboarding' => $user->account_status === 'PENDING',
        ]);
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function apiLogout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out']);
    }
}
