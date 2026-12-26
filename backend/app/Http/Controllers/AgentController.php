<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\District;
use App\Http\Controllers\Api\AccountController;
use App\Models\Listing;
use App\Models\Plan;
use App\Services\ImageService;
use App\Services\Notifier;
use App\Support\AgentStats;
use App\Support\Phone;
use App\Support\SiteData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The agent area (separate from the website user login): registration form, login with the agent ID (TLA001)
 * and password, dashboard with monthly ads and commission, "My details" (NIC photos + bank details with a
 * passbook photo, for salary) and posting, editing and upgrading ads for customers.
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

    /**
     * Fields agents fill in at registration (the application questions) and in "My details".
     * Bank details and NIC / passbook photos are added only after approval, in "My details".
     */
    private function detailRules(): array
    {
        return [
            'phone' => ['required', 'regex:/^07\d{8}$/'],
            'nic' => ['required', 'regex:' . self::NIC],
            'dob' => 'nullable|date|before:-16 years|after:1930-01-01',
            'address' => 'required|string|max:250',
            'district' => ['nullable', Rule::exists('districts', 'name')],
        ];
    }

    private function messages(): array
    {
        return [
            'phone.regex' => 'Enter a Sri Lankan mobile number like 0771234567.',
            'nic.regex' => 'Enter a valid NIC number, like 901234567V or 199012345678.',
            'dob.before' => 'Agents must be at least 16 years old.',
            'account_number.regex' => 'Enter the account number using digits only.',
            '*.mimes' => 'Please upload a photo (JPG, PNG or WEBP) or a PDF.',
            '*.max' => 'The file is too large. Please choose one under 8 MB.',
            '*.uploaded' => 'The file is too large to upload. Please choose one under 8 MB.',
        ];
    }

    /* ---------- login ---------- */

    public function loginForm(): View|RedirectResponse
    {
        return $this->agent() ? redirect()->route('agent.dashboard') : $this->page('agent-login');
    }

    public function login(Request $request): RedirectResponse
    {
        $v = $request->validate(['login' => 'required|string|max:20', 'password' => 'required|string'],
            ['login.required' => 'Enter your agent ID, like TLA001.', 'login.max' => 'Enter your agent ID, like TLA001.']);
        $login = trim($v['login']);
        if (str_contains($login, '@')) { // agents log in with their agent ID only
            return back()->withErrors(['login' => 'Please log in with your agent ID (like TLA001), not your email. Your agent ID is in your approval email.'])->onlyInput('login');
        }
        $code = Agent::normalizeCode($login);
        $agent = $code === '' ? null : Agent::where('code', $code)->first();

        if (! $agent || ! $agent->password || ! Hash::check($v['password'], $agent->password)) {
            return back()->withErrors(['login' => 'Wrong agent ID or password.'])->onlyInput('login');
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
        $ads = Listing::withTrashed()->with(['plan', 'payments' => fn ($q) => $q->where('kind', 'upgrade')->where('status', 'pending')])->where('agent_id', $agent->id)
            ->where(fn ($q) => $q->whereBetween('created_at', [$month, $end])->orWhereBetween('first_published_at', [$month, $end]))
            ->latest()->get();

        return $this->page('agent', [
            'agent' => $agent,
            'month' => $month,
            'months' => collect(range(0, 11))->map(fn ($i) => now()->startOfMonth()->subMonthsNoOverflow($i)),
            'plans' => AgentStats::plans(),
            'upgradePlans' => Plan::where('is_active', true)->orderBy('price')->get(),
            'stats' => AgentStats::forMonth($month, [$agent->id])[$agent->id] ?? AgentStats::empty(),
            'mine' => $ads->where('agent_posted', true),
            'customers' => $ads->where('agent_posted', false),
            'allTime' => Listing::withTrashed()->where('agent_id', $agent->id)->whereNotNull('first_published_at')->count(),
            'link' => route('post-ad', ['agent' => $agent->code]),
            'packageLink' => route('packages', ['agent' => $agent->code]) . '#brokers',
            'brokerPackages' => $agent->brokerSubscriptions()->with('user')->where('status', '!=', 'cancelled')
                ->where(fn ($q) => $q->whereBetween('paid_at', [$month, $end])->orWhere('status', 'pending'))->latest()->get(),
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
        $rules = $this->detailRules();
        foreach (['bank_name', 'bank_branch', 'account_name'] as $f) { // needed to pay the agent
            $rules[$f] = 'required|string|max:80';
        }
        $rules['account_number'] = ['required', 'regex:/^[0-9 -]{5,30}$/'];
        foreach (array_keys(Agent::DOCUMENTS) as $f) { // a new photo is needed only if there is none yet
            $rules[$f] = [$agent->{$f} ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192'];
        }
        $rules['password'] = ['nullable', 'confirmed', Password::min(8)->letters()->numbers()];
        $rules['current_password'] = ['nullable', 'required_with:password', 'string'];
        $v = $request->validate($rules, $this->messages() + [
            'current_password.required_with' => 'Enter your current password to set a new one.',
            'nic_front.required' => 'Please upload a photo of the front of your NIC.',
            'nic_back.required' => 'Please upload a photo of the back of your NIC.',
            'passbook.required' => 'Please upload a photo of the front page of your bank passbook.',
        ]);

        if (! empty($v['password']) && ! Hash::check($v['current_password'] ?? '', $agent->password)) {
            return back()->withErrors(['current_password' => 'Your current password is not correct.'])->withInput();
        }
        $agent->fill(collect($v)->except(['password', 'current_password', 'password_confirmation', ...array_keys(Agent::DOCUMENTS)])->all());
        foreach (array_keys(Agent::DOCUMENTS) as $f) {
            if ($file = $request->file($f)) {
                $old = $agent->{$f};
                $agent->{$f} = $file->storeAs("agent-documents/{$agent->id}", $f . '-' . now()->format('YmdHis') . '.' . strtolower($file->guessExtension() ?: 'jpg'), 'local');
                if ($old) {
                    Storage::disk('local')->delete($old);
                }
            }
        }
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

    /** The agent's own NIC / passbook photo (private: only the agent and admins can open it). */
    public function document(string $doc): StreamedResponse
    {
        return self::streamDocument($this->agent(), $doc);
    }

    public static function streamDocument(Agent $agent, string $doc): StreamedResponse
    {
        abort_unless(array_key_exists($doc, Agent::DOCUMENTS) && $agent->{$doc} && Storage::disk('local')->exists($agent->{$doc}), 404);

        return Storage::disk('local')->response($agent->{$doc}, null, ['Cache-Control' => 'private, no-store']);
    }

    /* ---------- edit / upgrade ads the agent posted ---------- */

    /** An ad this agent posted from the agent account (customers' own ads are theirs to change). */
    private function ownAd(string $ref): Listing
    {
        return Listing::with(['plan', 'category', 'district', 'photos', 'user'])
            ->where('agent_id', $this->agent()->id)->where('agent_posted', true)->where('ref', $ref)->firstOrFail();
    }

    public function editAd(string $ref): View|RedirectResponse
    {
        $listing = $this->ownAd($ref);
        if (! in_array($listing->status, AccountController::EDITABLE, true)) {
            return redirect()->route('agent.dashboard')->with('ok', "Ad {$listing->ref} is sold or ended, so it can't be edited.");
        }
        $ad = AccountController::editData($listing) + [
            'save_url' => route('api.agent.listings.edit', $listing->ref),
            'back_url' => route('agent.dashboard'),
            'customer' => $listing->contact_name,
        ];

        return $this->page('edit-ad', ['agentMode' => $this->agent()], ['user' => null, 'page' => ['ad' => $ad], 'agentMode' => ['code' => $this->agent()->code, 'name' => $this->agent()->name]]);
    }

    /** POST /api/agent/listings/{ref}/edit */
    public function updateAd(Request $request, string $ref, ImageService $images, Notifier $notifier): \Illuminate\Http\JsonResponse
    {
        $agent = $this->agent();

        return response()->json(AccountController::saveEdit($request, $this->ownAd($ref), $images, $notifier, "agent {$agent->code} ({$agent->name})"));
    }

    /** Ask for a bigger package for a live ad the agent posted; the customer pays the difference. */
    public function upgradeAd(Request $request, string $ref, Notifier $notifier): RedirectResponse
    {
        $listing = $this->ownAd($ref);
        $v = $request->validate(['plan' => 'required|string|exists:plans,key']);
        try {
            $res = AccountController::requestUpgrade($listing, $v['plan'], $notifier);
        } catch (ValidationException $e) {
            return back()->with('ok', $e->validator->errors()->first());
        }

        return back()->with('ok', "Upgrade of {$res['ref']} to {$res['plan']} requested. The customer pays Rs. " . number_format($res['amount'])
            . " with {$res['ref']} as the reference" . ($res['bank_details'] ? ": {$res['bank_details']}" : '.') . ' The new package starts when we confirm the payment. We also emailed the customer.');
    }
}
