<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

/** IUserManager.onboard(userId) per SDD 5.1.3 */
class OnboardController extends Controller
{
    public function show()
    {
        return view('auth.onboard');
    }

    public function decide(Request $request)
    {
        $request->validate(['response' => 'required|in:AGREE,DECLINE']);

        /** @var User $user */
        $user = $request->user();

        if ($request->response === 'AGREE') {
            $user->update(['account_status' => 'ACTIVE']);

            return redirect()->route('dashboard')->with('toast', [
                'type' => 'success',
                'message' => 'Account registered successfully. Welcome to the Smart Discussion Forum.',
            ]);
        }

        $user->update(['account_status' => 'DECLINED']);
        $user->tokens()->delete();
        auth()->logout();
        $request->session()->invalidate();

        return redirect()->route('login')->with('toast', [
            'type' => 'error',
            'message' => 'Registration declined. You must accept the terms to use the platform.',
        ]);
    }

    /** API version used by the Java Desktop Client, per Table 1 IUserManager.onboard() */
    public function apiDecide(Request $request)
    {
        $request->validate(['response' => 'required|in:AGREE,DECLINE']);
        $user = $request->user();
        $user->update(['account_status' => $request->response === 'AGREE' ? 'ACTIVE' : 'DECLINED']);

        if ($request->response === 'DECLINE') {
            $user->tokens()->delete();
        }

        return response()->json(['status' => $user->account_status]);
    }
}
