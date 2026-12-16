<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\User;
use App\Services\Notifier;
use App\Support\AgentStats;
use App\Support\Phone;
use App\Support\SiteData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Trilink field agents: add them, set commission per package, and see how many ads each brought in per month. */
class AgentController extends Controller
{
    public function index(Request $request): View
    {
        $month = AgentStats::month($request->query('month'));
        $agents = User::whereNotNull('agent_code')->orderByDesc('agent_active')->orderBy('agent_code')->get();
        $stats = AgentStats::forMonth($month);

        return view('admin.agents.index', [
            'month' => $month,
            'months' => collect(range(0, 23))->map(fn ($i) => now()->startOfMonth()->subMonthsNoOverflow($i)),
            'agents' => $agents,
            'stats' => $stats,
            'plans' => AgentStats::plans(),
            'totals' => [
                'ads' => array_sum(array_column($stats, 'ads')),
                'commission' => array_sum(array_column($stats, 'commission')),
                'pending' => array_sum(array_column($stats, 'pending')),
            ],
        ]);
    }

    /** Add an agent: a new account, or an existing customer account made into an agent (their own ads stay theirs). */
    public function store(Request $request, Notifier $notifier): RedirectResponse
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'phone' => $request->filled('phone') ? (Phone::normalize($request->input('phone')) ?? $request->input('phone')) : null,
        ]);
        $v = $request->validate([
            'name' => 'required|string|max:80',
            'email' => 'required|email:rfc|max:120',
            'phone' => ['nullable', 'regex:/^07\d{8}$/'],
        ], ['phone.regex' => 'Enter a Sri Lankan mobile number like 0771234567.']);

        $user = User::where('email', $v['email'])->first();
        if ($user?->isAdmin()) {
            return back()->withInput()->withErrors(['email' => 'This email belongs to an admin account. Use a different email for the agent.']);
        }
        if ($user?->agent_code) {
            return back()->withInput()->withErrors(['email' => "This email is already agent {$user->agent_code}."]);
        }
        if ($v['phone'] && User::where('phone', $v['phone'])->when($user, fn ($q) => $q->whereKeyNot($user->id))->exists()) {
            return back()->withInput()->withErrors(['phone' => 'Another account already uses this mobile number.']);
        }

        $user ??= new User(['email' => $v['email']]);
        $user->forceFill([
            'name' => $v['name'],
            'phone' => $v['phone'] ?: $user->phone,
            'agent_code' => User::nextAgentCode(),
            'agent_active' => true,
            'status' => 'active',
        ])->save();
        SiteData::forget();

        $notifier->toUser($user, "You are now a Trilink agent ({$user->agent_code})", 'Welcome to the Trilink agent team', [
            "Your agent ID is {$user->agent_code}.",
            'Log in on the website with this email address (we email you a login code). Your agent dashboard shows the ads you brought in and your commission each month.',
            'When you post an ad for a customer, enter the customer\'s name, mobile number and email. Customers who post themselves can type your agent ID, or use your agent link from the dashboard.',
        ], 'Open my agent dashboard', route('agent'));

        return back()->with('ok', "{$user->name} is now agent {$user->agent_code}. We emailed them how to log in.");
    }

    public function update(Request $request, User $agent): RedirectResponse
    {
        abort_unless($agent->agent_code && ! $agent->isAdmin(), 404);
        if ($request->has('agent_active')) {
            $agent->forceFill(['agent_active' => $request->boolean('agent_active')])->save();

            return back()->with('ok', $agent->agent_active
                ? "Agent {$agent->agent_code} is active again."
                : "Agent {$agent->agent_code} is stopped: they can't use the agent dashboard and new ads can't use this ID. Past ads stay counted.");
        }

        $request->merge(['phone' => $request->filled('phone') ? (Phone::normalize($request->input('phone')) ?? $request->input('phone')) : null]);
        $v = $request->validate([
            'name' => 'required|string|max:80',
            'phone' => ['nullable', 'regex:/^07\d{8}$/', Rule::unique('users', 'phone')->ignore($agent->id)],
        ], ['phone.regex' => 'Enter a Sri Lankan mobile number like 0771234567.', 'phone.unique' => 'Another account already uses this mobile number.']);
        $agent->forceFill(['name' => $v['name'], 'phone' => $v['phone'] ?: $agent->phone])->save();

        return back()->with('ok', "Agent {$agent->agent_code} saved.");
    }

    /** Commission (Rs.) per published ad, for each package. */
    public function commission(Request $request): RedirectResponse
    {
        $v = $request->validate(['commission' => 'required|array', 'commission.*' => 'nullable|integer|min:0|max:10000000']);
        foreach (Plan::all() as $plan) {
            if (array_key_exists($plan->id, $v['commission'])) {
                $plan->update(['agent_commission' => (int) ($v['commission'][$plan->id] ?? 0)]);
            }
        }
        SiteData::forget();

        return back()->with('ok', 'Agent commission saved.');
    }

    /** CSV for salary / commission payments: one row per agent for the month. */
    public function export(Request $request): StreamedResponse
    {
        $month = AgentStats::month($request->query('month'));
        $stats = AgentStats::forMonth($month);
        $plans = AgentStats::plans();
        $agents = User::whereNotNull('agent_code')->orderBy('agent_code')->get();

        return response()->streamDownload(function () use ($agents, $stats, $plans, $month) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Month', 'Agent ID', 'Name', 'Email', 'Phone', 'Active',
                ...$plans->map(fn ($p) => "{$p->name} ads")->all(), 'Total ads', 'Commission (Rs.)', 'Waiting for approval']);
            foreach ($agents as $a) {
                $s = $stats[$a->id] ?? AgentStats::empty();
                fputcsv($out, [$month->format('Y-m'), $a->agent_code, $a->name, $a->email, $a->phone, $a->agent_active ? 'yes' : 'no',
                    ...$plans->map(fn ($p) => $s['plans'][$p->id] ?? 0)->all(), $s['ads'], $s['commission'], $s['pending']]);
            }
            fclose($out);
        }, "trilink-agents-{$month->format('Y-m')}.csv", ['Content-Type' => 'text/csv']);
    }
}
