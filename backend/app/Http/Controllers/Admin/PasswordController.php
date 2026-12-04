<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\NoticeMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password as Broker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

/** "Forgot password?" for admin accounts (super admin included): a reset link is emailed, valid for 60 minutes. */
class PasswordController extends Controller
{
    public function requestForm(): View
    {
        return view('admin.password-forgot');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $email = mb_strtolower(trim((string) $request->validate(['email' => 'required|email|max:120'])['email']));
        $user = User::where('email', $email)->where('role', 'admin')->where('status', 'active')->first();

        if ($user) {
            $token = Broker::broker()->createToken($user);
            $url = route('admin.password.reset', ['token' => $token, 'email' => $email]);
            try {
                Mail::to($email)->send(new NoticeMail(
                    'Reset your Trilink admin password',
                    'Reset your password',
                    [
                        'We received a request to reset the password for your Trilink admin account.',
                        'Click the button below to choose a new password. The link works once and expires in 60 minutes.',
                        'If you did not ask for this, you can ignore this email. Your password stays the same.',
                    ],
                    'Choose a new password',
                    $url,
                ));
            } catch (Throwable $e) {
                report($e);

                return back()->withErrors(['email' => 'We could not send the email right now. Please try again in a few minutes.'])->onlyInput('email');
            }
        }

        // same answer either way, so nobody can find out which emails are admin accounts
        return back()->with('ok', 'If this email belongs to an admin account, we have sent a password reset link to it. Please check your inbox (and spam).');
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('admin.password-reset', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);
        $broker = Broker::broker();
        $user = User::where('email', mb_strtolower($v['email']))->where('role', 'admin')->first();

        if (! $user || ! $broker->tokenExists($user, $v['token'])) {
            return back()->withErrors(['email' => 'This reset link is not valid or has expired. Please ask for a new one.'])->onlyInput('email');
        }

        $user->forceFill(['password' => $v['password'], 'remember_token' => Str::random(60)])->save();
        $broker->deleteToken($user);

        try {
            Mail::to($user->email)->send(new NoticeMail(
                'Your Trilink admin password was changed',
                'Password changed',
                ['The password for your Trilink admin account was just changed.', 'If this was not you, reset it again straight away and tell the site owner.'],
                'Admin login',
                route('admin.login'),
            ));
        } catch (Throwable $e) {
            report($e);
        }

        return redirect()->route('admin.login')->with('ok', 'Password changed. Please log in with your new password.');
    }
}
