<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Listing;
use App\Models\District;
use App\Models\Plan;
use App\Services\Notifier;
use App\Support\AgentStats;
use App\Support\Phone;
use App\Support\SiteData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Trilink field agents: approve applications from the agent registration form, see each agent's details
 * (NIC, bank) and monthly ads per package, set commission per package, and download the monthly CSV for salaries.
 */
class AgentController extends Controller
{
    public function index(Request $request): View
    {
        $month = AgentStats::month($request->query('month'));
        $stats = AgentStats::forMonth($month);

        return view('admin.agents.index', [
            'month' => $month,
            'months' => collect(range(0, 23))->map(fn ($i) => now()->startOfMonth()->subMonthsNoOverflow($i)),
            'applications' => Agent::where('status', 'pending')->oldest()->get(),
            'agents' => Agent::whereIn('status', ['active', 'stopped'])->orderByRaw("status = 'active' desc")->orderBy('code')->get(),
            'rejected' => Agent::where('status', 'rejected')->latest()->limit(20)->get(),
            'stats' => $stats,
            'plans' => AgentStats::plans(),
            'totals' => [
                'ads' => array_sum(array_column($stats, 'ads')),
                'self' => array_sum(array_column($stats, 'self')),
                'customer' => array_sum(array_column($stats, 'customer')),
                'packages' => array_sum(array_column($stats, 'packages')),
                'package_rs' => array_sum(array_column($stats, 'package_rs')),
                'commission' => array_sum(array_column($stats, 'commission')),
                'pending' => array_sum(array_column($stats, 'pending')),
            ],
        ]);
    }

    public function show(Agent $agent): View
    {
        return view('admin.agents.show', [
            'a' => $agent,
            'districts' => District::orderBy('name')->pluck('name'),
            'stats' => AgentStats::forMonth(AgentStats::month(null), [$agent->id])[$agent->id] ?? AgentStats::empty(),
        ]);
    }

    /** Approve an application: the agent gets the next agent ID and an email. */
    public function approve(Agent $agent, Notifier $notifier): RedirectResponse
    {
        abort_unless(in_array($agent->status, ['pending', 'rejected'], true), 422);
        $agent->forceFill(['code' => $agent->code ?? Agent::nextCode(), 'status' => 'active', 'approved_at' => now()])->save();

        $notifier->email($agent->email, "You are now a Trilink agent ({$agent->code})", 'Welcome to the Trilink agent team', array_values(array_filter([
            "Your agent ID is {$agent->code}.",
            "Log in to the agent area with your agent ID {$agent->code} and the password you chose.",
            $agent->needsPayDetails() ? 'First, in "My details", upload photos of your NIC (front and back) and add your bank details with a photo of your passbook\'s front page. We need them to pay you.' : null,
            'Then post ads for your customers, or share your agent link so customers can post with your ID.',
        ])), 'Agent login', route('agent.login'));

        return back()->with('ok', "{$agent->name} is approved as agent {$agent->code}. We emailed them.");
    }

    public function reject(Agent $agent, Notifier $notifier): RedirectResponse
    {
        abort_unless($agent->status === 'pending', 422);
        $agent->update(['status' => 'rejected']);
        $notifier->email($agent->email, 'Your Trilink agent application', 'About your application', [
            "Hi {$agent->name}, thank you for applying to become a Trilink agent.",
            'We are not able to approve your application at this time. Please contact us if you have questions.',
        ]);

        return back()->with('ok', "{$agent->name}'s application was not approved. We emailed them.");
    }

    public function update(Request $request, Agent $agent): RedirectResponse
    {
        // stop / activate
        if ($request->has('status') && ! $request->has('name')) {
            abort_unless($agent->code && in_array($request->input('status'), ['active', 'stopped'], true), 422);
            $agent->update(['status' => $request->input('status')]);

            return back()->with('ok', $agent->status === 'active'
                ? "Agent {$agent->code} is active again."
                : "Agent {$agent->code} is stopped: they can't log in and new ads can't use this ID. Past ads stay counted.");
        }

        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'phone' => Phone::normalize($request->input('phone')) ?? $request->input('phone'),
            'nic' => strtoupper(trim((string) $request->input('nic'))),
        ]);
        $v = $request->validate([
            'name' => 'required|string|max:80',
            'email' => ['required', 'email:rfc', 'max:120', Rule::unique('agents', 'email')->ignore($agent->id)],
            'phone' => ['required', 'regex:/^07\d{8}$/'],
            'nic' => ['nullable', 'regex:/^(\d{9}[VvXx]|\d{12})$/'],
            'dob' => 'nullable|date',
            'address' => 'nullable|string|max:250',
            'district' => ['nullable', Rule::exists('districts', 'name')],
            'bank_name' => 'nullable|string|max:80',
            'bank_branch' => 'nullable|string|max:80',
            'account_name' => 'nullable|string|max:80',
            'account_number' => ['nullable', 'regex:/^[0-9 -]{5,30}$/'],
            'password' => ['nullable', Password::min(8)->letters()->numbers()],
        ], ['phone.regex' => 'Enter a Sri Lankan mobile number like 0771234567.', 'nic.regex' => 'Enter a valid NIC number.']);
        $agent->fill(collect($v)->except('password')->all());
        if (! empty($v['password'])) {
            $agent->password = $v['password']; // e.g. the agent forgot it; tell them the new one
        }
        $agent->save();

        return back()->with('ok', "Agent details saved." . (! empty($v['password']) ? ' The new password is set; please give it to the agent.' : ''));
    }

    /**
     * Delete an agent (or an application): their login, details and NIC / passbook photos are removed.
     * Their ads stay on the website but are no longer credited to any agent, so they leave the agent reports.
     */
    public function destroy(Agent $agent): RedirectResponse
    {
        $label = trim(($agent->code ? "{$agent->code} " : '') . $agent->name);
        DB::transaction(function () use ($agent) {
            Listing::withTrashed()->where('agent_id', $agent->id)->update(['agent_id' => null, 'agent_posted' => false]);
            $agent->brokerSubscriptions()->update(['agent_id' => null]);
            $agent->delete();
        });
        Storage::disk('local')->deleteDirectory("agent-documents/{$agent->id}"); // a logged-in deleted agent is logged out on the next page

        return redirect()->route('admin.agents.index')->with('ok', "Agent {$label} was deleted. Their ads stay on the website, without an agent.");
    }

    /** An agent's NIC / passbook photo. */
    public function document(Agent $agent, string $doc): StreamedResponse
    {
        return \App\Http\Controllers\AgentController::streamDocument($agent, $doc);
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

    /** CSV for salary / commission payments: one row per agent for the month, with bank details. */
    public function export(Request $request): StreamedResponse
    {
        $month = AgentStats::month($request->query('month'));
        $stats = AgentStats::forMonth($month);
        $plans = AgentStats::plans();
        $agents = Agent::whereNotNull('code')->orderBy('code')->get();

        return response()->streamDownload(function () use ($agents, $stats, $plans, $month) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Month', 'Agent ID', 'Name', 'NIC', 'Phone', 'Email', 'Status', 'Bank', 'Branch', 'Account name', 'Account number',
                ...$plans->map(fn ($p) => "{$p->name} ads")->all(), 'Posted by agent', 'Posted by customers', 'Total ads', 'Broker packages sold', 'Broker package commission (Rs.)', 'Commission (Rs.)', 'Waiting for approval']);
            foreach ($agents as $a) {
                $s = $stats[$a->id] ?? AgentStats::empty();
                fputcsv($out, [$month->format('Y-m'), $a->code, $a->name, $a->nic, $a->phone, $a->email, $a->statusLabel(),
                    $a->bank_name, $a->bank_branch, $a->account_name, $a->account_number,
                    ...$plans->map(fn ($p) => $s['plans'][$p->id] ?? 0)->all(), $s['self'], $s['customer'], $s['ads'], $s['packages'], $s['package_rs'], $s['commission'], $s['pending']]);
            }
            fclose($out);
        }, "trilink-agents-{$month->format('Y-m')}.csv", ['Content-Type' => 'text/csv']);
    }
}
