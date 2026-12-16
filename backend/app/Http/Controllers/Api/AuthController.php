<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\User;
use App\Services\Notifier;
use App\Services\OtpService;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Passwordless login with a one-time code.
 * Mail channel: the code goes to the user's email.  SMS channel: to their mobile number.
 */
class AuthController extends Controller
{
    public function requestCode(Request $request, OtpService $otp): JsonResponse
    {
        [$field, $target] = $this->target($request);
        $v = $request->validate(['name' => 'nullable|string|max:80', 'mode' => 'nullable|in:login,register']);

        $user = User::where($field, $target)->first();
        if ($user?->isBlocked()) {
            throw ValidationException::withMessages([$field => 'This account is blocked. Please contact us.']);
        }
        if ($user?->isAdmin()) {
            throw ValidationException::withMessages([$field => 'Admins log in at /admin.']);
        }
        if ($user && ($v['mode'] ?? null) === 'register') {
            throw ValidationException::withMessages([$field => $field === 'email'
                ? 'This email is already registered. Please log in instead.'
                : 'This number is already registered. Please log in instead.']);
        }
        if (! $user && empty($v['name'])) {
            throw ValidationException::withMessages(['name' => 'Please enter your name to create your account.']);
        }
        $request->session()->put('otp_name', $v['name'] ?? null);

        $otp->send($target, $request->ip());

        return response()->json(['ok' => true, 'target' => $target, 'channel' => Notifier::channel(), 'new' => ! $user, 'resend_in' => OtpService::RESEND_SECONDS]);
    }

    public function verify(Request $request, OtpService $otp): JsonResponse
    {
        [$field, $target] = $this->target($request);
        $v = $request->validate([
            'code' => 'required|digits:6',
            'saved' => 'nullable|array|max:200',
            'saved.*' => 'string|max:16',
        ]);

        if (! $otp->verify($target, $v['code'])) {
            throw ValidationException::withMessages(['code' => 'That code is wrong or has expired.']);
        }

        $user = User::firstOrCreate([$field => $target], ['name' => $request->session()->pull('otp_name') ?: 'Trilink user']);
        if ($user->isBlocked() || $user->isAdmin()) {
            throw ValidationException::withMessages([$field => 'This account cannot log in here.']);
        }
        $verified = $field === 'email' ? 'email_verified_at' : 'phone_verified_at';
        $user->forceFill([$verified => $user->{$verified} ?? now(), 'last_login_at' => now()])->save();

        Auth::login($user, true);
        $request->session()->regenerate();

        // keep ads the visitor saved before logging in
        if (! empty($v['saved'])) {
            Listing::live()->whereIn('ref', $v['saved'])->get()->each(
                fn ($l) => $user->savedListings()->syncWithoutDetaching([$l->id => ['price_when_saved' => $l->price]])
            );
        }

        return response()->json(['ok' => true, 'user' => $this->me($user), 'csrf' => csrf_token()]);
    }

    public function show(Request $request): JsonResponse
    {
        $u = $request->user();

        // csrf: a page left open past the session time fetches a fresh token here (see api() in core.js)
        return response()->json(['user' => $u && ! $u->isAdmin() ? $this->me($u) : null, 'csrf' => csrf_token()]);
    }

    public function logout(Request $request): JsonResponse
    {
        // this device only (other phones/computers stay logged in), and the admin login is kept
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        return response()->json(['ok' => true, 'csrf' => csrf_token()]);
    }

    /** ['email', 'a@b.lk'] in mail mode, ['phone', '07XXXXXXXX'] in SMS mode (validated). */
    private function target(Request $request): array
    {
        if (Notifier::channel() === 'sms') {
            $request->merge(['phone' => Phone::normalize($request->input('phone')) ?? $request->input('phone')]);
            $request->validate(['phone' => ['required', 'regex:/^07\d{8}$/']], ['phone.regex' => 'Enter a Sri Lankan mobile number like 0771234567.']);

            return ['phone', $request->input('phone')];
        }
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $request->validate(['email' => 'required|email:rfc|max:120'], ['email.email' => 'Enter a valid email address.']);

        return ['email', $request->input('email')];
    }

    private function me(User $u): array
    {
        return ['name' => $u->name, 'phone' => $u->phone, 'email' => $u->email, 'agent' => $u->isAgent() ? $u->agent_code : null, 'saved' => $u->savedListings()->pluck('ref')];
    }
}
