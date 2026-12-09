<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function form(): View|RedirectResponse
    {
        return auth()->user()?->isAdmin() ? redirect()->route('admin.dashboard') : view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $cred = $request->validate(['email' => 'required|email', 'password' => 'required|string']);

        if (! Auth::attempt($cred + ['role' => 'admin', 'status' => 'active'], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Wrong email or password.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('admin.dashboard'));
    }

    /** My account: change the admin's own name, email and password. */
    public function account(): View
    {
        return view('admin.account', ['user' => auth()->user()]);
    }

    public function updateAccount(Request $request): RedirectResponse
    {
        $user = $request->user();
        $v = $request->validate([
            'name' => 'required|string|max:80',
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => 'required|current_password',
            'password' => ['nullable', 'confirmed', Password::min(10)->letters()->numbers()],
        ], [
            'current_password.current_password' => 'Your current password is not correct.',
        ]);

        $user->name = $v['name'];
        $user->email = strtolower($v['email']);
        if (! empty($v['password'])) {
            $user->password = $v['password']; // hashed by the model
        }
        $user->save();
        $request->session()->regenerate();

        return back()->with('ok', ! empty($v['password']) ? 'Password changed. Use the new password next time you log in.' : 'Account details saved.');
    }

    public function logout(Request $request): RedirectResponse
    {
        // this device only, and the website login in the same browser is kept
        Auth::guard('admin')->logoutCurrentDevice();
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
