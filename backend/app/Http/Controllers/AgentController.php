<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\District;
use App\Models\Listing;
use App\Services\Notifier;
use App\Support\AgentStats;
use App\Support\Phone;
use App\Support\SiteData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * The agent area (separate from the website user login): registration form, login with agent ID or email
 * and password, dashboard with monthly ads and commission, "My details" (NIC + bank for salary) and posting ads.
 */
class AgentController extends Controller
{
    private const NIC = '/^(\d{9}[VvXx]|\d{12})$/';

    private function agent(): ?Agent
    {
        return Auth::guard('agent')->user();
    }

    private function page(string $view, array $vars = [], array $boot = []): View
    {
        return view("site.{$view}", ['boot' => array_merge(SiteData::boot(), $boot), 'meta' => []] + $vars);
    }

    /* ---------- registration ---------- */

    public function registerForm(): View|RedirectResponse
    {
        return $this->agent() ? redirect()->route('agent.dashboard') : $this->page('agent-register', ['districts' => District::orderBy('name')->pluck('name')]);
    }

    public function register(Request $request, Notifier $notifier): RedirectResponse
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'phone' => Phone::normalize($request->input('phone')) ?? $request->input('phone'),
            'nic' => strtoupper(trim((string) $request->input('nic'))),
        ]);
        $v = $request->validate($this->detailRules() + [
            'name' => 'required|string|max:80',
            'email' => 'required|email:rfc|max:120|unique:agents,email',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'agree' => 'accepted',
        ], $this->messages() + ['email.unique' => 'An agent account with this email already exists. Please log in.', 'agree.accepted' => 'Please confirm that your details are correct.']);

        $agent = Agent::create(collect($v)->except(['agree', 'password_confirmation'])->all() + ['status' => 'pending']);

        $notifier->email($agent->email, 'We received your Trilink agent application', 'Thanks for applying', [
            "Hi {$agent->name}, we received your application to become a Trilink agent.",
            'Our team will check your details and contact you. When you are approved, we email you your agent ID and you can log in.',
        ], 'Agent login', route('agent.login'));
        $notifier->toAdmins("New agent application: {$agent->name}", [
            "{$agent->name}, {$agent->phone}, {$agent->email}" . ($agent->district ? ", {$agent->district}" : ''),
            'Approve or reject it in Admin > Agents.',
        ], route('admin.agents.index'));

        return redirect()->route('agent.login')->with('ok', 'Thank you! Your application was sent. We will email you when it is approved, with your agent ID.');
    }

    /** Fields agents fill in at registration and in "My details". */
    private function detailRules(?Agent $agent = null): array
    {
        return [
            'phone' => ['required', 'regex:/^07\d{8}$/'],
            'nic' => ['required', 'regex:' . self::NIC],
            'dob' => 'nullable|date|before:-16 years|after:1930-01-01',
            'address' => 'required|string|max:250',
            'district' => ['nullable', Rule::exists('districts', 'name')],
            'bank_name' => 'nullable|string|max:80',
            'bank_branch' => 'nullable|string|max:80',
            'account_name' => 'nullable|string|max:80',
            'account_number' => ['nullable', 'regex:/^[0-9 -]{5,30}$/'],
        ];
    }

    private function messages(): array
    {
        return [
            'phone.regex' => 'Enter a Sri Lankan mobile number like 0771234567.',
            'nic.regex' => 'Enter a valid NIC number, like 901234567V or 199012345678.',
            'dob.before' => 'Agents must be at least 16 years old.',
            'account_number.regex' => 'Enter the account number using digits only.',
        ];
    }

    /* ---------- login ---------- */

    public function loginForm(): View|RedirectResponse
    {
        return $this->agent() ? redirect()->route('agent.dashboard') : $this->page('agent-login');
    }

    public function login(Request $request): RedirectResponse
    {
        $v = $request->validate(['login' => 'required|string|max:120', 'password' => 'required|string']);
        $login = trim($v['login']);
        $agent = str_contains($login, '@')
            ? Agent::where('email', mb_strtolower($login))->first()
            : Agent::where('code', Agent::normalizeCode($login))->first();

        if (! $agent || ! $agent->password || ! Hash::check($v['password'], $agent->password)) {
            return back()->withErrors(['login' => 'Wrong agent ID / email or password.'])->onlyInput('login');
        }
        $why = match ($agent->status) {
            'pending' => 'Your application is still waiting for approval. We will email you when it is approved.',
            'rejected' => 'Your agent application was not approved. Please contact us if you have questions.',
            'stopped' => 'Your agent account is stopped. Please contact Trilink.',
            default => null,
        };
        if ($why) {
            return back()->withErrors(['login' => $why])->onlyInput('login');
        }

        Auth::guard('agent')->login($agent, $request->boolean('remember'));
        $request->session()->regenerate();
        $agent->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('agent.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        // this device only; the website and admin logins in the same browser are kept
        Auth::guard('agent')->logoutCurrentDevice();
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        return redirect()->route('agent.login');
    }

    /* ---------- dashboard ---------- */

    public function dashboard(Request $request): View
    {
        $agent = $this->agent();
        $month = AgentStats::month($request->query('month'));
        $end = $month->endOfMonth();
        $ads = Listing::withTrashed()->with('plan')->where('agent_id', $agent->id)
            ->where(fn ($q) => $q->whereBetween('created_at', [$month, $end])->orWhereBetween('first_published_at', [$month, $end]))
            ->latest()->get();

        return $this->page('agent', [
            'agent' => $agent,
            'month' => $month,
            'months' => collect(range(0, 11))->map(fn ($i) => now()->startOfMonth()->subMonthsNoOverflow($i)),
            'plans' => AgentStats::plans(),
            'stats' => AgentStats::forMonth($month, [$agent->id])[$agent->id] ?? AgentStats::empty(),
            'mine' => $ads->where('agent_posted', true),
            'customers' => $ads->where('agent_posted', false),
            'allTime' => Listing::withTrashed()->where('agent_id', $agent->id)->whereNotNull('first_published_at')->count(),
            'link' => route('post-ad', ['agent' => $agent->code]),
        ]);
    }

    /** Short status label for an agent's ad. */
    public static function statusLabel(Listing $l): string
    {
        return match (true) {
            $l->trashed() => 'Deleted',
            $l->isLive() => 'Live',
            $l->status === 'pending' => 'Waiting for approval',
            $l->status === 'rejected' => 'Rejected',
            $l->status === 'sold' => 'Sold',
            default => 'Ended',
        };
    }

    /* ---------- my details (NIC, bank, password) ---------- */

    public function profile(): View
    {
        return $this->page('agent-profile', ['agent' => $this->agent(), 'districts' => District::orderBy('name')->pluck('name')]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $agent = $this->agent();
        $request->merge([
            'phone' => Phone::normalize($request->input('phone')) ?? $request->input('phone'),
            'nic' => strtoupper(trim((string) $request->input('nic'))),
        ]);
        $rules = $this->detailRules($agent);
        foreach (['bank_name', 'bank_branch', 'account_name'] as $f) { // needed to pay the agent
            $rules[$f] = 'required|string|max:80';
        }
        $rules['account_number'] = ['required', 'regex:/^[0-9 -]{5,30}$/'];
        $rules['password'] = ['nullable', 'confirmed', Password::min(8)->letters()->numbers()];
        $rules['current_password'] = ['nullable', 'required_with:password', 'string'];
        $v = $request->validate($rules, $this->messages() + ['current_password.required_with' => 'Enter your current password to set a new one.']);

        if (! empty($v['password']) && ! Hash::check($v['current_password'] ?? '', $agent->password)) {
            return back()->withErrors(['current_password' => 'Your current password is not correct.'])->withInput();
        }
        $agent->fill(collect($v)->except(['password', 'current_password', 'password_confirmation'])->all());
        if (! empty($v['password'])) {
            $agent->password = $v['password'];
        }
        $agent->save();

        return redirect()->route('agent.dashboard')->with('ok', 'Your details were saved.');
    }

    /* ---------- post an ad for a customer ---------- */

    public function postAd(): View|RedirectResponse
    {
        $agent = $this->agent();
        if ($agent->needsPayDetails()) {
            return redirect()->route('agent.profile')->with('ok', 'Please add your NIC and bank details first. We need them to pay you for your ads.');
        }

        // the website login in the same browser is not used here: the ad is for the customer
        return $this->page('post-ad', ['agentMode' => $agent], ['user' => null, 'agentMode' => ['code' => $agent->code, 'name' => $agent->name]]);
    }
}
